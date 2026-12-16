<?php
use Bookwell\Downloads\Campaign_Link;
use Bookwell\Downloads\Release;
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../plugin/bookwell-downloads/class-release.php';
require_once __DIR__ . '/../plugin/bookwell-downloads/class-campaign-link.php';
final class ClinicCampaignLinkTest extends TestCase {
 private const SLUG='clinic-aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
 public function test_language_and_clinic_are_preserved_through_the_download_and_web_routes():void {
  foreach(array('en','ar')as$lang){$prefix='ar'===$lang?'/ar':'';$path=$prefix.'/go/'.self::SLUG.'/';self::assertSame(array('slug'=>self::SLUG,'language'=>$lang),Campaign_Link::parse($path));self::assertSame('https://bookwell.aladdinpop.com'.$path,Campaign_Link::campaign_url(self::SLUG,$lang));self::assertSame($prefix.'/downloads/?clinic='.self::SLUG,Campaign_Link::download_path(self::SLUG,$lang));self::assertSame('https://app.bookwell.aladdinpop.com'.$prefix.'/app/clinics/'.self::SLUG.'/',Campaign_Link::web_url(self::SLUG,$lang));}
 }
 public function test_malformed_or_private_paths_cannot_become_destinations():void {
  foreach(array('/admin/','/go/../../admin/','/go/clinic-1/','https://evil.invalid/go/'.self::SLUG.'/','/go/'.self::SLUG.'/?redirect=https://evil.invalid','/go/'.self::SLUG.'/%2fadmin')as$path){self::assertNull(Campaign_Link::parse($path));}
 }
 public function test_android_intent_fallback_is_fixed_and_contains_no_repository_navigation():void {
  $uri=Campaign_Link::android_intent(self::SLUG,'ar');self::assertStringStartsWith('intent://bookwell.aladdinpop.com/ar/go/'.self::SLUG.'/#Intent;scheme=https;package=com.aladdinpop.bookwell;',$uri);self::assertStringContainsString(rawurlencode('https://bookwell.aladdinpop.com/ar/downloads/?clinic='.self::SLUG),$uri);self::assertStringNotContainsString('github.com',$uri);
 }
 public function test_association_uses_the_actual_release_signing_certificate_and_package():void {
  $data=Campaign_Link::asset_links()[0];self::assertSame(array('delegate_permission/common.handle_all_urls'),$data['relation']);self::assertSame('com.aladdinpop.bookwell',$data['target']['package_name']);self::assertSame(strtoupper(Release::CERTIFICATE),str_replace(':','',$data['target']['sha256_cert_fingerprints'][0]));
 }
 public function test_unvalidated_slug_or_language_is_rejected():void {
  $this->expectException(InvalidArgumentException::class);Campaign_Link::download_path('https://evil.invalid','en');
 }
}
