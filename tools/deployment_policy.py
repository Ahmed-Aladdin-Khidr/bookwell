"""Exact site and artifact boundaries for the two independent WordPress sites."""
import json
from pathlib import Path

MARKETING_ROOT = '/bookwell.aladdinpop.com/htdocs'
STUDIO_ROOT = '/booking.aladdinpop.com/htdocs'
MARKETING_PREFIXES = (
    'wp-content/plugins/bookwell-marketing/',
    'wp-content/plugins/bookwell-downloads/',
    'wp-content/plugins/aladdin-site-tools/',
    'wp-content/plugins/speed-security-toolkit/',
    'wp-content/themes/bookwell/',
)

def validate_deployment(root, artifact, manifest):
    if root not in (STUDIO_ROOT, MARKETING_ROOT):
        raise ValueError('Unrelated deployment root')
    if root == STUDIO_ROOT:
        if (artifact / 'site-scope.json').exists():
            raise ValueError('Standalone marketing cannot deploy to the studio')
        return False
    scope = json.loads((artifact / 'site-scope.json').read_text())
    if scope.get('site') != 'https://bookwell.aladdinpop.com' or scope.get('purpose') != 'public-marketing-only':
        raise ValueError('Exact standalone marketing scope required')
    if not manifest or 'wordpress-rewrites.conf' not in manifest:
        raise ValueError('Incomplete marketing artifact')
    for name in manifest:
        path = Path(name)
        if path.is_absolute() or '..' in path.parts or '\\' in name:
            raise ValueError('Unsafe marketing path')
        if name not in ('wordpress-rewrites.conf', 'wp-content/mu-plugins/bookwell-locale.php', 'wp-content/mu-plugins/bookwell-app-redirect.php', 'wp-content/mu-plugins/bookwell-app-redirect/class-policy.php') and not name.startswith(MARKETING_PREFIXES):
            raise ValueError('Private/demo/unreviewed runtime excluded from marketing')
    for entry in ('wp-content/themes/bookwell/functions.php', 'wp-content/plugins/bookwell-marketing/bookwell-marketing.php'):
        if entry not in manifest:
            raise ValueError('Required marketing entry point absent')
    return True
