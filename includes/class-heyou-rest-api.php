<?php
/**
 * REST API: /status, /items and /item/<id>.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST endpoints consumed by Heyou.
 */
class Heyou_Rest_API {

	/**
	 * REST namespace.
	 */
	const NAMESPACE_V1 = 'heyou/v1';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_status' ),
				'permission_callback' => array( 'Heyou_Auth', 'authorize_request' ),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/items',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_items' ),
				'permission_callback' => array( 'Heyou_Auth', 'authorize_request' ),
				'args'                => array(
					'type'           => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
					'page'           => array(
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page'       => array(
						'type'              => 'integer',
						'default'           => 50,
						'minimum'           => 1,
						'maximum'           => 100,
						'sanitize_callback' => 'absint',
					),
					'modified_after' => array(
						'type'              => 'string',
						'description'       => 'ISO 8601 date. Only items modified after it are returned.',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/item/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_item' ),
				'permission_callback' => array( 'Heyou_Auth', 'authorize_request' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * GET /status.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_status() {
		$counts = array();
		foreach ( Heyou_Settings::get_post_types() as $type ) {
			$counts[ $type ] = (int) wp_count_posts( $type )->publish;
		}

		return rest_ensure_response(
			array(
				'plugin_version' => HEYOU_CONNECTOR_VERSION,
				'wp_version'     => get_bloginfo( 'version' ),
				'site_url'       => home_url(),
				'woocommerce'    => heyou_has_woocommerce(),
				'post_types'     => Heyou_Settings::get_post_types(),
				'published'      => $counts,
			)
		);
	}

	/**
	 * GET /items.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_items( $request ) {
		$enabled = Heyou_Settings::get_post_types();
		$type    = (string) $request->get_param( 'type' );

		if ( '' !== $type ) {
			if ( ! in_array( $type, $enabled, true ) ) {
				return new WP_Error( 'heyou_invalid_type', __( 'Content type not enabled.', 'heyou-connector' ), array( 'status' => 400 ) );
			}
			$enabled = array( $type );
		}

		if ( empty( $enabled ) ) {
			return self::paginate( array(), 0, 0, (int) $request->get_param( 'per_page' ) );
		}

		$args = array(
			'post_type'      => $enabled,
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => (int) $request->get_param( 'per_page' ),
			'paged'          => (int) $request->get_param( 'page' ),
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Needed to honour the per-item exclusion flag.
				array(
					'key'     => Heyou_Content_Mapper::META_EXCLUDE,
					'compare' => 'NOT EXISTS',
				),
			),
		);

		$modified_after = (string) $request->get_param( 'modified_after' );
		if ( '' !== $modified_after ) {
			$timestamp = strtotime( $modified_after );
			if ( false === $timestamp ) {
				return new WP_Error( 'heyou_invalid_date', __( 'Invalid modified_after date.', 'heyou-connector' ), array( 'status' => 400 ) );
			}
			$args['date_query'] = array(
				array(
					'column' => 'post_modified_gmt',
					'after'  => gmdate( 'Y-m-d H:i:s', $timestamp ),
				),
			);
		}

		$query = new WP_Query( $args );
		$items = array_map( array( 'Heyou_Content_Mapper', 'map' ), $query->posts );

		return self::paginate( $items, (int) $query->found_posts, (int) $query->max_num_pages, (int) $request->get_param( 'per_page' ) );
	}

	/**
	 * GET /item/<id>.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_item( $request ) {
		$post = get_post( (int) $request['id'] );

		if ( ! $post || 'publish' !== $post->post_status || ! Heyou_Content_Mapper::is_exposable( $post ) ) {
			return new WP_Error( 'heyou_not_found', __( 'Item not found.', 'heyou-connector' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( Heyou_Content_Mapper::map( $post ) );
	}

	/**
	 * Build a paginated response with the standard WP headers.
	 *
	 * @param array $items       Mapped items.
	 * @param int   $total       Total items.
	 * @param int   $total_pages Total pages.
	 * @param int   $per_page    Items per page.
	 * @return WP_REST_Response
	 */
	private static function paginate( array $items, $total, $total_pages, $per_page ) {
		$response = rest_ensure_response(
			array(
				'items'    => $items,
				'total'    => $total,
				'pages'    => $total_pages,
				'per_page' => $per_page,
			)
		);
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) $total_pages );
		return $response;
	}
}
