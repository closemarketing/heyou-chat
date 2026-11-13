<?php
/**
 * Delivery queue: Action Scheduler when available, WP-Cron otherwise.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Queue and delivery with retries.
 */
class Heyou_Queue {

	/**
	 * Hook fired by the scheduler to deliver a single event.
	 */
	const HOOK = 'heyou_deliver_event';

	/**
	 * Action Scheduler group.
	 */
	const GROUP = 'heyou';

	/**
	 * Maximum delivery attempts.
	 */
	const MAX_ATTEMPTS = 5;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'deliver' ), 10, 3 );
	}

	/**
	 * Queue an event for delivery.
	 *
	 * @param string $event   Event name: item.updated or item.deleted.
	 * @param int    $post_id Post ID.
	 * @param int    $attempt Attempt number, starting at 1.
	 * @param int    $delay   Delay in seconds.
	 * @return void
	 */
	public static function enqueue( $event, $post_id, $attempt = 1, $delay = 0 ) {
		$args = array( (string) $event, (int) $post_id, (int) $attempt );

		if ( function_exists( 'as_schedule_single_action' ) ) {
			// Avoid piling up duplicates for the same pending event.
			if ( 1 === $attempt && function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( self::HOOK, $args, self::GROUP ) ) {
				return;
			}
			as_schedule_single_action( time() + $delay, self::HOOK, $args, self::GROUP );
			return;
		}

		if ( ! wp_next_scheduled( self::HOOK, $args ) ) {
			wp_schedule_single_event( time() + $delay, self::HOOK, $args );
		}
	}

	/**
	 * Deliver an event to the configured webhook URL.
	 *
	 * @param string $event   Event name.
	 * @param int    $post_id Post ID.
	 * @param int    $attempt Attempt number.
	 * @return void
	 */
	public static function deliver( $event, $post_id, $attempt = 1 ) {
		$url = Heyou_Settings::get()['webhook_url'];
		if ( '' === $url || '' === Heyou_Settings::get_secret() ) {
			return;
		}

		$payload = self::build_payload( (string) $event, (int) $post_id );
		if ( null === $payload ) {
			return;
		}

		$body      = wp_json_encode( $payload );
		$timestamp = (string) time();

		$response = wp_remote_post(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type'      => 'application/json',
					'X-Heyou-Event'     => $event,
					'X-Heyou-Timestamp' => $timestamp,
					'X-Heyou-Signature' => Heyou_Auth::sign_webhook( $timestamp, $body ),
				),
				'body'        => $body,
			)
		);

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 300 ) {
			return;
		}

		if ( (int) $attempt < self::MAX_ATTEMPTS ) {
			// Exponential backoff: 1, 2, 4, 8 minutes.
			self::enqueue( $event, $post_id, (int) $attempt + 1, MINUTE_IN_SECONDS * ( 2 ** ( (int) $attempt - 1 ) ) );
		}
	}

	/**
	 * Build the webhook payload.
	 *
	 * @param string $event   Event name.
	 * @param int    $post_id Post ID.
	 * @return array|null Null when the item should not be sent.
	 */
	private static function build_payload( $event, $post_id ) {
		$base = array(
			'event'    => $event,
			'site_url' => home_url(),
			'id'       => $post_id,
		);

		if ( 'item.deleted' === $event ) {
			return $base;
		}

		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status || ! Heyou_Content_Mapper::is_exposable( $post ) ) {
			// The item stopped being public between queueing and delivery.
			return array_merge( $base, array( 'event' => 'item.deleted' ) );
		}

		return array_merge( $base, array( 'item' => Heyou_Content_Mapper::map( $post ) ) );
	}
}
