"""Fail if the deployed JWT submodule differs from Composer's audited source."""
import json
from pathlib import Path
import subprocess

root = Path(__file__).resolve().parents[2]
locked = json.loads((root / 'composer.lock').read_text())
packages = [p for p in locked['packages'] if p['name'] == 'firebase/php-jwt']
if len(packages) != 1:
    raise SystemExit('one_audited_jwt_package_required')
package = packages[0]
source = package.get('source', {})
if source.get('url') != 'https://github.com/googleapis/php-jwt.git':
    raise SystemExit('trusted_jwt_source_required')
head = subprocess.check_output(
    ['git', '-C', str(root / 'vendor-plugins/php-jwt'), 'rev-parse', 'HEAD'],
    text=True, timeout=10).strip()
if head != source.get('reference'):
    raise SystemExit('deployed_jwt_differs_from_audited_lock')
status = subprocess.check_output(
    ['git', '-C', str(root / 'vendor-plugins/php-jwt'), 'status', '--porcelain'],
    text=True, timeout=10).strip()
if status:
    raise SystemExit('deployed_jwt_source_must_be_clean')
print('Deployed JWT matches exact audited Composer source:', package['version'])
