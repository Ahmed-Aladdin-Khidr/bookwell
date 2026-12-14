import json, sys, tempfile, unittest
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'tools'))
from deployment_policy import validate_deployment, MARKETING_ROOT, STUDIO_ROOT

class DeploymentPolicyTests(unittest.TestCase):
 def setUp(self):
  self.tmp=tempfile.TemporaryDirectory(); self.addCleanup(self.tmp.cleanup); self.path=Path(self.tmp.name)
  self.scope={'site':'https://bookwell.aladdinpop.com','purpose':'public-marketing-only'}
  self.save()
  self.manifest={name:'fixture' for name in ['wordpress-rewrites.conf','wp-content/themes/bookwell/functions.php','wp-content/plugins/bookwell-marketing/bookwell-marketing.php','wp-content/mu-plugins/bookwell-locale.php']}
 def save(self): (self.path/'site-scope.json').write_text(json.dumps(self.scope))
 def test_exact_marketing_destination(self): self.assertTrue(validate_deployment(MARKETING_ROOT,self.path,self.manifest))
 def test_reviewed_app_redirect_files_allowed_without_broad_mu_access(self):
  manifest={**self.manifest,'wp-content/mu-plugins/bookwell-app-redirect.php':'fixture','wp-content/mu-plugins/bookwell-app-redirect/class-policy.php':'fixture'}
  self.assertTrue(validate_deployment(MARKETING_ROOT,self.path,manifest))
  for name in ['wp-content/mu-plugins/bookwell-app-redirect/unreviewed.php','wp-content/mu-plugins/bookwell-app-redirect-private.php']:
   with self.subTest(name=name),self.assertRaises(ValueError):validate_deployment(MARKETING_ROOT,self.path,{**manifest,name:'fixture'})
 def test_marketing_cannot_overwrite_studio(self):
  with self.assertRaises(ValueError): validate_deployment(STUDIO_ROOT,self.path,self.manifest)
 def test_app_api_foreign_and_parent_roots_rejected(self):
  for root in ['/app.bookwell.aladdinpop.com/htdocs','/api.bookwell.aladdinpop.com/htdocs','/htdocs','/bookwell.aladdinpop.com/htdocs/..']:
   with self.subTest(root=root),self.assertRaises(ValueError): validate_deployment(root,self.path,self.manifest)
 def test_private_demo_and_path_injection_rejected(self):
  for name in ['wp-content/plugins/bookwell-clinic/api.php','wp-content/mu-plugins/bookwell-demo.php','wp-content/plugins/bookwell/bookwell.php','wp-config.php','../wp-config.php','/wp-content/themes/bookwell/test.php','wp-content/themes/bookwell/../escape.php','cache-policy.json']:
   with self.subTest(name=name),self.assertRaises(ValueError): validate_deployment(MARKETING_ROOT,self.path,{**self.manifest,name:'fixture'})
 def test_scope_cannot_name_old_studio(self):
  self.scope['site']='https://booking.aladdinpop.com';self.save()
  with self.assertRaises(ValueError):validate_deployment(MARKETING_ROOT,self.path,self.manifest)
 def test_missing_entrypoint_rejected(self):
  del self.manifest['wp-content/themes/bookwell/functions.php']
  with self.assertRaises(ValueError):validate_deployment(MARKETING_ROOT,self.path,self.manifest)
 def test_studio_legacy_artifact_unchanged(self):
  (self.path/'site-scope.json').unlink()
  self.assertFalse(validate_deployment(STUDIO_ROOT,self.path,{'cache-policy.json':'fixture'}))
