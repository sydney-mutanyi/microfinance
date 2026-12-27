#!/bin/bash
# Installs the app, or updates it when run again. Run as root on the web server:
#   bash deploy/deploy.sh SITE_USER DOMAIN
# The code stays in /home/USER/apps/NAME; the site's folder becomes a link to its public part.
set -euo pipefail

SITE_USER=${1:?Usage: deploy.sh SITE_USER DOMAIN}
DOMAIN=${2:?Usage: deploy.sh SITE_USER DOMAIN}
NAME=${DOMAIN%%.*}
HOME_DIR=/home/$SITE_USER
APP=$HOME_DIR/apps/$NAME
DOCROOT=$HOME_DIR/subs/$DOMAIN
DB=${SITE_USER}_${NAME}
ADMIN_FILE=/root/$NAME-first-admin.txt

step() { echo; echo "== $*"; }
# Everything but the database and the first admin's note is done as the site's own user
as_user() { (cd "$APP" && runuser -u "$SITE_USER" -- env HOME="$HOME_DIR" "$@"); }
trap 'echo; echo "== STOPPED at line $LINENO. Nothing after this point was done."' ERR

[ "$(id -u)" = 0 ] || { echo "Run this as root."; exit 1; }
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
    as_user php artisan down --retry=30 || true
    as_user git pull --ff-only
fi

step "Install packages"
if [ ! -f "$HOME_DIR/apps/composer.phar" ]; then
    curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o /root/composer.phar.new
    WANT=$(curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar.sha256 | cut -c1-64)
    [ "$(sha256sum /root/composer.phar.new | cut -c1-64)" = "$WANT" ] || { echo "Composer download is damaged."; exit 1; }
    install -o "$SITE_USER" -g "$SITE_USER" -m 644 /root/composer.phar.new "$HOME_DIR/apps/composer.phar"
    rm -f /root/composer.phar.new
fi
as_user php "$HOME_DIR/apps/composer.phar" install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet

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
    chown "$SITE_USER:$SITE_USER" "$APP/.env"
fi

step "Set up the tables"
as_user php artisan config:clear --quiet
as_user php artisan migrate --force
if [ $FIRST = yes ]; then
    # Shows the first admin's password once, so it goes to a file only root can read
    (umask 077; as_user ADMIN_EMAIL="admin@$DOMAIN" php artisan db:seed --force > "$ADMIN_FILE")
fi

step "Speed up for production"
as_user php artisan optimize --quiet

step "Point the site at the app"
if [ ! -L "$DOCROOT" ]; then
    rmdir "$DOCROOT"   # works only on an empty folder
    ln -s "$APP/public" "$DOCROOT"
    chown -h "$SITE_USER:$SITE_USER" "$DOCROOT"
fi
as_user php artisan up || true

step "Check"
for path in login register .env composer.json; do
    printf '%-14s %s\n' "/$path" "$(curl -sk -m 20 -o /dev/null -w '%{http_code}' "https://$DOMAIN/$path" || true)"
done
stat -c '%n %U %a' "$APP/.env"
[ $FIRST = yes ] && echo "The first admin's login is in $ADMIN_FILE"
echo "== FINISHED"
