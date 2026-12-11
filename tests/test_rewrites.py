import unittest,sys
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'tools'))
from rewrites import merge_wordpress_rules
BLOCK=(Path(__file__).resolve().parents[1]/'hosted/wordpress-rewrites.conf').read_text()
class RewriteTests(unittest.TestCase):
 def test_preserves_other_host_directives(self):
  old=b'Options -Indexes\n# BEGIN WordPress\nold rules\n# END WordPress\nHeader set X-Test yes\n'
  merged=merge_wordpress_rules(old,BLOCK)
  self.assertIn(b'Options -Indexes',merged);self.assertIn(b'Header set X-Test yes',merged);self.assertNotIn(b'old rules',merged)
 def test_repeat_is_idempotent(self):
  once=merge_wordpress_rules(None,BLOCK);self.assertEqual(once,merge_wordpress_rules(once,BLOCK))
 def test_rejects_ambiguous_blocks(self):
  with self.assertRaises(ValueError):merge_wordpress_rules(b'# BEGIN WordPress\nmissing end',BLOCK)
if __name__=='__main__':unittest.main()
