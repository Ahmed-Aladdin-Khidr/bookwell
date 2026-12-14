<?php
use Bookwell\Marketing\CrawlerRobots;
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../plugin/bookwell-marketing/class-crawler-robots.php';
final class CrawlerRobotsTest extends TestCase {
 public function test_indexing_hold_is_not_overridden(): void {
  $held = "User-agent: *\nDisallow: /\n";
  self::assertSame( $held, CrawlerRobots::extend( $held, false ) );
 }
 public function test_public_discovery_keeps_all_private_paths_excluded_and_is_idempotent(): void {
  $result = CrawlerRobots::extend( "User-agent: *\nDisallow: /wp-admin/\n", true );
  foreach ( array( 'OAI-SearchBot', 'ChatGPT-User' ) as $agent ) { self::assertStringContainsString( 'User-agent: ' . $agent, $result ); }
  foreach ( array( '/app/', '/ar/app/', '/wp-admin/', '/wp-json/', '/api/', '/v1/', '/wp-login.php' ) as $path ) { self::assertStringContainsString( 'Disallow: ' . $path, $result ); }
  self::assertSame( $result, CrawlerRobots::extend( $result, true ) );
 }
}
