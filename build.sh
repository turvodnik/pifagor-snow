#!/bin/sh
# Builds dist/pifagor-snow.zip: minifies src/snow.js, compiles the translation, packs only what WordPress needs.
set -e
cd "$(dirname "$0")"
npx -y terser@5 src/snow.js -c passes=2 -m --toplevel -o assets/snow.min.js
grep -q PFSNOW_CFG assets/snow.min.js
msgfmt -o languages/pifagor-snow-ru_RU.mo languages/pifagor-snow-ru_RU.po
for f in pifagor-snow.php uninstall.php; do php -l "$f" >/dev/null; done
rm -rf dist && mkdir -p dist/pifagor-snow/assets dist/pifagor-snow/languages
cp pifagor-snow.php uninstall.php readme.txt dist/pifagor-snow/
cp assets/snow.min.js dist/pifagor-snow/assets/
cp languages/*.mo languages/*.po dist/pifagor-snow/languages/
(cd dist && zip -qr -X pifagor-snow.zip pifagor-snow && rm -rf pifagor-snow)
echo "dist/pifagor-snow.zip: $(wc -c < dist/pifagor-snow.zip | tr -d ' ') bytes, snow.min.js $(wc -c < assets/snow.min.js | tr -d ' ') bytes ($(gzip -9c assets/snow.min.js | wc -c | tr -d ' ') gzip)"
