<?php
use Bookwell\Downloads\Release;
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../plugin/bookwell-downloads/class-release.php';
final class DownloadReleaseTest extends TestCase {
 private function manifest(): array { $sha=str_repeat('a',40);return array('schema'=>1,'version'=>'0.1.0','commit'=>$sha,'android'=>array('url'=>'https://github.com/Ahmed-Aladdin-Khidr/bookwell-app/releases/download/app-0.1.0-'.substr($sha,0,12).'/bookwell-android.apk','sha256'=>str_repeat('b',64),'certificateSha256'=>Release::CERTIFICATE,'bytes'=>45000000,'versionCode'=>1001,'minSdk'=>24)); }
 public function test_only_the_expected_repository_asset_and_signing_identity_are_accepted(): void { self::assertTrue(Release::valid($this->manifest()));foreach(array('https://evil.test/bookwell.apk','javascript:alert(1)','https://github.com/other/app/releases/download/app-0.1.0-aaaaaaaaaaaa/bookwell-android.apk')as$url){$m=$this->manifest();$m['android']['url']=$url;self::assertFalse(Release::valid($m));}$m=$this->manifest();$m['android']['certificateSha256']=str_repeat('0',64);self::assertFalse(Release::valid($m)); }
 public function test_metadata_version_and_asset_commit_must_match(): void {$m=$this->manifest();$m['version']='0.2.0';self::assertFalse(Release::valid($m));$m=$this->manifest();$m['commit']=str_repeat('c',40);self::assertFalse(Release::valid($m));foreach(array('sha256'=>'invalid','versionCode'=>0,'minSdk'=>1,'bytes'=>0)as$key=>$value){$m=$this->manifest();$m['android'][$key]=$value;self::assertFalse(Release::valid($m));} }
}
