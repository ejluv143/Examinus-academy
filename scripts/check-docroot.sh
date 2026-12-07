#!/usr/bin/env bash
#
# Run on the cPanel server before a deploy. Stops (exit 1) unless a domain serves <app path>/public and no domain
# serves a folder that contains the app, since that would put .env and the uploads on the web. Also refuses an app
# path inside public_html (or www, cPanel's link to it).
#
#   bash scripts/check-docroot.sh <app path> [php binary]
#
# cPanel's uapi lists the document roots. When they cannot be read, check cPanel -> Domains by hand and set
# SKIP_DOCROOT_CHECK=1 to deploy anyway.
# Used by scripts/cpanel-deploy.sh and the deploy job in .github/workflows/release.yml.
set -euo pipefail

APP_PATH="${1:?usage: check-docroot.sh <app path> [php binary]}"
APP_PATH="${APP_PATH%/}"
PHP_BIN="${2:-php}"

fail() { echo "Deploy stopped: $*" >&2; exit 1; }

REAL_APP="$(readlink -f "$APP_PATH" 2>/dev/null || echo "$APP_PATH")"
case "$APP_PATH/|$REAL_APP/" in
  *"/public_html/"*|*"/www/"*) fail "the app path ($APP_PATH) is inside public_html. Use \$HOME/sites/examinus-academy." ;;
esac

[ "${SKIP_DOCROOT_CHECK:-0}" != 1 ] || { echo "Document root check skipped (SKIP_DOCROOT_CHECK=1)."; exit 0; }

HINT="Check cPanel -> Domains by hand (a domain must serve $APP_PATH/public and none may serve a folder above it), then set SKIP_DOCROOT_CHECK=1."
command -v uapi >/dev/null 2>&1 || fail "cannot check the document roots: uapi is not available. $HINT"
ROOTS="$(uapi --output=json DomainInfo domains_data format=list 2>/dev/null \
  | "$PHP_BIN" -r '$d = json_decode(stream_get_contents(STDIN), true)["result"]["data"] ?? []; foreach ($d as $x) { if (!empty($x["documentroot"])) echo $x["domain"], "\t", $x["documentroot"], "\n"; }' || true)"
[ -n "$ROOTS" ] || fail "cannot check the document roots: uapi returned none. $HINT"

SERVED=0
while IFS="$(printf '\t')" read -r domain root; do
  root="$(readlink -f "${root%/}" 2>/dev/null || echo "${root%/}")"
  [ "$root" = "$REAL_APP/public" ] && SERVED=1 && continue
  case "$REAL_APP/" in "$root/"*) fail "$domain serves $root, which contains the app. Change its document root to $APP_PATH/public in cPanel (Domains) first." ;; esac
done <<< "$ROOTS"
[ "$SERVED" = 1 ] || fail "no domain has $APP_PATH/public as its document root. Set it in cPanel (Domains), then deploy again."
echo "Document roots OK: $APP_PATH/public is served and nothing above it is."
