#!/usr/bin/env python3
"""Exercise simultaneous real MySQL reservations and clinic role transitions."""
import argparse, concurrent.futures, json, pathlib, subprocess, tempfile
p=argparse.ArgumentParser();p.add_argument('--wp',required=True);p.add_argument('--path',required=True);a=p.parse_args();root=pathlib.Path(__file__).resolve().parents[1]
wp_command=['php',a.wp] if a.wp.endswith('.phar') else [a.wp]
with tempfile.TemporaryDirectory(prefix='bookwell-appointments-') as directory:
 fixture=pathlib.Path(directory)/'fixture.json'
 def run(action):
  output=subprocess.check_output(wp_command+['--path='+a.path,'--skip-plugins=bookwell-clinic','eval-file',str(root/'tools/clinic-appointment-fixture.php'),str(root),action,str(fixture)],text=True)
  return json.loads(output)
 try:
  assert run('setup')['ready']
  with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
   results=list(pool.map(run,['book1','book2']))
  assert sorted(x['status'] for x in results)==[201,409],results
  winner=next(i+1 for i,r in enumerate(results) if r['status']==201)
  retry=run('book'+str(winner));assert retry['status']==200 and retry['result']['replayed'],retry
  assert run('workflow')['workflow']
  print(json.dumps({'simultaneous_booking_statuses':[r['status'] for r in results],'retry_idempotent':True,'role_workflow':True}))
 finally:
  if fixture.exists():run('cleanup')
