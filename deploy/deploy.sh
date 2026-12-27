#!/bin/bash
# Installs the app, or updates it when run again. Run as root on the web server:
#   bash deploy/deploy.sh SITE_USER DOMAIN
# The code stays in /opt/apps/NAME; the site's folder becomes a link to its public part.
# Root runs the code here on every update, so the site's user must not be able to change it:
# that user owns only storage/ and public/.
set -euo pipefail

SITE_USER=${1:?Usage: deploy.sh SITE_USER DOMAIN}
DOMAIN=${2:?Usage: deploy.sh SITE_USER DOMAIN}
NAME=${DOMAIN%%.*}
HOME_DIR=/home/$SITE_USER
APPS=/opt/apps
APP=$APPS/$NAME
DOCROOT=$HOME_DIR/subs/$DOMAIN
DB=${SITE_USER}_${NAME}
ADMIN_FILE=/root/$NAME-first-admin.txt

step() { echo; echo "== $*"; }
artisan() { php "$APP/artisan" "$@"; }
# storage/ and public/ to the site's user; .env readable by it and no one else
set_owners() {
    chown -R "$SITE_USER:$SITE_USER" "$APP/storage" "$APP/public"
    chown "root:$SITE_USER" "$APP/.env"; chmod 640 "$APP/.env"
}
trap 'echo; echo "== STOPPED at line $LINENO. Nothing after this point was done."' ERR

[ "$(id -u)" = 0 ] || { echo "Run this as root."; exit 1; }
umask 022
[ -f "$APP/artisan" ] || { echo "The app is not in $APP."; exit 1; }
if [ ! -L "$DOCROOT" ] && [ -n "$(ls -A "$DOCROOT")" ]; then
    echo "$DOCROOT is not empty. Move its files away first."; exit 1
fi

FIRST=no; [ -f "$APP/.env" ] || FIRST=yes

if [ $FIRST = no ]; then
    step "Back up the database"
    umask 077; mkdir -p "/root/$NAME-backups"
    mysqldump --single-transaction "$DB" | gzip > "/root/$NAME-backups/$(date +%Y%m%d-%H%M%S).sql.gz"
    umask 022
    step "Get the latest code"
    artisan down --retry=30 || true
    git -C "$APP" pull --ff-only
fi

step "Install packages"
if [ ! -f "$APPS/composer.phar" ]; then
    curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o /root/composer.phar.new
    WANT=$(curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar.sha256 | cut -c1-64)
    [ "$(sha256sum /root/composer.phar.new | cut -c1-64)" = "$WANT" ] || { echo "Composer download is damaged."; exit 1; }
    install -m 644 /root/composer.phar.new "$APPS/composer.phar"
    rm -f /root/composer.phar.new
fi
COMPOSER_ALLOW_SUPERUSER=1 php "$APPS/composer.phar" install --working-dir="$APP" --no-plugins --no-scripts --no-dev --optimize-autoloader --no-interaction --no-progress --quiet

if [ $FIRST = yes ]; then
    step "Create the database and settings"
    # The password is made here and only ever written to .env
    DB_PASS=$(openssl rand -hex 24)
    mysql <<SQL
CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$DB'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$DB'@'localhost';
SQL
    (umask 077; sed -e "s|^APP_URL=.*|APP_URL=https://$DOMAIN|" \
        -e "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" \
        -e "s|^DB_DATABASE=.*|DB_DATABASE=$DB|" -e "s|^DB_USERNAME=.*|DB_USERNAME=$DB|" \
        -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASS|" "$APP/.env.production.example" > "$APP/.env")
fi

step "Set up the tables"
rm -f "$APP"/bootstrap/cache/*.php   # may name packages from the previous version
artisan package:discover --quiet
artisan migrate --force
if [ $FIRST = yes ]; then
    # Shows the first admin's password once, so it goes to a file only root can read
    (umask 077; ADMIN_EMAIL="admin@$DOMAIN" php "$APP/artisan" db:seed --force > "$ADMIN_FILE")
fi

step "Speed up for production"
artisan optimize --quiet
set_owners

step "Point the site at the app"
NEW_LINK=no
if [ ! -L "$DOCROOT" ]; then
    NEW_LINK=yes
    rmdir "$DOCROOT"   # works only on an empty folder
    ln -s "$APP/public" "$DOCROOT"
    chown -h "$SITE_USER:$SITE_USER" "$DOCROOT"
fi
artisan up || true

step "Check"
for path in login register .env composer.json; do
    printf '%-14s %s\n' "/$path" "$(curl -sk -m 20 -o /dev/null -w '%{http_code}' "https://$DOMAIN/$path" || true)"
done
stat -c '%n %U:%G %a' "$APP/.env"
if [ "$(curl -sk -m 20 -o /dev/null -w '%{http_code}' "https://$DOMAIN/login" || true)" != 200 ]; then
    echo; echo "The login page did not open. Recent errors:"
    tail -n 5 "$APP"/storage/logs/*.log 2>/dev/null | cut -c1-300 || true
    if [ $NEW_LINK = yes ]; then
        rm "$DOCROOT"   # only the link
        install -d -o "$SITE_USER" -g nobody -m 750 "$DOCROOT"
        echo "The site's folder was put back as it was."
    fi
    echo "== STOPPED"; exit 1
fi
[ $FIRST = yes ] && echo "The first admin's login is in $ADMIN_FILE"
echo "== FINISHED"
