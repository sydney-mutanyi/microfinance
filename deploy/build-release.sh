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
git -C "$WORK/release" add -A
git -C "$WORK/release" add -f vendor
git -C "$WORK/release" -c core.safecrlf=false commit -q -m "Release $(git rev-parse --short main)" || echo "Nothing new to release."
# Packages are a large upload: send it in one piece, and do not give up on a slow line
git -c http.postBuffer=157286400 -c http.version=HTTP/1.1 push -q origin release
echo "Release published."
