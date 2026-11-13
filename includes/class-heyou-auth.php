<?php
/**
 * API key and HMAC signature authentication.
 *
 * Inbound requests (Heyou -> WordPress) must send:
 *  - X-Heyou-Key:       the API key shown in Settings > Heyou.
 *  - X-Heyou-Timestamp: Unix timestamp, valid for +/- 5 minutes.
 *  - X-Heyou-Signature: hex HMAC-SHA256 of "{timestamp}\n{METHOD}\n{route}\n{body}"
 *                       using the shared secret.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Authentication helpers.
 */
class Heyou_Auth {

	/**
	 * Maximum allowed clock skew in seconds.
	 */
	const MAX_SKEW = 300;

	/**
	 * REST permission callback.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return true|WP_Error
	 */
	public static function authorize_request( $request ) {
		$api_key = Heyou_Settings::get_api_key();
		$secret  = Heyou_Settings::get_secret();

		if ( '' === $api_key || '' === $secret ) {
			return new WP_Error( 'heyou_not_configured', __( 'Heyou Connector is not configured.', 'heyou-connector' ), array( 'status' => 503 ) );
		}

		$key       = (string) $request->get_header( 'x-heyou-key' );
		$timestamp = (string) $request->get_header( 'x-heyou-timestamp' );
		$signature = (string) $request->get_header( 'x-heyou-signature' );

		if ( '' === $key || '' === $timestamp || '' === $signature ) {
			return self::unauthorized();
		}

		if ( ! hash_equals( $api_key, $key ) ) {
			return self::unauthorized();
		}

		if ( ! ctype_digit( $timestamp ) || abs( time() - (int) $timestamp ) > self::MAX_SKEW ) {
			return self::unauthorized();
		}

		$expected = self::sign_request( $timestamp, $request->get_method(), $request->get_route(), (string) $request->get_body() );

		if ( ! hash_equals( $expected, strtolower( $signature ) ) ) {
			return self::unauthorized();
		}

		return true;
	}

	/**
	 * Compute the signature of an inbound request.
	 *
	 * @param string $timestamp Unix timestamp.
	 * @param string $method    HTTP method.
	 * @param string $route     REST route, e.g. /heyou/v1/items.
	 * @param string $body      Raw request body.
	 * @return string
	 */
	public static function sign_request( $timestamp, $method, $route, $body ) {
		$message = $timestamp . "\n" . strtoupper( $method ) . "\n" . $route . "\n" . $body;
		return hash_hmac( 'sha256', $message, Heyou_Settings::get_secret() );
	}

	/**
	 * Compute the signature of an outbound webhook body.
	 *
	 * @param string $timestamp Unix timestamp.
	 * @param string $body      JSON body.
	 * @return string
	 */
	public static function sign_webhook( $timestamp, $body ) {
		return hash_hmac( 'sha256', $timestamp . '.' . $body, Heyou_Settings::get_secret() );
	}

	/**
	 * Generic authentication failure, never revealing which check failed.
	 *
	 * @return WP_Error
	 */
	private static function unauthorized() {
		return new WP_Error( 'heyou_unauthorized', __( 'Invalid or missing credentials.', 'heyou-connector' ), array( 'status' => 401 ) );
	}
}
