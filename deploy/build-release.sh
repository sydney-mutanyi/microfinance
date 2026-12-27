#!/bin/bash
# Run on your own computer to publish an update: puts main and its PHP packages on the release branch and
# pushes it. Then run deploy.sh on the server.
set -euo pipefail
cd "$(dirname "$0")/.."
WORK=$(mktemp -d)
trap 'git worktree remove --force "$WORK/release" 2>/dev/null || true; rmdir "$WORK" 2>/dev/null || true' EXIT

git fetch -q origin
if git rev-parse -q --verify origin/release >/dev/null; then
    git worktree add -q -B release "$WORK/release" origin/release
    # Exactly main's files, on top of the previous release
    git -C "$WORK/release" rm -rq --cached . 
    find "$WORK/release" -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} +
    git -C "$WORK/release" checkout -q main -- .
else
    git worktree add -q -B release "$WORK/release" main
fi
composer install --working-dir="$WORK/release" --no-dev --no-scripts --optimize-autoloader --no-interaction --no-progress --quiet
(cd "$WORK/release" && php artisan package:discover --quiet)

# The tables of a new installation, with the starting lists but no users. Needs MySQL on this computer.
SQL_DB=microsystem_release_test
MYSQL_BIN=${MYSQL_BIN:-/c/xampp/mysql/bin}
"$MYSQL_BIN/mysql" -uroot -e "DROP DATABASE IF EXISTS $SQL_DB; CREATE DATABASE $SQL_DB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
(cd "$WORK/release" && APP_ENV=local APP_KEY="base64:$(openssl rand -base64 32)" DB_CONNECTION=mysql DB_DATABASE=$SQL_DB DB_USERNAME=root \
    php artisan migrate --seed --force --quiet)
"$MYSQL_BIN/mysql" -uroot "$SQL_DB" -e "DELETE FROM users"
"$MYSQL_BIN/mysqldump" -uroot --skip-comments "$SQL_DB" | grep -v '^/\*M!999999' > "$WORK/release/deploy/install.sql"
"$MYSQL_BIN/mysql" -uroot -e "DROP DATABASE $SQL_DB"

git -C "$WORK/release" add -A
git -C "$WORK/release" add -f vendor bootstrap/cache/packages.php bootstrap/cache/services.php
git -C "$WORK/release" -c core.safecrlf=false commit -q -m "Release $(git rev-parse --short main)" || echo "Nothing new to release."
# Packages are a large upload: send it in one piece, and do not give up on a slow line
git -c http.postBuffer=157286400 -c http.version=HTTP/1.1 push -q origin release
echo "Release published."
