#!/usr/bin/env python3
"""Guard the versioned public-only policy; never deploy from CI credentials."""
import copy,json
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
def expression(c):
 field='http.request.uri.path'
 blocked=' or '.join('('+field+' eq '+json.dumps(x)+' or starts_with('+field+', '+json.dumps(x+'/')+'))' for x in c['excludedPrefixes'])+' or '+field+' eq "/wp-login.php"'
 agents=' or '.join('lower(http.user_agent) contains '+json.dumps(x) for x in c['crawlerTokens'])
 public='('+field+' in {'+' '.join(json.dumps(x) for x in c['publicPaths'])+'} or (starts_with('+field+', "/wp-sitemap-") and ends_with('+field+', ".xml")))'
 return '(http.host eq "booking.aladdinpop.com" and http.request.method in {"GET" "HEAD"} and '+public+' and not ('+blocked+') and not (http.request.uri.query contains "rest_route" or http.request.uri.query contains "preview" or http.request.uri.query contains "_wpnonce" or http.request.uri.query contains "page_id=" or http.request.uri.query contains "author=") and not (http.cookie contains "wordpress_logged_in_" or http.cookie contains "wordpress_sec_") and (cf.client.bot or '+agents+'))'
def validate(c):
 assert c['allowedHost']=='booking.aladdinpop.com','Only the marketing host is allowed'
 assert set(c['excludedPrefixes'])=={'/app','/ar/app','/wp-admin','/wp-json','/api','/v1'},'Private exclusions must remain explicit'
 for path in c['publicPaths']:
  assert path.startswith('/') and not any(path==x or path.startswith(x+'/') for x in c['excludedPrefixes']) and path!='/wp-login.php','Private path in marketing allowlist'
 assert c['rule']['expression']==expression(c),'Cloudflare expression drifted from reviewed scope'
 headers=c['rule']['action_parameters']['headers'];assert set(headers)=={'user-agent','x-bookwell-original-user-agent'}
 assert headers['x-bookwell-original-user-agent']=={'operation':'set','expression':'http.user_agent'}
 assert headers['user-agent']=={'operation':'set','value':'facebookexternalhit/1.1'}
 assert c['rule']['action']=='rewrite' and c['rule']['enabled'] is True
if __name__=='__main__':
 policy=json.loads((ROOT/'infrastructure/cloudflare/social-preview.json').read_text());validate(policy)
 for host in ['api.booking.aladdinpop.com','api-booking.aladdinpop.com','aladdinpop.com','booking.aladdinpop.com.evil.invalid']:
  bad=copy.deepcopy(policy);bad['allowedHost']=host
  try:validate(bad)
  except AssertionError:pass
  else:raise SystemExit('Backend/other host accepted')
 for path in ['/app','/app/appointments','/ar/app/queue','/wp-json/bookwell-clinic/v1/me','/wp-admin/admin-ajax.php','/wp-login.php','/api/me','/v1/me']:
  bad=copy.deepcopy(policy);bad['publicPaths'].append(path)
  try:validate(bad)
  except AssertionError:pass
  else:raise SystemExit('Private route accepted')
 print('Verified public marketing scope, private/backend exclusions and original client preservation.')
