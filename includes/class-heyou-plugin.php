<?php
/**
 * Plugin bootstrap: loads modules and registers hooks.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class Heyou_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Heyou_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return Heyou_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_modules();

		add_action( 'init', array( $this, 'load_textdomain' ) );

		Heyou_Settings::init();
		Heyou_Rest_API::init();
		Heyou_Metabox::init();
		Heyou_Webhooks::init();
		Heyou_Widget::init();
		Heyou_Queue::init();
	}

	/**
	 * Include every module file.
	 *
	 * @return void
	 */
	private function load_modules() {
		$files = array(
			'class-heyou-settings.php',
			'class-heyou-auth.php',
			'class-heyou-content-mapper.php',
			'class-heyou-woo-mapper.php',
			'class-heyou-rest-api.php',
			'class-heyou-queue.php',
			'class-heyou-webhooks.php',
			'class-heyou-metabox.php',
			'class-heyou-widget.php',
		);

		foreach ( $files as $file ) {
			require_once HEYOU_CONNECTOR_PATH . 'includes/' . $file;
		}
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'heyou-connector', false, dirname( plugin_basename( HEYOU_CONNECTOR_FILE ) ) . '/languages' );
	}

	/**
	 * Activation callback: create credentials and default settings.
	 *
	 * @return void
	 */
	public static function activate() {
		require_once HEYOU_CONNECTOR_PATH . 'includes/class-heyou-settings.php';
		Heyou_Settings::ensure_defaults();
	}
}
