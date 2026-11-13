<?php
/**
 * Listens to content changes and queues webhook deliveries.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Change listeners.
 */
class Heyou_Webhooks {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'on_transition' ), 10, 3 );
		add_action( 'save_post', array( __CLASS__, 'on_save' ), 20, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'on_delete' ), 10, 2 );
	}

	/**
	 * Whether sync is configured and the post type is enabled.
	 *
	 * @param WP_Post $post Post object.
	 * @return bool
	 */
	private static function is_tracked( $post ) {
		if ( '' === Heyou_Settings::get()['webhook_url'] ) {
			return false;
		}
		if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return false;
		}
		return in_array( $post->post_type, Heyou_Settings::get_post_types(), true );
	}

	/**
	 * A post left the "publish" status: tell Heyou to remove it.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Old status.
	 * @param WP_Post $post       Post object.
	 * @return void
	 */
	public static function on_transition( $new_status, $old_status, $post ) {
		if ( 'publish' === $old_status && 'publish' !== $new_status && self::is_tracked( $post ) ) {
			Heyou_Queue::enqueue( 'item.deleted', $post->ID );
		}
	}

	/**
	 * A post was saved: queue an update when it is public and not excluded.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function on_save( $post_id, $post ) {
		if ( ! self::is_tracked( $post ) || 'publish' !== $post->post_status ) {
			return;
		}

		if ( Heyou_Content_Mapper::is_exposable( $post ) ) {
			Heyou_Queue::enqueue( 'item.updated', $post_id );
		} else {
			// Excluded or password protected: make sure Heyou does not keep it.
			Heyou_Queue::enqueue( 'item.deleted', $post_id );
		}
	}

	/**
	 * A post is being permanently deleted.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function on_delete( $post_id, $post ) {
		if ( $post instanceof WP_Post && self::is_tracked( $post ) ) {
			Heyou_Queue::enqueue( 'item.deleted', $post_id );
		}
	}
}
