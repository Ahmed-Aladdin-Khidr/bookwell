#!/usr/bin/env bash
# Builds the demo site: zips the plugin next to index.html and blueprint.json.
set -euo pipefail
cd "$(dirname "$0")/plugin"
rm -f ../site/bookwell.zip
zip -qr ../site/bookwell.zip bookwell -x '*.DS_Store'
echo "built site/bookwell.zip"
