<?php
/**
 * Tests for API key and HMAC authentication.
 *
 * @package Heyou_Chat
 */

/**
 * Heyou_Auth tests.
 */
class AuthTest extends WP_UnitTestCase {

	const KEY    = 'test-api-key';
	const SECRET = 'test-secret';

	/**
	 * Configure credentials.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		update_option( Heyou_Settings::OPTION_API_KEY, self::KEY );
		update_option( Heyou_Settings::OPTION_SECRET, self::SECRET );
	}

	/**
	 * Build a request, signed by default.
	 *
	 * @param array $overrides Header overrides; a null value removes the header.
	 * @param int   $age       Seconds to subtract from the current time.
	 * @return WP_REST_Request
	 */
	private function request( array $overrides = array(), $age = 0 ) {
		$request   = new WP_REST_Request( 'GET', '/heyou/v1/status' );
		$timestamp = (string) ( time() - $age );

		$headers = array_merge(
			array(
				'x-heyou-key'       => self::KEY,
				'x-heyou-timestamp' => $timestamp,
				'x-heyou-signature' => Heyou_Auth::sign_request( $timestamp, 'GET', '/heyou/v1/status', '' ),
			),
			$overrides
		);

		foreach ( $headers as $name => $value ) {
			if ( null !== $value ) {
				$request->set_header( $name, $value );
			}
		}
		return $request;
	}

	/**
	 * Assert the result is a 401 error.
	 *
	 * @param mixed $result Permission callback result.
	 * @return void
	 */
	private function assert_unauthorized( $result ) {
		$this->assertWPError( $result );
		$this->assertSame( 'heyou_unauthorized', $result->get_error_code() );
		$this->assertSame( 401, $result->get_error_data()['status'] );
	}

	/**
	 * A correctly signed request passes.
	 *
	 * @return void
	 */
	public function test_valid_request_is_authorized() {
		$this->assertTrue( Heyou_Auth::authorize_request( $this->request() ) );
	}

	/**
	 * Uppercase hex signatures are accepted.
	 *
	 * @return void
	 */
	public function test_signature_is_case_insensitive() {
		$timestamp = (string) time();
		$signature = strtoupper( Heyou_Auth::sign_request( $timestamp, 'GET', '/heyou/v1/status', '' ) );

		$request = $this->request(
			array(
				'x-heyou-timestamp' => $timestamp,
				'x-heyou-signature' => $signature,
			)
		);
		$this->assertTrue( Heyou_Auth::authorize_request( $request ) );
	}

	/**
	 * Missing credentials on the site return 503, not 401.
	 *
	 * @return void
	 */
	public function test_unconfigured_site_returns_503() {
		delete_option( Heyou_Settings::OPTION_SECRET );

		$result = Heyou_Auth::authorize_request( $this->request() );

		$this->assertWPError( $result );
		$this->assertSame( 'heyou_not_configured', $result->get_error_code() );
		$this->assertSame( 503, $result->get_error_data()['status'] );
	}

	/**
	 * Each header is required.
	 *
	 * @return void
	 */
	public function test_missing_headers_are_rejected() {
		foreach ( array( 'x-heyou-key', 'x-heyou-timestamp', 'x-heyou-signature' ) as $header ) {
			$this->assert_unauthorized( Heyou_Auth::authorize_request( $this->request( array( $header => null ) ) ) );
		}
	}

	/**
	 * A wrong API key is rejected.
	 *
	 * @return void
	 */
	public function test_wrong_key_is_rejected() {
		$this->assert_unauthorized( Heyou_Auth::authorize_request( $this->request( array( 'x-heyou-key' => 'nope' ) ) ) );
	}

	/**
	 * Timestamps outside the skew window are rejected, in both directions.
	 *
	 * @return void
	 */
	public function test_timestamp_outside_window_is_rejected() {
		$this->assert_unauthorized( Heyou_Auth::authorize_request( $this->request( array(), Heyou_Auth::MAX_SKEW + 10 ) ) );
		$this->assert_unauthorized( Heyou_Auth::authorize_request( $this->request( array(), -( Heyou_Auth::MAX_SKEW + 10 ) ) ) );
	}

	/**
	 * Non numeric timestamps are rejected.
	 *
	 * @return void
	 */
	public function test_non_numeric_timestamp_is_rejected() {
		$this->assert_unauthorized( Heyou_Auth::authorize_request( $this->request( array( 'x-heyou-timestamp' => '12abc' ) ) ) );
	}

	/**
	 * A tampered body or method invalidates the signature.
	 *
	 * @return void
	 */
	public function test_tampered_request_is_rejected() {
		$request = $this->request();
		$request->set_body( '{"extra":true}' );
		$this->assert_unauthorized( Heyou_Auth::authorize_request( $request ) );

		$post = $this->request();
		$post->set_method( 'POST' );
		$this->assert_unauthorized( Heyou_Auth::authorize_request( $post ) );
	}

	/**
	 * A signature made with another secret is rejected.
	 *
	 * @return void
	 */
	public function test_signature_with_wrong_secret_is_rejected() {
		$timestamp = (string) time();
		$forged    = hash_hmac( 'sha256', $timestamp . "\nGET\n/heyou/v1/status\n", 'other-secret' );

		$request = $this->request(
			array(
				'x-heyou-timestamp' => $timestamp,
				'x-heyou-signature' => $forged,
			)
		);
		$this->assert_unauthorized( Heyou_Auth::authorize_request( $request ) );
	}

	/**
	 * Request and webhook signing formats are fixed and differ.
	 *
	 * @return void
	 */
	public function test_signing_formats() {
		$this->assertSame(
			hash_hmac( 'sha256', "100\nGET\n/heyou/v1/items\nbody", self::SECRET ),
			Heyou_Auth::sign_request( '100', 'get', '/heyou/v1/items', 'body' )
		);
		$this->assertSame(
			hash_hmac( 'sha256', '100.body', self::SECRET ),
			Heyou_Auth::sign_webhook( '100', 'body' )
		);
	}
}
