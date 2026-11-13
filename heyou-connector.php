<?php
/**
 * Plugin Name:       Heyou Chat
 * Plugin URI:        https://github.com/closemarketing/heyou-connector
 * Description:       Adds the Heyou chat widget to your site and connects your content (posts, pages and WooCommerce products) with Heyou through a signed REST API and webhooks.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Closemarketing
 * Author URI:        https://close.marketing
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       heyou-connector
 * Domain Path:       /languages
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

define( 'HEYOU_CONNECTOR_VERSION', '0.1.0' );
define( 'HEYOU_CONNECTOR_FILE', __FILE__ );
define( 'HEYOU_CONNECTOR_PATH', plugin_dir_path( __FILE__ ) );
define( 'HEYOU_CONNECTOR_URL', plugin_dir_url( __FILE__ ) );

/**
 * Whether WooCommerce is active.
 *
 * Evaluated lazily so it is safe to call at any point after plugins are loaded.
 *
 * @return bool
 */
function heyou_has_woocommerce() {
	return class_exists( 'WooCommerce' );
}

require_once HEYOU_CONNECTOR_PATH . 'includes/class-heyou-plugin.php';

register_activation_hook( __FILE__, array( 'Heyou_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'Heyou_Plugin', 'instance' ) );
