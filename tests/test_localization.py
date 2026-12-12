"""Locale routing must not change WordPress admin/API/CLI preferences."""
import json
from pathlib import Path
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


class LocalizationRoutes(unittest.TestCase):
    def locale(self, **fixture):
        result = subprocess.run(
            ['php', str(ROOT / 'tests/locale-routes.php'), json.dumps(fixture)],
            check=True, capture_output=True, text=True,
        )
        payload = json.loads(result.stdout)
        self.assertEqual(payload['hooks'], {'locale': 1, 'determine_locale': 1})
        return payload['locale']

    def test_exact_arabic_segment_and_english_fallback(self):
        for path in ['/ar', '/ar/', '/ar/downloads/?source=test']:
            with self.subTest(path=path):
                self.assertEqual(self.locale(path=path), 'ar')
        for path in ['/', '/archive/', '/arabic/', '/downloads/?lang=ar']:
            with self.subTest(path=path):
                self.assertEqual(self.locale(path=path), 'en_US')

    def test_wordpress_managed_contexts_keep_their_locale(self):
        cases = [
            {'path': '/ar/', 'admin': True},
            {'path': '/ar/', 'ajax': True},
            {'path': '/ar/', 'cron': True},
            {'path': '/ar/', 'constants': {'WP_CLI': True}},
            {'path': '/ar/', 'constants': {'REST_REQUEST': True}},
            {'path': '/ar/', 'query': {'rest_route': '/bookwell/v1/status'}},
            {'path': '/wp-json/bookwell/v1/status'},
            {'path': '/wp-login.php'},
            {'path': '/wp-admin/'},
        ]
        for fixture in cases:
            with self.subTest(fixture=fixture):
                self.assertEqual(self.locale(**fixture), 'fr_FR')


if __name__ == '__main__':
    unittest.main()
