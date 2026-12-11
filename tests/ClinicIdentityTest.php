<?php
use Bookwell\Clinic\Identity;
use Firebase\JWT\JWT;
use PHPUnit\Framework\TestCase;

spl_autoload_register( static function ( $class ) {
	$prefix = 'Firebase\\JWT\\';
	if ( str_starts_with( $class, $prefix ) ) {
		require_once __DIR__ . '/../vendor-plugins/php-jwt/src/' . substr( $class, strlen( $prefix ) ) . '.php';
	}
} );
require_once __DIR__ . '/../plugin/bookwell-clinic/class-identity.php';

final class ClinicIdentityTest extends TestCase {
	private static string $private = ''; 
	private static string $public = ''; 
	private const NOW = 1797000000;

	public static function setUpBeforeClass(): void {
		$key = openssl_pkey_new( [ 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA ] );
		openssl_pkey_export( $key, self::$private );
		self::$public = openssl_pkey_get_details( $key )['key'];
	}

	private function claims(): array {
		return [ 'aud' => 'bookwell-test', 'iss' => 'https://securetoken.google.com/bookwell-test', 'sub' => 'google-user-123', 'iat' => self::NOW - 10, 'auth_time' => self::NOW - 20, 'exp' => self::NOW + 3600, 'email' => 'person@example.com', 'email_verified' => true, 'name' => 'Test person', 'firebase' => [ 'sign_in_provider' => 'google.com' ], 'role' => 'administrator' ];
	}

	public function test_verified_google_identity_does_not_import_role_claims(): void {
		$token = JWT::encode( $this->claims(), self::$private, 'RS256', 'trusted' );
		$identity = Identity::verify( $token, 'bookwell-test', [ 'trusted' => self::$public ], self::NOW );
		self::assertSame( [ 'uid', 'email', 'name' ], array_keys( $identity ) );
		self::assertSame( 'person@example.com', $identity['email'] );
	}

	public function test_invalid_claims_are_rejected_even_with_a_valid_signature(): void {
		$changes = [ [ 'aud', 'other-project' ], [ 'iss', 'https://attacker.invalid' ], [ 'sub', '' ], [ 'exp', self::NOW ], [ 'iat', self::NOW + 1 ], [ 'auth_time', self::NOW + 1 ], [ 'email_verified', false ], [ 'email', 'invalid' ], [ 'firebase', [ 'sign_in_provider' => 'anonymous' ] ] ];
		foreach ( $changes as [ $field, $value ] ) {
			$claims = $this->claims(); $claims[$field] = $value;
			$token = JWT::encode( $claims, self::$private, 'RS256', 'trusted' );
			try { Identity::verify( $token, 'bookwell-test', [ 'trusted' => self::$public ], self::NOW ); self::fail( 'Accepted invalid ' . $field ); }
			catch ( UnexpectedValueException $e ) { self::assertNotSame( '', $e->getMessage() ); }
		}
	}

	public function test_algorithm_confusion_and_unknown_keys_fail_closed(): void {
		foreach ( [ JWT::encode( $this->claims(), str_repeat( 'a', 64 ), 'HS256', 'trusted' ), JWT::encode( $this->claims(), self::$private, 'RS256', 'unknown' ) ] as $token ) {
			try { Identity::verify( $token, 'bookwell-test', [ 'trusted' => self::$public ], self::NOW ); self::fail( 'Accepted untrusted token' ); }
			catch ( UnexpectedValueException $e ) { self::assertNotSame( '', $e->getMessage() ); }
		}
	}

 public function test_verified_password_identity_requires_email_verification_and_never_imports_roles(): void {
  $claims = $this->claims(); $claims['firebase']['sign_in_provider'] = 'password';
  $token = JWT::encode($claims, self::$private, 'RS256', 'trusted');
  $identity = Identity::verify($token, 'bookwell-test', ['trusted'=>self::$public], self::NOW);
  self::assertSame(['uid','email','name'], array_keys($identity));
  $claims['email_verified'] = false;
  $this->expectException(UnexpectedValueException::class);
  Identity::verify(JWT::encode($claims,self::$private,'RS256','trusted'),'bookwell-test',['trusted'=>self::$public],self::NOW);
 }
}
