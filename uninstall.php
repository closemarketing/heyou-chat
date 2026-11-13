<?php
/**
 * Removes all plugin data on uninstall.
 *
 * @package Heyou_Connector
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// Options.
$heyou_options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
	$wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'heyou_' ) . '%' )
);
foreach ( $heyou_options as $heyou_option ) {
	delete_option( $heyou_option );
}

// Post meta.
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
	$wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_heyou_' ) . '%' )
);

// Pending scheduled deliveries.
wp_clear_scheduled_hook( 'heyou_deliver_event' );
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'heyou_deliver_event', array(), 'heyou' );
}
