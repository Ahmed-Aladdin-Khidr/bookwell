<?php
use Bookwell\AppRedirect\Policy;
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../hosted/bookwell-app-redirect/class-policy.php';
final class AppRedirectPolicyTest extends TestCase {
 public function test_canonical_language_and_private_paths_use_only_the_independent_app(): void {
  foreach ( array( 'https://booking.aladdinpop.com/', 'https://bookwell.aladdinpop.com/' ) as $home ) {
   foreach ( array( '/app/' => '/app/', '/app' => '/app/', '/app/ar/' => '/ar/app/', '/ar/app/notifications/' => '/ar/app/notifications/', '/app/clinics/clinic-123/' => '/app/clinics/clinic-123/' ) as $from => $to ) {
    self::assertSame( 'https://app.bookwell.aladdinpop.com' . $to, Policy::target( $home, $from ) );
   }
  }
 }
 public function test_query_values_are_never_forwarded(): void {
  self::assertSame( 'https://app.bookwell.aladdinpop.com/app/', Policy::target( 'https://bookwell.aladdinpop.com/', '/app/?email=person%40example.invalid&token=synthetic&next=https://evil.invalid' ) );
 }
 public function test_foreign_hosts_and_non_app_routes_are_untouched(): void {
  foreach ( array( 'https://api.bookwell.aladdinpop.com/', 'https://app.bookwell.aladdinpop.com/', 'https://bookwell.aladdinpop.com.evil.invalid/', 'https://user@bookwell.aladdinpop.com/', 'https://bookwell.aladdinpop.com/subdir/' ) as $home ) { self::assertNull( Policy::target( $home, '/app/' ) ); }
  foreach ( array( '/', '/contact/', '/wp-admin/', '/wp-json/', '/application/', '/app/../wp-admin/', '/app//evil.invalid/', '/app/%2e%2e/' ) as $path ) { self::assertNull( Policy::target( 'https://bookwell.aladdinpop.com/', $path ) ); }
 }
 public function test_local_fixture_requires_an_explicit_marker_and_exact_port(): void {
  self::assertNull( Policy::target( 'http://127.0.0.1:9430/', '/app/' ) );
  self::assertSame( 'https://app.bookwell.aladdinpop.com/app/', Policy::target( 'http://127.0.0.1:9430/', '/app/', true ) );
  self::assertNull( Policy::target( 'http://127.0.0.1:9431/', '/app/', true ) );
 }
}
