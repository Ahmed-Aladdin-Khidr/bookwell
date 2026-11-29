#!/usr/bin/env bash
# Builds the demo site: zips the plugin next to index.html and blueprint.json.
# Uses Python's zipfile because the Cloudflare Pages build image has no `zip`.
set -euo pipefail
cd "$(dirname "$0")"
rm -f site/bookwell.zip site/brightsmile.zip
python3 - <<'PY'
import os, zipfile
for src, out in [("plugin/bookwell", "site/bookwell.zip"), ("theme/brightsmile", "site/brightsmile.zip")]:
    base = os.path.dirname(src)
    with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
        for root, _, files in os.walk(src):
            for f in files:
                if f == ".DS_Store":
                    continue
                path = os.path.join(root, f)
                z.write(path, os.path.relpath(path, base))
PY
# Version the zip/blueprint URLs per commit: the zone's browser-cache TTL overrides _headers.
V="${CF_PAGES_COMMIT_SHA:-$(git rev-parse --short HEAD 2>/dev/null || date +%s)}"
V="${V:0:8}"
python3 - "$V" <<'PY'
import sys
v = sys.argv[1]
# Embed demo content PHP into the blueprint's runPHP step.
import json
bp = json.load(open("site/blueprint.json"))
for st in bp["steps"]:
    if st.get("code") == "__DEMO_CONTENT__":
        st["code"] = open("site/demo-content.php").read()
json.dump(bp, open("site/blueprint.json", "w"), indent=2)
for path, old, new in [
    ("site/blueprint.json", "bookwell.zip\"", f"bookwell.zip?v={v}\""),
    ("site/blueprint.json", "brightsmile.zip\"", f"brightsmile.zip?v={v}\""),
    ("site/index.html", "blueprint.json\"", f"blueprint.json?v={v}\""),
]:
    s = open(path).read()
    if old in s:
        open(path, "w").write(s.replace(old, new))
PY
echo "built site/bookwell.zip + site/brightsmile.zip (v=$V)"
