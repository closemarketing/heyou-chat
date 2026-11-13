<?php
/**
 * Tests for the REST endpoints.
 *
 * @package Heyou_Chat
 */

/**
 * Heyou_Rest_API tests.
 */
class RestApiTest extends WP_UnitTestCase {

	const KEY    = 'test-api-key';
	const SECRET = 'test-secret';

	/**
	 * Register the routes on a fresh server.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		update_option( Heyou_Settings::OPTION_API_KEY, self::KEY );
		update_option( Heyou_Settings::OPTION_SECRET, self::SECRET );
		update_option( Heyou_Settings::OPTION_KEY, array( 'post_types' => array( 'post', 'page' ) ) );

		global $wp_rest_server;
		$wp_rest_server = new Spy_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
	}

	/**
	 * Drop the server.
	 *
	 * @return void
	 */
	public function tear_down() {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tear_down();
	}

	/**
	 * Dispatch a signed (or unsigned) GET request.
	 *
	 * @param string $route  Route, e.g. /heyou/v1/items.
	 * @param array  $params Query parameters.
	 * @param bool   $signed Whether to sign the request.
	 * @return WP_REST_Response
	 */
	private function get( $route, array $params = array(), $signed = true ) {
		$request = new WP_REST_Request( 'GET', $route );
		$request->set_query_params( $params );

		if ( $signed ) {
			$timestamp = (string) time();
			$request->set_header( 'x-heyou-key', self::KEY );
			$request->set_header( 'x-heyou-timestamp', $timestamp );
			$request->set_header( 'x-heyou-signature', Heyou_Auth::sign_request( $timestamp, 'GET', $route, '' ) );
		}
		return rest_do_request( $request );
	}

	/**
	 * The routes are registered.
	 *
	 * @return void
	 */
	public function test_routes_are_registered() {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/heyou/v1/status', $routes );
		$this->assertArrayHasKey( '/heyou/v1/items', $routes );
		$this->assertArrayHasKey( '/heyou/v1/item/(?P<id>\d+)', $routes );
	}

	/**
	 * Unsigned requests are rejected on every route.
	 *
	 * @return void
	 */
	public function test_unsigned_requests_are_rejected() {
		$id = self::factory()->post->create();

		foreach ( array( '/heyou/v1/status', '/heyou/v1/items', '/heyou/v1/item/' . $id ) as $route ) {
			$this->assertSame( 401, $this->get( $route, array(), false )->get_status(), $route );
		}
	}

	/**
	 * The status endpoint reports enabled types and counts.
	 *
	 * @return void
	 */
	public function test_status() {
		self::factory()->post->create_many( 2 );

		$response = $this->get( '/heyou/v1/status' );
		$data     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( HEYOU_CHAT_VERSION, $data['plugin_version'] );
		$this->assertSame( array( 'post', 'page' ), $data['post_types'] );
		$this->assertSame( 2, $data['published']['post'] );
	}

	/**
	 * Items list only public, non excluded posts and sets pagination headers.
	 *
	 * @return void
	 */
	public function test_items_listing_filters_hidden_posts() {
		$visible = self::factory()->post->create( array( 'post_title' => 'Visible' ) );
		self::factory()->post->create( array( 'post_password' => 'pw' ) );
		self::factory()->post->create( array( 'post_status' => 'draft' ) );
		$excluded = self::factory()->post->create();
		update_post_meta( $excluded, Heyou_Content_Mapper::META_EXCLUDE, 1 );

		$response = $this->get( '/heyou/v1/items' );
		$data     = $response->get_data();
		$headers  = $response->get_headers();

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( $visible ), wp_list_pluck( $data['items'], 'id' ) );
		$this->assertSame( 1, $data['total'] );
		$this->assertSame( '1', $headers['X-WP-Total'] );
		$this->assertSame( '1', $headers['X-WP-TotalPages'] );
	}

	/**
	 * Pagination splits the results.
	 *
	 * @return void
	 */
	public function test_items_pagination() {
		self::factory()->post->create_many( 3 );

		$data = $this->get( '/heyou/v1/items', array( 'per_page' => 2 ) )->get_data();
		$this->assertCount( 2, $data['items'] );
		$this->assertSame( 3, $data['total'] );
		$this->assertSame( 2, $data['pages'] );

		$page2 = $this->get( '/heyou/v1/items', array( 'per_page' => 2, 'page' => 2 ) )->get_data();
		$this->assertCount( 1, $page2['items'] );
	}

	/**
	 * Filtering by an enabled type works; a disabled type is a 400.
	 *
	 * @return void
	 */
	public function test_items_type_filter() {
		self::factory()->post->create();
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$data = $this->get( '/heyou/v1/items', array( 'type' => 'page' ) )->get_data();
		$this->assertSame( array( $page ), wp_list_pluck( $data['items'], 'id' ) );

		$bad = $this->get( '/heyou/v1/items', array( 'type' => 'product' ) );
		$this->assertSame( 400, $bad->get_status() );
		$this->assertSame( 'heyou_invalid_type', $bad->as_error()->get_error_code() );
	}

	/**
	 * No enabled post types returns an empty page.
	 *
	 * @return void
	 */
	public function test_items_with_no_enabled_types_is_empty() {
		update_option( Heyou_Settings::OPTION_KEY, array( 'post_types' => array() ) );
		self::factory()->post->create();

		$data = $this->get( '/heyou/v1/items' )->get_data();

		$this->assertSame( array(), $data['items'] );
		$this->assertSame( 0, $data['total'] );
	}

	/**
	 * The modified_after filter works and rejects bad dates.
	 *
	 * @return void
	 */
	public function test_items_modified_after() {
		$old = self::factory()->post->create(
			array(
				'post_date'         => '2020-01-01 00:00:00',
				'post_date_gmt'     => '2020-01-01 00:00:00',
				'post_modified'     => '2020-01-01 00:00:00',
				'post_modified_gmt' => '2020-01-01 00:00:00',
			)
		);
		global $wpdb;
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => '2020-01-01 00:00:00',
				'post_modified_gmt' => '2020-01-01 00:00:00',
			),
			array( 'ID' => $old )
		);
		clean_post_cache( $old );
		$recent = self::factory()->post->create();

		$data = $this->get( '/heyou/v1/items', array( 'modified_after' => '2021-01-01T00:00:00Z' ) )->get_data();
		$this->assertSame( array( $recent ), wp_list_pluck( $data['items'], 'id' ) );

		$bad = $this->get( '/heyou/v1/items', array( 'modified_after' => 'not a date' ) );
		$this->assertSame( 400, $bad->get_status() );
		$this->assertSame( 'heyou_invalid_date', $bad->as_error()->get_error_code() );
	}

	/**
	 * A single public item is returned; hidden ones are 404.
	 *
	 * @return void
	 */
	public function test_single_item() {
		$id = self::factory()->post->create( array( 'post_title' => 'One' ) );

		$ok = $this->get( '/heyou/v1/item/' . $id );
		$this->assertSame( 200, $ok->get_status() );
		$this->assertSame( 'One', $ok->get_data()['title'] );

		$draft = self::factory()->post->create( array( 'post_status' => 'draft' ) );
		$pw    = self::factory()->post->create( array( 'post_password' => 'pw' ) );
		$ex    = self::factory()->post->create();
		update_post_meta( $ex, Heyou_Content_Mapper::META_EXCLUDE, 1 );

		foreach ( array( $draft, $pw, $ex, 999999 ) as $hidden ) {
			$this->assertSame( 404, $this->get( '/heyou/v1/item/' . $hidden )->get_status(), (string) $hidden );
		}
	}
}
