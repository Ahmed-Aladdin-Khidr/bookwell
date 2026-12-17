#!/usr/bin/env python3
"""Deploy only a hash-manifested wp-content release, stage first, bootstrap last."""
import argparse,ftplib,hashlib,io,json,os,time
from pathlib import Path
from rewrites import merge_wordpress_rules
from deployment_policy import validate_deployment
p=argparse.ArgumentParser();p.add_argument('--artifact',default='dist');p.add_argument('--remote-root',required=True);p.add_argument('--backup',required=True);p.add_argument('--credentials');p.add_argument('--dry-run',action='store_true');p.add_argument('--rewrites-only',action='store_true');a=p.parse_args()
root='/'+a.remote_root.strip('/')
artifact=Path(a.artifact);manifest=json.loads((artifact/'manifest.json').read_text());backup=Path(a.backup);backup.mkdir(parents=True,exist_ok=True)
marketing=validate_deployment(root,artifact,manifest)
settings={'host':os.getenv('FTP_SERVER'),'user':os.getenv('FTP_USERNAME'),'pass':os.getenv('FTP_PASSWORD')}
if a.credentials:
 for line in Path(a.credentials).expanduser().read_text().splitlines():
  k,sep,v=line.partition('=')
  if sep and k.strip() in settings:settings[k.strip()]=v.strip().strip('\"\'')
if not all(settings.values()):raise SystemExit('Missing FTP configuration')
if settings['user']!='if0_43621506':raise SystemExit('Unexpected personal hosting account')
sha=lambda b:hashlib.sha256(b).hexdigest()
for name,digest in manifest.items():
 rel=Path(name)
 if rel.is_absolute() or '..' in rel.parts or (rel.parts[0]!='wp-content' and name not in ['wordpress-rewrites.conf','cache-policy.json']):raise SystemExit('Unsafe release path')
 if sha((artifact/name).read_bytes())!=digest:raise SystemExit('Release manifest mismatch')
# Loader last so its dependencies are present before the first request can activate it.
payload={name:(artifact/name).read_bytes() for name in manifest}
entrypoints={'wp-content/plugins/bookwell/bookwell.php','wp-content/plugins/aladdin-site-tools/aladdin-site-tools.php','wp-content/plugins/speed-security-toolkit/speed-security-toolkit.php','wp-content/themes/brightsmile/functions.php','wp-content/themes/bookwell/functions.php','wp-content/plugins/bookwell-marketing/bookwell-marketing.php','wp-content/plugins/bookwell-downloads/bookwell-downloads.php'}
names=sorted((n for n in manifest if n not in ['wordpress-rewrites.conf','cache-policy.json']),key=lambda n:(2 if n=='wp-content/mu-plugins/bookwell-demo.php' else 1 if n in entrypoints else 0,n))
state={'root':root,'files':{},'status':'inspecting','at':time.time()};staged={};changed=[]
with ftplib.FTP(timeout=30) as ftp:
 def connect():
  ftp.close();ftp.connect(settings['host']);ftp.login(settings['user'],settings['pass']);ftp.cwd(root)
 # The free host randomly stalls data connections: reconnect and repeat. Only for
 # operations that are safe to repeat (every path below is absolute).
 def retry(operation,attempts=5):
  for attempt in range(attempts):
   try:
    if attempt:connect()
    return operation()
   except (OSError,EOFError,ftplib.error_temp,ftplib.error_reply,ftplib.error_proto) as e:
    if attempt==attempts-1:raise
    print(json.dumps({'status':'retrying','attempt':attempt+1,'error':type(e).__name__}),flush=True);time.sleep(2*(attempt+1))
 def upload(path,content):retry(lambda:ftp.storbinary('STOR '+path,io.BytesIO(content)))
 retry(connect)
 if 'wp-config.php' not in retry(ftp.nlst):raise SystemExit('WordPress installation not confirmed')
 def read(path):
  def fetch():
   parts=[];ftp.retrbinary('RETR '+path,parts.append);return b''.join(parts)
  try:return retry(fetch)
  except ftplib.error_perm as e:
   if str(e).startswith('550'):return None
   raise
 def mkdirs(folder):
  base=root
  for part in Path(folder).parts:
   base+='/'+part
   try:ftp.mkd(base)
   except ftplib.error_perm:
    ftp.cwd(base)
 cache_policy={} if marketing else json.loads(payload.pop('cache-policy.json'))
 if not marketing:manifest.pop('cache-policy.json')
 cache_path=root+'/wp-content/w3tc-config/master.php';cache_before=read(cache_path)
 cache_change=None
 if cache_policy and cache_before is not None:
  text=cache_before.decode();offset=text.index('{');prefix=text[:offset]
  if '<?php' not in prefix or not any(x in prefix for x in ['exit','die']):raise RuntimeError('Unrecognized protected W3TC config format')
  config=json.loads(text[offset:]);prior={k:config.get(k) for k in cache_policy}
  for key,value in cache_policy.items():
   config[key]=list(dict.fromkeys(config.get(key,[])+value)) if isinstance(value,list) else value
  cache_after=(prefix+json.dumps(config,indent=4)+'\n').encode()
  if cache_after!=cache_before:cache_change=(cache_path,cache_before,cache_after,prior)
 rules=merge_wordpress_rules(read(root+'/.htaccess'),payload.pop('wordpress-rewrites.conf').decode())
 manifest.pop('wordpress-rewrites.conf');manifest['.htaccess']=sha(rules);payload['.htaccess']=rules
 names=['.htaccess'] if a.rewrites_only else ['.htaccess']+names
 for name in names:
  old=read(root+'/'+name);state['files'][name]={'before':sha(old) if old is not None else None,'after':manifest[name]}
  if old is not None:
   dest=backup/name;dest.parent.mkdir(parents=True,exist_ok=True);dest.write_bytes(old)
 (backup/'receipt.json').write_text(json.dumps(state,indent=2))
 if a.dry_run:print(json.dumps({'status':'preflight','files':len(names),'root':root}));raise SystemExit(0)
 try:
  if cache_change and not a.dry_run:
   path,old,new,prior=cache_change
   temp=path.rsplit('/',1)[0]+'/.bookwell-cache-policy-'+str(time.time_ns())+'.php'
   try:
    upload(temp,new)
    if sha(read(temp))!=sha(new) or sha(read(path))!=sha(old):raise RuntimeError('Cache policy preflight/readback mismatch')
    ftp.rename(temp,path)
    if sha(read(path))!=sha(new):raise RuntimeError('Cache policy published mismatch')
    # Keep only selected nonsecret settings in public CI artifacts, never raw config.
    state['cache_policy']={'before':prior,'after':{k:config[k] for k in cache_policy},'verified':True}
    (backup/'receipt.json').write_text(json.dumps(state,indent=2))
   finally:
    try:ftp.delete(temp)
    except ftplib.error_perm:pass
  for i,name in enumerate(names):
   if state['files'][name]['before']==manifest[name]:continue
   rel=Path(name);mkdirs(rel.parent)
   # This host recompresses image-extension uploads. Neutral staging preserves
   # the reviewed bytes; the final rename and readback are still hash verified.
   temporary=('bookwell-rewrites-'+str(time.time_ns())+'.tmp') if name=='.htaccess' else str(rel.parent/('.bw-stage-'+str(time.time_ns())+'-'+rel.name+'.tmp'))
   staged[name]=temporary
   # A dropped data connection can leave a short or empty file: upload again.
   for attempt in range(4):
    upload(root+'/'+temporary,payload[name])
    staged_bytes=read(root+'/'+temporary)
    if staged_bytes is not None and sha(staged_bytes)==manifest[name]:break
    print(json.dumps({'status':'reuploading','file':name,'attempt':attempt+1}),flush=True);time.sleep(2*(attempt+1))
   else:
    raise RuntimeError(f'Staged checksum mismatch: {name}; expected {len(payload[name])} bytes, received {len(staged_bytes) if staged_bytes is not None else "missing"}')
   if i%8==0:print(json.dumps({'status':'staging','files':i+1,'total':len(names)}),flush=True)
  for name,temp in staged.items():
   current=read(root+'/'+name)
   if (sha(current) if current is not None else None)!=state['files'][name]['before']:raise RuntimeError('Remote changed since backup')
   ftp.rename(root+'/'+temp,root+'/'+name);changed.append(name)
  for name in names:
   if sha(read(root+'/'+name))!=manifest[name]:raise RuntimeError('Published checksum mismatch')
  state['status']='uploaded_hash_verified';(backup/'receipt.json').write_text(json.dumps(state,indent=2));print(json.dumps({'status':state['status'],'files':len(names),'root':root}))
 except Exception:
  if cache_change:
   upload(cache_change[0],cache_change[1])
  for name in reversed(changed):
   old=backup/name
   if old.exists():upload(root+'/'+name,old.read_bytes())
   else:ftp.delete(root+'/'+name)
  state['status']='rolled_back';(backup/'receipt.json').write_text(json.dumps(state,indent=2));raise
 finally:
  for temp in staged.values():
   try:ftp.delete(root+'/'+temp)
   except ftplib.error_perm:pass
