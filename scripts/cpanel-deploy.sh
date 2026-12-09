#!/usr/bin/env bash
#
# Deploy from cPanel's Git Version Control (run by .cpanel.yml from the repository clone).
# See docs/deploy-cpanel.md, "Deploying with cPanel Git Version Control".
#
# Layout: the app lives in APP_PATH (default ~/sites/examinus-academy) and the domain's document root is its
# public/ folder, so .env, storage/ and the code stay out of reach of the web.
#
# The clone has no vendor/, no built assets and no WordCraft (none are in git), so this script:
#   1. builds the release in <APP_PATH>.build: Composer packages, WordCraft, CSS and JS (needs Node.js and npm).
#      The site stays up meanwhile, and a failed build changes nothing that is live.
#   2. puts the site in maintenance mode and keeps the running version in <APP_PATH>.previous for a rollback
#      (code only, not the database)
#   3. copies the build to APP_PATH, keeping .env, storage/, bootstrap/cache/, public/.well-known/ and the PHP
#      handler lines cPanel adds to public/.htaccess
#   4. migrates, refreshes the caches and ends maintenance mode
#
# Settings: ~/.examinus-academy-deploy (optional, shell syntax), for example
#   APP_PATH=$HOME/sites/examinus-academy
#   PHP_BIN=/opt/cpanel/ea-php83/root/usr/bin/php
#   COMPOSER_BIN=/opt/cpanel/composer/bin/composer
#   NPM_BIN=npm
set -euo pipefail

REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SETTINGS="${DEPLOY_SETTINGS:-$HOME/.examinus-academy-deploy}"
# shellcheck disable=SC1090
[ -f "$SETTINGS" ] && . "$SETTINGS"

APP_PATH="${APP_PATH:-$HOME/sites/examinus-academy}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"
APP_PATH="${APP_PATH%/}"
BUILD="$APP_PATH.build"
HANDLER_BEGIN='# php -- BEGIN cPanel-generated handler'
HANDLER_END='# php -- END cPanel-generated handler'

WENT_DOWN=0
say() { printf '\n==> %s\n' "$*"; }
on_error() {
  if [ "$WENT_DOWN" = 1 ]; then
    echo "The site is still in maintenance mode. Fix the error and deploy again, or roll back (docs/deploy-cpanel.md)." >&2
  fi
}
fail() { echo "Deploy stopped: $*" >&2; on_error; exit 1; }
trap on_error ERR

# ---- checks, before anything changes ------------------------------------------------------------------------
"$PHP_BIN" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' \
  || fail "$PHP_BIN is PHP $("$PHP_BIN" -r 'echo PHP_VERSION;'); 8.3 or newer is needed. Set PHP_BIN in $SETTINGS."
command -v "$COMPOSER_BIN" >/dev/null || fail "Composer ($COMPOSER_BIN) not found. Set COMPOSER_BIN in $SETTINGS."
command -v "$NPM_BIN" >/dev/null \
  || fail "npm ($NPM_BIN) not found, so the CSS and JS cannot be built here. Ask IT for Node.js, set NPM_BIN in $SETTINGS, or deploy the release zip instead (docs/deploy-cpanel.md)."
[ -f "$APP_PATH/.env" ] || fail "$APP_PATH/.env is missing. Create it from .env.cpanel.example first (docs/deploy-cpanel.md, First install)."
grep -Eq '^APP_KEY=["'"'"']?base64:' "$APP_PATH/.env" \
  || fail "APP_KEY in $APP_PATH/.env is empty. Generate one first (docs/deploy-cpanel.md, First install)."

# The domain must serve APP_PATH/public, and nothing may serve a folder above it (that would put .env and the
# uploads on the web). SKIP_DOCROOT_CHECK=1 in the settings file skips the cPanel lookup after a check by hand.
SKIP_DOCROOT_CHECK="${SKIP_DOCROOT_CHECK:-0}" bash "$REPO/scripts/check-docroot.sh" "$APP_PATH" "$PHP_BIN" || fail "see above."

artisan() { ( cd "$APP_PATH" && "$PHP_BIN" artisan "$@" ); }

# ---- 1. build, while the site stays up ----------------------------------------------------------------------
say "Building in $BUILD"
mkdir -p "$BUILD"
# vendor/, node_modules/ and WordCraft are kept between deploys to save time.
rsync -a --delete \
  --exclude='/.git/' --exclude='/.github/' --exclude='/.env' --exclude='/.env.backup' --exclude='/.env.production' \
  --exclude='/storage/' --exclude='/bootstrap/cache/' --exclude='/vendor/' --exclude='/node_modules/' \
  --exclude='/public/build/' --exclude='/public/wordcraft/' --exclude='/public/hot' --exclude='/dist/' \
  --exclude='/tests/' --exclude='/docker/' --exclude='/docs/' --exclude='/Dockerfile*' --exclude='/docker-compose.yml' \
  --exclude='/.dockerignore' --exclude='/render.yaml' --exclude='/.cpanel.yml' --exclude='/AGENTS.md' --exclude='/CLAUDE.md' \
  --exclude='/.ai/' --exclude='/.mcp.json' --exclude='/boost.json' --exclude='/phpunit.xml' --exclude='/.devenv/' \
  --exclude='/devenv.*' --exclude='*.sqlite' --exclude='.phpunit.result.cache' \
  "$REPO/" "$BUILD/"

( cd "$BUILD" && "$COMPOSER_BIN" install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader )
( cd "$BUILD" && sh scripts/fetch-wordcraft.sh )
rm -rf "$BUILD/public/build"
( cd "$BUILD" && "$NPM_BIN" ci --no-audit --no-fund && "$NPM_BIN" run build )
[ -f "$BUILD/public/build/manifest.json" ] || fail "the asset build did not produce public/build/manifest.json."

# ---- 2. maintenance mode and the rollback copy --------------------------------------------------------------
if [ -f "$APP_PATH/artisan" ] && [ -f "$APP_PATH/vendor/autoload.php" ]; then
  say "Maintenance mode on"
  artisan down --retry=60 || true
  WENT_DOWN=1

  say "Keeping the running version in $APP_PATH.previous"
  rsync -a --delete --exclude='/.env' --exclude='/storage/' --exclude='/bootstrap/cache/' \
    "$APP_PATH/" "$APP_PATH.previous/"
fi

# ---- 3. app -------------------------------------------------------------------------------------------------
# cPanel's MultiPHP Manager writes the domain's PHP version into public/.htaccess; keep those lines.
HANDLER="$(sed -n "/^$HANDLER_BEGIN/,/^$HANDLER_END/p" "$APP_PATH/public/.htaccess" 2>/dev/null || true)"

say "Copying the build to $APP_PATH"
mkdir -p "$APP_PATH"
rsync -a --delete --exclude='/.env' --exclude='/storage/' --exclude='/bootstrap/cache/' --exclude='/node_modules/' \
  --exclude='/public/.well-known/' \
  "$BUILD/" "$APP_PATH/"
[ -n "$HANDLER" ] && printf '\n%s\n' "$HANDLER" >> "$APP_PATH/public/.htaccess"
mkdir -p "$APP_PATH/storage/app" "$APP_PATH/storage/logs" "$APP_PATH/storage/framework/cache/data" \
         "$APP_PATH/storage/framework/sessions" "$APP_PATH/storage/framework/views" "$APP_PATH/bootstrap/cache"
# Cached config, routes and package lists from the old version could name classes that are gone.
rm -f "$APP_PATH"/bootstrap/cache/*.php
artisan package:discover

# ---- 4. database, caches, back up ---------------------------------------------------------------------------
say "Migrating and caching"
artisan migrate --force
artisan config:cache
artisan route:cache
artisan view:cache
artisan event:cache

artisan up
WENT_DOWN=0
say "Deployed $(git -C "$REPO" rev-parse --short HEAD 2>/dev/null || echo '') to $APP_PATH (document root: $APP_PATH/public)"
