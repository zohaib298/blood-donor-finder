#!/bin/sh
# Rebuild resources/fonts/nastaliq.woff2 after adding Urdu text to the views.
# Needs: npm install, pip install fonttools brotli
set -e
cd "$(dirname "$0")/.."
grep -rhoP '[\x{0600}-\x{06FF}]' resources/views app/Support | sort -u | tr -d '\n' > /tmp/urdu-chars.txt
pyftsubset node_modules/@fontsource/noto-nastaliq-urdu/files/noto-nastaliq-urdu-arabic-400-normal.woff2 \
    --text-file=/tmp/urdu-chars.txt --unicodes=U+0020 --layout-features='*' --flavor=woff2 --output-file=resources/fonts/nastaliq.woff2
