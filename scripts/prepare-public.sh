#!/usr/bin/env bash
#
# Copy public/ into a web root folder for cPanel, with index.php pointing at the app outside the web root.
# Used by scripts/build-release.sh and scripts/cpanel-deploy.sh.
#
#   bash scripts/prepare-public.sh <source public/> <destination> <app path PHP expression>
#
# The app path is the PHP expression that replaces __DIR__.'/../ in index.php, ending in /, for example
#   "__DIR__.'/../examinus-academy/"    (app next to the web root, as in the zip)
#   "'/home/user/examinus-academy/"     (absolute path)
set -euo pipefail

SRC="$1"
DEST="$2"
APP_EXPR="$3"

mkdir -p "$DEST"
cp -R "$SRC/." "$DEST/"
rm -f "$DEST/hot"

# The app lives outside the web root; public files live in the web root.
sed -i "s#__DIR__\.'/\.\./#${APP_EXPR}#g" "$DEST/index.php"
sed -i 's#^\$app->handleRequest#$app->usePublicPath(__DIR__);\n$app->handleRequest#' "$DEST/index.php"

if ! grep -qF "${APP_EXPR}vendor/autoload.php" "$DEST/index.php" || ! grep -q "usePublicPath" "$DEST/index.php"; then
  echo "index.php was not rewritten as expected" >&2
  exit 1
fi

# PHP limits for cPanel (PHP-FPM reads .user.ini from the document root). Deliverable uploads are up to 20 MB.
# It replaces a .user.ini written by cPanel's MultiPHP INI Editor; change the limits here, not in cPanel.
cat > "$DEST/.user.ini" <<'INI'
upload_max_filesize = 25M
post_max_size = 30M
memory_limit = 256M
max_execution_time = 120
INI
