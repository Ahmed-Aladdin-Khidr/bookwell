#!/usr/bin/env python3
"""Create/reuse a separate synthetic WordPress site without touching real app records."""
import argparse,json,pathlib,re,secrets,shutil,subprocess
p=argparse.ArgumentParser();p.add_argument('--source',required=True);p.add_argument('--target',required=True);p.add_argument('--artifact',required=True);p.add_argument('--wp',required=True);p.add_argument('--url',default='http://localhost:9432');a=p.parse_args()
source=pathlib.Path(a.source).resolve();target=pathlib.Path(a.target).resolve();artifact=pathlib.Path(a.artifact).resolve();receipt=target/'bookwell-test-receipt.json';wp=['php',a.wp] if a.wp.endswith('.phar') else [a.wp]
if not a.url.startswith('http://localhost:') or not source.joinpath('wp-config.php').is_file():raise SystemExit('Explicit local source/site required')
def command(path,*args):
 result=subprocess.run(wp+['--path='+str(path),*args],text=True,capture_output=True)
 if result.returncode:raise RuntimeError(result.stderr[-1500:] or result.stdout[-1500:])
 return result.stdout
if receipt.exists():
 state=json.loads(receipt.read_text())
 if state['url']!=a.url or not re.fullmatch('bookwell_clinic_ci_[a-f0-9]{12}',state['database']):raise SystemExit('Existing preview identity mismatch')
else:
 if target.exists() and any(target.iterdir()):raise SystemExit('Target is not an empty isolated preview')
 target.mkdir(parents=True,exist_ok=True);database='bookwell_clinic_ci_'+secrets.token_hex(6)
 for directory in ['wp-admin','wp-includes']:shutil.copytree(source/directory,target/directory)
 for file in source.iterdir():
  if file.is_file() and (file.suffix=='.php' or file.name in ['license.txt','readme.html']) and file.name!='wp-config.php':shutil.copy2(file,target/file.name)
 config=(source/'wp-config.php').read_text();config,count=re.subn(r"(define\(\s*['\"]DB_NAME['\"]\s*,\s*)['\"][^'\"]+['\"]",lambda m:m[1]+repr(database),config)
 if count!=1:raise SystemExit('Could not isolate DB_NAME')
 (target/'wp-config.php').write_text(config);(target/'wp-config.php').chmod(0o600)
 state={'database':database,'url':a.url,'status':'creating'};receipt.write_text(json.dumps(state))
 command(source,'eval','global $wpdb; if ( false === $wpdb->query("CREATE DATABASE `'+database+'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci") ) { throw new RuntimeException("Test database creation failed"); }')
 command(target,'core','install','--url='+a.url,'--title=Bookwell synthetic QA','--admin_user=bookwell_qa','--admin_password='+secrets.token_urlsafe(40),'--admin_email=qa@example.invalid','--skip-email')
 state['status']='installed';receipt.write_text(json.dumps(state))
if state['status']!='installed':raise SystemExit('Incomplete preview setup; inspect its receipt before retrying')
command(target,'option','update','home',a.url)
command(target,'option','update','siteurl',a.url)
shutil.copytree(artifact/'wp-content',target/'wp-content',dirs_exist_ok=True)
command(target,'plugin','activate','bookwell-clinic')
print(json.dumps({'ready':True,'url':a.url,'database':state['database'],'path':str(target)}))
