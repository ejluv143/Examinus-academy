#!/bin/sh
# Downloads the WordCraft web build (a word processor that runs in the browser) into public/wordcraft/.
# https://github.com/storytold/wordcraft  (Apache-2.0 OR MIT). It is not kept in git: it is about 70 MB.
# The version and the SHA-256 are pinned; the download is refused if the checksum does not match.
set -eu

VERSION="0.19.1"
SHA256="4124c4979e85619f00c12129b87164c841befeffafd752ab07cfe6ddc02a051a"
URL="https://github.com/storytold/wordcraft/releases/download/v${VERSION}/wordcraft-web-${VERSION}.zip"

cd "$(dirname "$0")/.."
DEST="public/wordcraft"

if [ -f "$DEST/.version" ] && [ "$(cat "$DEST/.version")" = "$VERSION" ]; then
    echo "WordCraft $VERSION is already in $DEST"
    exit 0
fi

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

echo "Downloading WordCraft $VERSION ..."
curl -fsSL "$URL" -o "$TMP/wordcraft.zip"
echo "$SHA256  $TMP/wordcraft.zip" | sha256sum -c - >/dev/null || { echo "Checksum mismatch: not using the download." >&2; exit 1; }

unzip -q "$TMP/wordcraft.zip" -d "$TMP/x"
rm -rf "$DEST"
mkdir -p "$DEST"
cp -r "$TMP/x/wordcraft-web-${VERSION}/." "$DEST/"
echo "$VERSION" > "$DEST/.version"
echo "WordCraft $VERSION installed in $DEST"
