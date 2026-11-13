<?php
/**
 * "Exclude from Heyou" meta box.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Per-item exclusion control.
 */
class Heyou_Metabox {

	const NONCE_ACTION = 'heyou_save_exclusion';
	const NONCE_NAME   = 'heyou_exclusion_nonce';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		// Priority 10 runs before the webhook listener (20), so the new value is used.
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
	}

	/**
	 * Add the box to every enabled post type.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		foreach ( Heyou_Settings::get_post_types() as $post_type ) {
			add_meta_box(
				'heyou-exclude',
				__( 'Heyou', 'heyou-connector' ),
				array( __CLASS__, 'render' ),
				$post_type,
				'side',
				'low'
			);
		}
	}

	/**
	 * Render the box.
	 *
	 * @param WP_Post $post Post object.
	 * @return void
	 */
	public static function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<label>
			<input type="checkbox" name="heyou_exclude" value="1" <?php checked( (bool) get_post_meta( $post->ID, Heyou_Content_Mapper::META_EXCLUDE, true ) ); ?> />
			<?php esc_html_e( 'Exclude from Heyou', 'heyou-connector' ); ?>
		</label>
		<?php
	}

	/**
	 * Save the exclusion flag.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function save( $post_id, $post = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Required by the save_post signature.
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! empty( $_POST['heyou_exclude'] ) ) {
			update_post_meta( $post_id, Heyou_Content_Mapper::META_EXCLUDE, 1 );
		} else {
			delete_post_meta( $post_id, Heyou_Content_Mapper::META_EXCLUDE );
		}
	}
}
