#!/usr/bin/env python3
"""Build a deterministic wp-content-only release; never package WordPress core/config."""
from pathlib import Path
import hashlib,json,re,shutil,subprocess,os
ROOT=Path(__file__).resolve().parents[1];out=ROOT/'dist';content=out/'wp-content'
if out.exists():shutil.rmtree(out)
for source,target in [(ROOT/'plugin/bookwell',content/'plugins/bookwell'),(ROOT/'theme/brightsmile',content/'themes/brightsmile'),(ROOT/'theme/bookwell',content/'themes/bookwell')]:shutil.copytree(source,target)
shutil.copytree(ROOT/'plugin/aladdin-site-tools',content/'plugins/aladdin-site-tools')
shutil.copytree(ROOT/'plugin/bookwell-marketing',content/'plugins/bookwell-marketing')
shutil.copytree(ROOT/'plugin/bookwell-downloads',content/'plugins/bookwell-downloads')
(content/'plugins/bookwell-downloads/migrations').mkdir()
shutil.copy2(ROOT/'tools/install-download-pages.php',content/'plugins/bookwell-downloads/migrations/downloads.php')
(content/'plugins/bookwell-marketing/migrations').mkdir()
shutil.copy2(ROOT/'tools/install-clinic-marketing.php',content/'plugins/bookwell-marketing/migrations/marketing.php')
shutil.copytree(ROOT/'plugin/bookwell-pwa',content/'plugins/bookwell-pwa')
shutil.copytree(ROOT/'plugin/bookwell-usage',content/'plugins/bookwell-usage')
shutil.copytree(ROOT/'plugin/bookwell-clinic',content/'plugins/bookwell-clinic')
jwt=content/'plugins/bookwell-clinic/vendor/php-jwt'
shutil.copytree(ROOT/'vendor-plugins/php-jwt/src',jwt)
shutil.copy2(ROOT/'vendor-plugins/php-jwt/LICENSE',jwt/'LICENSE')
shutil.copytree(ROOT/'vendor-plugins/wp-speed-security/plugin/speed-security-toolkit',content/'plugins/speed-security-toolkit')
ui=ROOT/'vendor-plugins/aladdin-ui/v1';shared=content/'plugins/aladdin-site-tools/assets'
shared.mkdir(parents=True,exist_ok=True)
shutil.copy2(ROOT/'vendor-plugins/aladdin-ui/LICENSE',shared/'LICENSE.aladdin-ui')
for name in ['tokens.css','contact-dock.css','contact-dock.js','lamp-shield.svg']:shutil.copy2(ui/name,shared/name)
shutil.copytree(ui/'fonts',shared/'fonts')
mu=content/'mu-plugins';(mu/'bookwell-demo').mkdir(parents=True)
shutil.copy2(ROOT/'hosted/bookwell-demo.php',mu/'bookwell-demo.php')
shutil.copy2(ROOT/'hosted/bookwell-locale.php',mu/'bookwell-locale.php')
shutil.copy2(ROOT / 'hosted/bookwell-app-redirect.php', mu / 'bookwell-app-redirect.php')
shutil.copytree(ROOT / 'hosted/bookwell-app-redirect', mu / 'bookwell-app-redirect')
shutil.copy2(ROOT/'site/demo-content.php',mu/'bookwell-demo/seed.php')
html=(ROOT/'site/index.html').read_text();match=re.search(r'<!-- Personal site analytics:.*?<script>(.*?)</script>',html,re.S)
if not match:raise SystemExit('Shared analytics script missing')
tracking="<?php\ndefined( 'ABSPATH' ) || exit;\nif ( strtolower( explode( ':', $_SERVER['HTTP_HOST'] ?? '' )[0] ) !== 'booking.aladdinpop.com' ) { return; }\nif ( current_user_can( 'manage_options' ) ) { echo \"<script>try{localStorage.setItem('ap_int','1');}catch(e){}</script>\"; }\n?>\n<script>"+match[1]+"</script>\n"
(mu/'bookwell-demo/tracking.php').write_text(tracking)
revision=os.getenv('GITHUB_SHA') or subprocess.check_output(['git','rev-parse','HEAD'],cwd=ROOT,text=True).strip()
(mu/'bookwell-demo/release.json').write_text(json.dumps({'commit':revision,'runtime':'hosted-wordpress'})+'\n')
manifest={str(p.relative_to(out)):hashlib.sha256(p.read_bytes()).hexdigest() for p in sorted(content.rglob('*')) if p.is_file()}
shutil.copy2(ROOT/'hosted/wordpress-rewrites.conf',out/'wordpress-rewrites.conf')
manifest['wordpress-rewrites.conf']=hashlib.sha256((out/'wordpress-rewrites.conf').read_bytes()).hexdigest()
shutil.copy2(ROOT/'hosted/cache-policy.json',out/'cache-policy.json')
manifest['cache-policy.json']=hashlib.sha256((out/'cache-policy.json').read_bytes()).hexdigest()
(out/'manifest.json').write_text(json.dumps(manifest,indent=2)+'\n')
print(json.dumps({'files':len(manifest),'bytes':sum(p.stat().st_size for p in content.rglob('*') if p.is_file()),'artifact':'dist/wp-content'}))
