<?php
use Bookwell\Marketing\InstallationPolicy;
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../plugin/bookwell-marketing/class-installation-policy.php';
final class MarketingInstallationPolicyTest extends TestCase {
 public function test_separate_marketing_and_explicit_local_qa_are_allowed(): void {
  self::assertTrue(InstallationPolicy::allows('https://bookwell.aladdinpop.com/',false));
  self::assertTrue(InstallationPolicy::allows('http://127.0.0.1:9430/',true));
  self::assertTrue(InstallationPolicy::allows('http://localhost:9430/',true));
  self::assertFalse(InstallationPolicy::allows('http://127.0.0.1:9430/',false));
 }
 public function test_studio_app_api_foreign_and_ambiguous_targets_are_rejected_even_in_qa(): void {
  foreach(['https://booking.aladdinpop.com/','https://app.bookwell.aladdinpop.com/','https://api.bookwell.aladdinpop.com/','https://bookwell.aladdinpop.com.evil.test/','http://bookwell.aladdinpop.com/','https://bookwell.aladdinpop.com:444/','https://user@bookwell.aladdinpop.com/','https://bookwell.aladdinpop.com/path/','https://bookwell.aladdinpop.com/?qa=1','https://bookwell.aladdinpop.com/#section','http://localhost:9431/'] as $url){self::assertFalse(InstallationPolicy::allows($url,true),$url);}
 }
}
