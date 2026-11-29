#!/usr/bin/env bash
# Builds the demo site: zips the plugin next to index.html and blueprint.json.
# Uses Python's zipfile because the Cloudflare Pages build image has no `zip`.
set -euo pipefail
cd "$(dirname "$0")"
rm -f site/bookwell.zip
python3 - <<'PY'
import os, zipfile
with zipfile.ZipFile("site/bookwell.zip", "w", zipfile.ZIP_DEFLATED) as z:
    for root, _, files in os.walk("plugin/bookwell"):
        for f in files:
            if f == ".DS_Store":
                continue
            path = os.path.join(root, f)
            z.write(path, os.path.relpath(path, "plugin"))
PY
echo "built site/bookwell.zip"
