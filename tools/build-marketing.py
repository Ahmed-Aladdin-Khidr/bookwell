#!/usr/bin/env python3
"""Build only the public WordPress marketing surface, never the clinic/demo runtime."""
from pathlib import Path
import hashlib
import json
import shutil
import subprocess
from deployment_policy import validate_deployment, MARKETING_ROOT

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'dist-marketing'
PLUGINS = ('bookwell-marketing', 'bookwell-downloads', 'aladdin-site-tools')

def build():
    ui = ROOT / 'vendor-plugins/aladdin-ui/v1'
    security = ROOT / 'vendor-plugins/wp-speed-security/plugin/speed-security-toolkit'
    required = [ui / 'tokens.css', ui / 'contact-dock.css', ui / 'contact-dock.js', ui / 'lamp-shield.svg', security]
    if not all(path.exists() for path in required):
        raise SystemExit('Initialize the pinned shared UI/security submodules before building.')
    if OUT.exists():
        shutil.rmtree(OUT)
    content = OUT / 'wp-content'
    for name in PLUGINS:
        shutil.copytree(ROOT / 'plugin' / name, content / 'plugins' / name)
    shutil.copytree(ROOT / 'theme/bookwell', content / 'themes/bookwell')
    shutil.copytree(security, content / 'plugins/speed-security-toolkit')
    assets = content / 'plugins/aladdin-site-tools/assets'
    assets.mkdir(parents=True, exist_ok=True)
    for name in ('tokens.css', 'contact-dock.css', 'contact-dock.js', 'lamp-shield.svg'):
        shutil.copy2(ui / name, assets / name)
    shutil.copytree(ui / 'fonts', assets / 'fonts')
    shutil.copy2(ROOT / 'vendor-plugins/aladdin-ui/LICENSE', assets / 'LICENSE.aladdin-ui')
    for plugin, source, target in (
        ('bookwell-marketing', 'install-clinic-marketing.php', 'marketing.php'),
        ('bookwell-downloads', 'install-download-pages.php', 'downloads.php'),
    ):
        folder = content / 'plugins' / plugin / 'migrations'
        folder.mkdir(exist_ok=True)
        shutil.copy2(ROOT / 'tools' / source, folder / target)
    mu = content / 'mu-plugins'
    mu.mkdir()
    shutil.copy2(ROOT / 'hosted/bookwell-locale.php', mu / 'bookwell-locale.php')
    shutil.copy2(ROOT / 'hosted/bookwell-app-redirect.php', mu / 'bookwell-app-redirect.php')
    shutil.copytree(ROOT / 'hosted/bookwell-app-redirect', mu / 'bookwell-app-redirect')
    shutil.copy2(ROOT / 'hosted/wordpress-rewrites.conf', OUT / 'wordpress-rewrites.conf')
    manifest = {str(p.relative_to(OUT)): hashlib.sha256(p.read_bytes()).hexdigest()
                for p in sorted(OUT.rglob('*')) if p.is_file()}
    forbidden = ('plugins/bookwell/', 'plugins/bookwell-clinic/', 'plugins/bookwell-usage/',
                 'plugins/bookwell-pwa/', 'themes/brightsmile/', 'mu-plugins/bookwell-demo')
    if any(any(part in name for part in forbidden) for name in manifest):
        raise SystemExit('Legacy/demo/private runtime found in marketing artifact.')
    (OUT / 'manifest.json').write_text(json.dumps(manifest, indent=2) + '\n')
    commit = subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=ROOT, text=True).strip()
    (OUT / 'site-scope.json').write_text(json.dumps({
        'site': 'https://bookwell.aladdinpop.com', 'commit': commit,
        'purpose': 'public-marketing-only', 'runtimeAcceptance': False,
        'automaticDeployment': False, 'requiresSeparateWordPressSetup': True,
    }, indent=2) + '\n')
    validate_deployment(MARKETING_ROOT, OUT, manifest)
    print(json.dumps({'files': len(manifest), 'output': str(OUT), 'legacyRuntimeIncluded': False}))

if __name__ == '__main__':
    build()
