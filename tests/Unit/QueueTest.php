<?php
/**
 * Tests for the webhook delivery queue.
 *
 * @package Heyou_Chat
 */

/**
 * Heyou_Queue and Heyou_Webhooks tests.
 */
class QueueTest extends WP_UnitTestCase {

	/**
	 * Captured outbound requests.
	 *
	 * @var array
	 */
	private $requests = array();

	/**
	 * Configure the webhook and stub HTTP.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		if ( function_exists( 'as_schedule_single_action' ) ) {
			$this->markTestSkipped( 'Action Scheduler is active; these tests cover the WP-Cron fallback.' );
		}

		update_option( Heyou_Settings::OPTION_SECRET, 'test-secret' );
		update_option(
			Heyou_Settings::OPTION_KEY,
			array(
				'webhook_url' => 'https://hooks.example.com/heyou',
				'post_types'  => array( 'post', 'page' ),
			)
		);

		$this->requests = array();
		$this->stub_http( 200 );
	}

	/**
	 * Replace outbound HTTP with a canned response.
	 *
	 * @param int $code Status code to return, or 0 for a WP_Error.
	 * @return void
	 */
	private function stub_http( $code ) {
		remove_all_filters( 'pre_http_request' );
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) use ( $code ) {
				$this->requests[] = array(
					'url'  => $url,
					'args' => $args,
				);
				if ( 0 === $code ) {
					return new WP_Error( 'http_request_failed', 'boom' );
				}
				return array(
					'headers'  => array(),
					'body'     => '',
					'response' => array(
						'code'    => $code,
						'message' => '',
					),
				);
			},
			10,
			3
		);
	}

	/**
	 * Enqueueing twice does not duplicate a pending event.
	 *
	 * @return void
	 */
	public function test_enqueue_deduplicates() {
		Heyou_Queue::enqueue( 'item.updated', 42 );
		$first = wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.updated', 42, 1 ) );
		Heyou_Queue::enqueue( 'item.updated', 42 );

		$this->assertNotFalse( $first );
		$this->assertSame( $first, wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.updated', 42, 1 ) ) );
	}

	/**
	 * A delivered update is signed and carries the mapped item.
	 *
	 * @return void
	 */
	public function test_deliver_sends_signed_item() {
		$id = self::factory()->post->create( array( 'post_title' => 'Hello' ) );

		Heyou_Queue::deliver( 'item.updated', $id, 1 );

		$this->assertCount( 1, $this->requests );
		$sent = $this->requests[0];
		$body = $sent['args']['body'];
		$data = json_decode( $body, true );

		$this->assertSame( 'https://hooks.example.com/heyou', $sent['url'] );
		$this->assertSame( 'item.updated', $data['event'] );
		$this->assertSame( $id, $data['id'] );
		$this->assertSame( 'Hello', $data['item']['title'] );
		$this->assertSame( 'item.updated', $sent['args']['headers']['X-Heyou-Event'] );
		$this->assertSame(
			Heyou_Auth::sign_webhook( $sent['args']['headers']['X-Heyou-Timestamp'], $body ),
			$sent['args']['headers']['X-Heyou-Signature']
		);
		$this->assertSame( 0, $sent['args']['redirection'] );
	}

	/**
	 * An item that stopped being public is sent as a deletion.
	 *
	 * @return void
	 */
	public function test_deliver_downgrades_hidden_item_to_deletion() {
		$id = self::factory()->post->create();
		update_post_meta( $id, Heyou_Content_Mapper::META_EXCLUDE, 1 );

		Heyou_Queue::deliver( 'item.updated', $id, 1 );

		$data = json_decode( $this->requests[0]['args']['body'], true );
		$this->assertSame( 'item.deleted', $data['event'] );
		$this->assertArrayNotHasKey( 'item', $data );
	}

	/**
	 * Nothing is sent without a webhook URL.
	 *
	 * @return void
	 */
	public function test_deliver_without_url_does_nothing() {
		update_option( Heyou_Settings::OPTION_KEY, array( 'webhook_url' => '' ) );

		Heyou_Queue::deliver( 'item.deleted', 5, 1 );

		$this->assertCount( 0, $this->requests );
	}

	/**
	 * Failures are retried with exponential backoff.
	 *
	 * @return void
	 */
	public function test_failed_delivery_is_retried_with_backoff() {
		$this->stub_http( 500 );

		Heyou_Queue::deliver( 'item.deleted', 7, 3 );

		$next = wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.deleted', 7, 4 ) );
		$this->assertNotFalse( $next );
		// Attempt 3 waits 4 minutes.
		$this->assertEqualsWithDelta( time() + 4 * MINUTE_IN_SECONDS, $next, 5 );
	}

	/**
	 * Transport errors also retry.
	 *
	 * @return void
	 */
	public function test_wp_error_is_retried() {
		$this->stub_http( 0 );

		Heyou_Queue::deliver( 'item.deleted', 8, 1 );

		$this->assertNotFalse( wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.deleted', 8, 2 ) ) );
	}

	/**
	 * Retries stop after the maximum attempts.
	 *
	 * @return void
	 */
	public function test_retries_stop_at_max_attempts() {
		$this->stub_http( 500 );

		Heyou_Queue::deliver( 'item.deleted', 9, Heyou_Queue::MAX_ATTEMPTS );

		$this->assertFalse( wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.deleted', 9, Heyou_Queue::MAX_ATTEMPTS + 1 ) ) );
	}

	/**
	 * A successful delivery schedules no retry.
	 *
	 * @return void
	 */
	public function test_success_schedules_no_retry() {
		Heyou_Queue::deliver( 'item.deleted', 10, 1 );

		$this->assertFalse( wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.deleted', 10, 2 ) ) );
	}

	/**
	 * Saving a public post queues an update.
	 *
	 * @return void
	 */
	public function test_save_queues_update() {
		Heyou_Webhooks::init();
		$id = self::factory()->post->create();

		$this->assertNotFalse( wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.updated', $id, 1 ) ) );
	}

	/**
	 * Saving an excluded post queues a deletion instead.
	 *
	 * @return void
	 */
	public function test_save_of_excluded_post_queues_deletion() {
		Heyou_Webhooks::init();
		$id = self::factory()->post->create();
		update_post_meta( $id, Heyou_Content_Mapper::META_EXCLUDE, 1 );
		wp_update_post( array( 'ID' => $id, 'post_title' => 'Changed' ) );

		$this->assertNotFalse( wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.deleted', $id, 1 ) ) );
	}

	/**
	 * Unpublishing a post queues a deletion.
	 *
	 * @return void
	 */
	public function test_unpublish_queues_deletion() {
		Heyou_Webhooks::init();
		$id = self::factory()->post->create();
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );

		$this->assertNotFalse( wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.deleted', $id, 1 ) ) );
	}

	/**
	 * Nothing is queued when no webhook URL is configured.
	 *
	 * @return void
	 */
	public function test_nothing_queued_without_webhook_url() {
		update_option( Heyou_Settings::OPTION_KEY, array( 'webhook_url' => '' ) );
		Heyou_Webhooks::init();
		$id = self::factory()->post->create();

		$this->assertFalse( wp_next_scheduled( Heyou_Queue::HOOK, array( 'item.updated', $id, 1 ) ) );
	}
}
