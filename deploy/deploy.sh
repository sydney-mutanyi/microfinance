#!/bin/bash
# Installs the app, or updates it when run again. Run as root on the web server, from the release branch:
#   bash deploy/deploy.sh SITE_USER DOMAIN
# This checkout is root's own copy of the code. What runs is a copy of it in the site user's home, the only
# place the server lets a site read. The site's folder gets a small index.php that starts it, and links to
# the css, js and images.
# The server's hardened kernel does not let root run Composer or let PHP run by root write files, so
# nothing here runs Laravel: packages and tables come ready made from build-release.sh.
set -euo pipefail

SITE_USER=${1:?Usage: deploy.sh SITE_USER DOMAIN}
DOMAIN=${2:?Usage: deploy.sh SITE_USER DOMAIN}
NAME=${DOMAIN%%.*}
SRC=$(cd "$(dirname "$0")/.." && pwd -P)
APPS=/home/$SITE_USER/apps
APP=$APPS/$NAME
NEW=$SRC.new    # beside the checkout, so only root can touch it while it is prepared
OLD=$SRC.old
DOCROOT=/home/$SITE_USER/subs/$DOMAIN
DB=${SITE_USER}_${NAME}
ADMIN_FILE=/root/$NAME-first-admin.txt
ADMIN_EMAIL=admin@$DOMAIN

step() { echo; echo "== $*"; }
stop() { echo; echo "$*"; echo "== STOPPED"; exit 1; }
trap 'echo; echo "== STOPPED at line $LINENO. Nothing after this point was done."' ERR

[ "$(id -u)" = 0 ] || stop "Run this as root."
umask 022
[ -f "$SRC/vendor/autoload.php" ] && [ -f "$SRC/deploy/install.sql" ] || stop "$SRC is not the release branch."
# Only root may be able to change this copy
chown -R root:root "$SRC"
DIR=$SRC
while :; do
    if [ "$(stat -c %u "$DIR")" != 0 ] || [ -n "$(find "$DIR" -maxdepth 0 -perm /022)" ]; then
        stop "$DIR can be changed by users other than root. Put the app somewhere only root controls."
    fi
    [ "$DIR" = / ] && break
    DIR=$(dirname "$DIR")
done
OURS=no; grep -qsF "$APP/public/index.php" "$DOCROOT/index.php" && OURS=yes
if [ $OURS = no ] && [ -n "$(ls -A "$DOCROOT")" ]; then
    stop "$DOCROOT is not empty. Move its files away first."
fi

if [ -f "$SRC/.env" ]; then
    step "Back up the database"
    (umask 077; mkdir -p "/root/$NAME-backups"
     mysqldump --single-transaction "$DB" | gzip > "/root/$NAME-backups/$(date +%Y%m%d-%H%M%S).sql.gz")

    step "Get the latest code"
    git -C "$SRC" fetch -q origin release
    DONE=$(mysql -N "$DB" -e 'SELECT migration FROM migrations')
    for file in $(git -C "$SRC" ls-tree --name-only origin/release database/migrations/); do
        grep -qxF "$(basename "$file" .php)" <<< "$DONE" \
            || stop "This update changes the database ($(basename "$file")), which this script cannot do. The site was not changed."
    done
    git -C "$SRC" merge -q --ff-only origin/release
else
    step "Create the database"
    [ -z "$(mysql -N -e "SHOW DATABASES LIKE '$DB'")" ] || stop "Database $DB already exists but the app has no .env. Nothing was changed."
    # The passwords are made here. This one is only ever written to .env.
    DB_PASS=$(openssl rand -hex 24)
    mysql <<SQL
CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$DB'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$DB'@'localhost';
SQL
    mysql "$DB" < "$SRC/deploy/install.sql"

    step "Create the first admin"
    ADMIN_PASS=$(openssl rand -hex 10)
    HASH=$(php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_BCRYPT, ["cost" => 12]);' <<< "$ADMIN_PASS")
    [ ${#HASH} = 60 ] || stop "The admin password could not be prepared."
    (umask 077; printf 'Address:  https://%s\nLogin:    %s\nPassword: %s\nChange it after signing in, then delete this file.\n' "$DOMAIN" "$ADMIN_EMAIL" "$ADMIN_PASS" > "$ADMIN_FILE")
    mysql "$DB" <<SQL
INSERT INTO users (name, username, email, password, role, status, created_at, updated_at)
VALUES ('System Admin', 'admin', '$ADMIN_EMAIL', '$HASH', 'admin', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
SQL

    step "Write the settings"
    (umask 077; sed -e "s|^APP_URL=.*|APP_URL=https://$DOMAIN|" \
        -e "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" \
        -e "s|^DB_DATABASE=.*|DB_DATABASE=$DB|" -e "s|^DB_USERNAME=.*|DB_USERNAME=$DB|" \
        -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASS|" "$SRC/.env.production.example" > "$SRC/.env")
fi

step "Copy the app into place"
for dir in "$APPS" "$APP"; do [ ! -L "$dir" ] || stop "$dir is a link. Remove it first."; done
[ -d "$APPS" ] || install -d -o "$SITE_USER" -g "$SITE_USER" -m 711 "$APPS"
chmod 600 "$SRC/.env"
rm -rf "$NEW" "$OLD"
cp -a "$SRC" "$NEW"
rm -rf "$NEW/.git"
chown -R "$SITE_USER:$SITE_USER" "$NEW"
# storage/ holds the uploaded documents, so it always moves along with the running copy
UPDATE=no
if [ -d "$APP" ]; then
    UPDATE=yes
    mv "$APP" "$OLD"
    rm -rf "$NEW/storage"
    mv "$OLD/storage" "$NEW/storage"
fi
mv "$NEW" "$APP"
undo_copy() {
    if [ $UPDATE = yes ]; then
        mv "$APP/storage" "$OLD/storage"; mv "$APP" "$NEW"; mv "$OLD" "$APP"
        echo "The previous version is running again."
    fi
}

step "Point the site at the app"
ITEMS=()
for item in "$APP"/public/* "$APP/public/.htaccess"; do ITEMS+=("$(basename "$item")"); done
clear_site() { local name; for name in "${ITEMS[@]}"; do rm -f "$DOCROOT/$name"; done; }   # links and files only, never folders
clear_site
for name in "${ITEMS[@]}"; do
    case $name in
        index.php) printf "<?php\n\nrequire '%s';\n" "$APP/public/index.php" > "$DOCROOT/index.php" ;;
        .htaccess) cp "$APP/public/.htaccess" "$DOCROOT/.htaccess" ;;
        *) ln -s "$APP/public/$name" "$DOCROOT/$name" ;;
    esac
    chown -h "$SITE_USER:$SITE_USER" "$DOCROOT/$name"
done

step "Check"
status() { curl -sk -m 20 -o /dev/null -w '%{http_code}' "https://$DOMAIN/$1" || true; }
for path in login css/ui.css .env composer.json; do printf '%-14s %s\n' "/$path" "$(status "$path")"; done
stat -c '%n %U:%G %a' "$APP/.env"
if [ "$(status login)" != 200 ]; then
    echo; echo "The login page did not open. Recent errors:"
    grep -h ERROR "$APP"/storage/logs/*.log 2>/dev/null | tail -n 3 | cut -c1-400 || true
    tail -q -n 200 /usr/local/apache/logs/error_log /usr/local/apache/domlogs/"$DOMAIN"*error* 2>/dev/null \
        | grep -F "/home/$SITE_USER/subs/$DOMAIN" | tail -n 4 | cut -c1-400 || true
    undo_copy
    if [ $OURS = no ]; then
        clear_site
        echo "The site's folder is empty again, as it was."
    fi
    echo "== STOPPED"; exit 1
fi
rm -rf "$OLD"
[ ! -f "$ADMIN_FILE" ] || echo "The first admin's login is in $ADMIN_FILE"
echo "== FINISHED"
