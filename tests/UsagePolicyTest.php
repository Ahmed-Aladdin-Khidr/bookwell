<?php
use Bookwell\Usage\Policy;
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../plugin/bookwell-usage/class-policy.php';
final class UsagePolicyTest extends TestCase {
 public function test_privacy_signals_prevent_collection(): void {
  foreach([['1',''],['','1'],[' 1 ','0'],['1','1']] as [$dnt,$gpc])self::assertFalse(Policy::tracking_allowed($dnt,$gpc));
  self::assertTrue(Policy::tracking_allowed('',''));self::assertTrue(Policy::tracking_allowed('0','0'));
 }
 private function event(): array { return ['id'=>'12345678-1234-4234-8234-123456789abc','session'=>'12345678-1234-4234-8234-123456789abd','event'=>'action_success','screen'=>'booking','outcome'=>'success','duration'=>150,'platform'=>'web','device'=>'mobile','language'=>'ar','mode'=>'browser']; }
 public function test_structured_anonymous_event_is_accepted(): void { self::assertSame($this->event(),Policy::event($this->event())); }
 public function test_sensitive_and_arbitrary_fields_are_rejected(): void {
  foreach(['email','password','patient_name','appointment_id','token','url','error_message'] as $key){$data=$this->event();$data[$key]='private';try{Policy::event($data);self::fail('Accepted sensitive field');}catch(InvalidArgumentException $e){self::assertSame('Invalid usage fields.',$e->getMessage());}}
 }
 public function test_arbitrary_text_cannot_hide_in_allowlisted_fields(): void {
  foreach(['event','screen','outcome','platform','device','language','mode','id','session'] as $key){$data=$this->event();$data[$key]='person@example.com';try{Policy::event($data);self::fail('Accepted arbitrary text');}catch(InvalidArgumentException $e){self::assertStringNotContainsString('person@example.com',$e->getMessage());}}
 }
 public function test_duration_is_bounded_and_integer(): void {
  foreach([-1,300001,1.5,'100']as$value){$data=$this->event();$data['duration']=$value;try{Policy::event($data);self::fail('Accepted invalid duration');}catch(InvalidArgumentException $e){self::assertSame('Invalid usage duration.',$e->getMessage());}}
 }
}
