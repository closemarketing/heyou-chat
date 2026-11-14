<?php
/**
 * Front-end chat widget embed.
 *
 * Outputs the Heyou widget script on the public site:
 * <script src="https://chat.heyou.es/widget.js" data-channel="..." async></script>
 *
 * @package Heyou_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget loader.
 */
class Heyou_Widget {

	/**
	 * Script handle.
	 */
	const HANDLE = 'heyou-chat-widget';

	/**
	 * Default widget script URL.
	 */
	const DEFAULT_SRC = 'https://chat.heyou.es/widget.js';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'add_attributes' ), 10, 2 );

		// Keep WP Rocket from serving a cached copy of the widget: the widget
		// derives its API base from the script origin, so the original must load.
		if ( self::has_wp_rocket() ) {
			add_filter( 'rocket_exclude_js', array( __CLASS__, 'rocket_exclusions' ) );
			add_filter( 'rocket_delay_js_exclusions', array( __CLASS__, 'rocket_exclusions' ) );
			add_filter( 'rocket_exclude_defer_js', array( __CLASS__, 'rocket_exclusions' ) );
		}
	}

	/**
	 * Whether WP Rocket is active.
	 *
	 * @return bool
	 */
	public static function has_wp_rocket() {
		return defined( 'WP_ROCKET_VERSION' ) || function_exists( 'rocket_clean_domain' );
	}

	/**
	 * Get the widget origin (scheme and host) from the filtered script URL.
	 *
	 * @return string Origin, or empty string when the URL has no host.
	 */
	public static function get_host() {
		$parts = wp_parse_url( self::get_src() );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		$origin = $parts['scheme'] . '://' . $parts['host'];
		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . $parts['port'];
		}
		return $origin;
	}

	/**
	 * Add the widget script to a WP Rocket exclusion list.
	 *
	 * @param array $excluded Excluded URL patterns.
	 * @return array
	 */
	public static function rocket_exclusions( $excluded ) {
		$excluded = is_array( $excluded ) ? $excluded : array();
		$parts    = wp_parse_url( self::get_src() );

		if ( ! empty( $parts['host'] ) && ! empty( $parts['path'] ) ) {
			$excluded[] = preg_quote( $parts['host'] . $parts['path'], '#' );
		}
		return $excluded;
	}

	/**
	 * Whether the widget should be printed.
	 *
	 * @return bool
	 */
	private static function is_active() {
		$settings = Heyou_Settings::get();
		return ! empty( $settings['widget_enabled'] ) && '' !== $settings['channel'];
	}

	/**
	 * Get the widget script URL.
	 *
	 * @return string
	 */
	public static function get_src() {
		/**
		 * Filters the Heyou widget script URL.
		 *
		 * @param string $src Script URL.
		 */
		return esc_url_raw( apply_filters( 'heyou_widget_src', self::DEFAULT_SRC ) );
	}

	/**
	 * Enqueue the widget script.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( is_admin() || ! self::is_active() ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			self::get_src(),
			array(),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External script, versioned by the remote host.
			array(
				'strategy'  => 'async',
				'in_footer' => true,
			)
		);
	}

	/**
	 * Add the data-channel and data-host attributes to the widget script tag.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public static function add_attributes( $tag, $handle ) {
		if ( self::HANDLE !== $handle ) {
			return $tag;
		}

		$channel    = Heyou_Settings::get()['channel'];
		$attributes = 'data-channel="' . esc_attr( $channel ) . '" ';

		$host = self::get_host();
		if ( '' !== $host ) {
			$attributes .= 'data-host="' . esc_url( $host ) . '" ';
		}

		return str_replace( '<script ', '<script ' . $attributes, $tag );
	}
}
