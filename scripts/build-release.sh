#!/usr/bin/env bash
#
# Build an upload-ready package for the school's cPanel server.
#
#   bash scripts/build-release.sh
#
# Result: dist/examinus-academy.zip containing
#   examinus-academy/   the app (production dependencies only), to go ABOVE public_html
#   public_html/        the contents of public/, with index.php pointing at ../examinus-academy
#
# Options (environment variables):
#   SKIP_ASSETS=1   reuse the existing public/build instead of running npm (for machines where npm cannot
#                   install, for example on an exFAT drive without symlinks)
#
# The build runs in a copy, so your working copy and its dev dependencies are never touched.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$ROOT/dist"
STAGE="$DIST/stage"
APP="$STAGE/examinus-academy"
PUBLIC="$STAGE/public_html"

say() { printf '\n==> %s\n' "$*"; }

cd "$ROOT"

if [ "${SKIP_ASSETS:-0}" != "1" ]; then
  say "Building the frontend assets"
  npm ci
  npm run build
elif [ ! -f public/build/manifest.json ]; then
  echo "SKIP_ASSETS=1 but public/build/manifest.json is missing. Build the assets first." >&2
  exit 1
fi

say "Copying the application"
rm -rf "$DIST"
mkdir -p "$APP" "$PUBLIC"
tar -c \
  --exclude='./.git' --exclude='./.github' --exclude='./.env' --exclude='./.env.*' \
  --exclude='./node_modules' --exclude='./vendor' --exclude='./dist' --exclude='./build' \
  --exclude='./tests' --exclude='./docker' --exclude='./docs' --exclude='./scripts' \
  --exclude='./Dockerfile' --exclude='./docker-compose.yml' --exclude='./.dockerignore' \
  --exclude='./AGENTS.md' --exclude='./CLAUDE.md' --exclude='./.ai' --exclude='./.mcp.json' --exclude='./boost.json' --exclude='./phpunit.xml' --exclude='./package.json' --exclude='./package-lock.json' --exclude='./vite.config.js' \
  --exclude='./public' --exclude='./storage/logs' --exclude='./storage/framework' \
  --exclude='./bootstrap/cache' --exclude='*.sqlite' --exclude='.phpunit.result.cache' \
  . | tar -x -C "$APP"
cp .env.example "$APP/.env.example"
cp .env.cpanel.example "$APP/.env.cpanel.example"

# Empty runtime folders the app needs to write to.
mkdir -p "$APP/storage/logs" "$APP/storage/framework/cache/data" "$APP/storage/framework/sessions" \
         "$APP/storage/framework/views" "$APP/bootstrap/cache"

say "Installing production dependencies"
( cd "$APP" && composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader )

say "Preparing public_html"
cp -R public/. "$PUBLIC/"
# The app lives one folder up, in examinus-academy/, and public files live in public_html/.
sed -i "s#__DIR__\.'/\.\./#__DIR__.'/../examinus-academy/#g" "$PUBLIC/index.php"
sed -i 's#^\$app->handleRequest#$app->usePublicPath(__DIR__);\n$app->handleRequest#' "$PUBLIC/index.php"
rm -f "$PUBLIC/hot"
# PHP limits for cPanel (PHP-FPM reads .user.ini from the document root). Deliverable uploads are up to 20 MB.
# It replaces a .user.ini written by cPanel's MultiPHP INI Editor; change the limits here, not in cPanel.
cat > "$PUBLIC/.user.ini" <<'INI'
upload_max_filesize = 25M
post_max_size = 30M
memory_limit = 256M
max_execution_time = 120
INI

if ! grep -q "examinus-academy/vendor/autoload.php" "$PUBLIC/index.php" || ! grep -q "usePublicPath" "$PUBLIC/index.php"; then
  echo "index.php was not rewritten as expected" >&2
  exit 1
fi

say "Writing the release note"
{
  echo "Examinus Academy package"
  echo "Built: $(date -u +%Y-%m-%dT%H:%M:%SZ)"
  echo "Commit: $(git rev-parse --short HEAD 2>/dev/null || echo unknown)"
} > "$STAGE/RELEASE.txt"

say "Zipping"
if command -v zip >/dev/null 2>&1; then
  ( cd "$STAGE" && zip -qr "$DIST/examinus-academy.zip" . )
else
  ( cd "$STAGE" && python3 -m zipfile -c "$DIST/examinus-academy.zip" examinus-academy public_html RELEASE.txt )
fi

say "Done: $DIST/examinus-academy.zip ($(du -h "$DIST/examinus-academy.zip" | cut -f1))"
