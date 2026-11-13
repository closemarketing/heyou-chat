<?php
/**
 * Settings > Heyou Chat admin page.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings page and option accessors.
 */
class Heyou_Settings {

	const OPTION_KEY       = 'heyou_settings';
	const OPTION_API_KEY   = 'heyou_api_key';
	const OPTION_SECRET    = 'heyou_secret';
	const PAGE_SLUG        = 'heyou-connector';
	const REGENERATE_NONCE = 'heyou_regenerate_credentials';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_heyou_regenerate', array( __CLASS__, 'handle_regenerate' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'widget_enabled' => 0,
			'channel'        => '',
			'webhook_url'    => '',
			'post_types'     => array( 'post', 'page' ),
		);
	}

	/**
	 * Create the credentials and settings if they do not exist yet.
	 *
	 * @return void
	 */
	public static function ensure_defaults() {
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::defaults() );
		}
		if ( '' === (string) get_option( self::OPTION_API_KEY, '' ) ) {
			update_option( self::OPTION_API_KEY, self::generate_token( 24 ), false );
		}
		if ( '' === (string) get_option( self::OPTION_SECRET, '' ) ) {
			update_option( self::OPTION_SECRET, self::generate_token( 32 ), false );
		}
	}

	/**
	 * Generate a random hexadecimal token.
	 *
	 * @param int $bytes Number of random bytes.
	 * @return string
	 */
	public static function generate_token( $bytes ) {
		return bin2hex( random_bytes( $bytes ) );
	}

	/**
	 * Get the saved settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Get the API key sent by Heyou in the X-Heyou-Key header.
	 *
	 * @return string
	 */
	public static function get_api_key() {
		return (string) get_option( self::OPTION_API_KEY, '' );
	}

	/**
	 * Get the shared secret used for HMAC signatures.
	 *
	 * @return string
	 */
	public static function get_secret() {
		return (string) get_option( self::OPTION_SECRET, '' );
	}

	/**
	 * Get the post types exposed to Heyou.
	 *
	 * @return string[]
	 */
	public static function get_post_types() {
		$settings = self::get();
		$types    = array_map( 'sanitize_key', (array) $settings['post_types'] );
		return array_values( array_intersect( $types, array_keys( self::selectable_post_types() ) ) );
	}

	/**
	 * Post types the admin can choose from.
	 *
	 * @return array<string,string> Slug => label.
	 */
	public static function selectable_post_types() {
		$objects = get_post_types( array( 'public' => true ), 'objects' );
		unset( $objects['attachment'] );

		$types = array();
		foreach ( $objects as $slug => $object ) {
			if ( 'product' === $slug && ! heyou_has_woocommerce() ) {
				continue;
			}
			$types[ $slug ] = $object->labels->name;
		}
		return $types;
	}

	/**
	 * Add the settings page under Settings.
	 *
	 * @return void
	 */
	public static function add_menu() {
		add_options_page(
			__( 'Heyou Chat', 'heyou-connector' ),
			__( 'Heyou Chat', 'heyou-connector' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register the setting with the Settings API.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'heyou_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize the settings array.
	 *
	 * @param mixed $input Raw submitted value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input     = is_array( $input ) ? $input : array();
		$available = array_keys( self::selectable_post_types() );

		$post_types = isset( $input['post_types'] ) ? array_map( 'sanitize_key', (array) $input['post_types'] ) : array();

		return array(
			'widget_enabled' => empty( $input['widget_enabled'] ) ? 0 : 1,
			'channel'        => isset( $input['channel'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $input['channel'] ) : '',
			'webhook_url'    => isset( $input['webhook_url'] ) ? esc_url_raw( trim( $input['webhook_url'] ), array( 'https' ) ) : '',
			'post_types'     => array_values( array_intersect( $post_types, $available ) ),
		);
	}

	/**
	 * Enqueue admin assets on the settings screen only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}
		wp_enqueue_style( 'heyou-admin', HEYOU_CONNECTOR_URL . 'assets/admin.css', array(), HEYOU_CONNECTOR_VERSION );
		wp_enqueue_script( 'heyou-admin', HEYOU_CONNECTOR_URL . 'assets/admin.js', array(), HEYOU_CONNECTOR_VERSION, true );
		wp_localize_script(
			'heyou-admin',
			'heyouAdmin',
			array(
				'copied' => __( 'Copied!', 'heyou-connector' ),
			)
		);
	}

	/**
	 * Handle the "regenerate credentials" admin-post request.
	 *
	 * @return void
	 */
	public static function handle_regenerate() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'heyou-connector' ), 403 );
		}
		check_admin_referer( self::REGENERATE_NONCE );

		update_option( self::OPTION_API_KEY, self::generate_token( 24 ), false );
		update_option( self::OPTION_SECRET, self::generate_token( 32 ), false );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'              => self::PAGE_SLUG,
					'heyou-regenerated' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		self::ensure_defaults();
		$settings = self::get();
		$selected = self::get_post_types();
		?>
		<div class="wrap heyou-settings">
			<h1><?php esc_html_e( 'Heyou Chat', 'heyou-connector' ); ?></h1>

			<?php if ( isset( $_GET['heyou-regenerated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag. ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Credentials regenerated. Update them in Heyou.', 'heyou-connector' ); ?></p></div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Credentials', 'heyou-connector' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'API key', 'heyou-connector' ); ?></th>
					<td>
						<input type="text" readonly class="regular-text code" id="heyou-api-key" value="<?php echo esc_attr( self::get_api_key() ); ?>" />
						<button type="button" class="button heyou-copy" data-target="heyou-api-key"><?php esc_html_e( 'Copy', 'heyou-connector' ); ?></button>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Secret', 'heyou-connector' ); ?></th>
					<td>
						<input type="text" readonly class="regular-text code" id="heyou-secret" value="<?php echo esc_attr( self::get_secret() ); ?>" />
						<button type="button" class="button heyou-copy" data-target="heyou-secret"><?php esc_html_e( 'Copy', 'heyou-connector' ); ?></button>
						<p class="description"><?php esc_html_e( 'Used to sign requests with HMAC-SHA256.', 'heyou-connector' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'REST base URL', 'heyou-connector' ); ?></th>
					<td><code><?php echo esc_html( rest_url( Heyou_Rest_API::NAMESPACE_V1 ) ); ?></code></td>
				</tr>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="heyou_regenerate" />
				<?php wp_nonce_field( self::REGENERATE_NONCE ); ?>
				<?php submit_button( __( 'Regenerate credentials', 'heyou-connector' ), 'secondary', 'submit', false ); ?>
			</form>

			<hr />

			<form method="post" action="options.php">
				<?php settings_fields( 'heyou_settings_group' ); ?>
				<h2><?php esc_html_e( 'Chat widget', 'heyou-connector' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable widget', 'heyou-connector' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[widget_enabled]" value="1" <?php checked( ! empty( $settings['widget_enabled'] ) ); ?> />
								<?php esc_html_e( 'Show the Heyou chat on the public site', 'heyou-connector' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="heyou-channel"><?php esc_html_e( 'Channel key', 'heyou-connector' ); ?></label></th>
						<td>
							<input type="text" class="regular-text code" id="heyou-channel" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[channel]" value="<?php echo esc_attr( $settings['channel'] ); ?>" placeholder="wk_..." />
							<p class="description"><?php esc_html_e( 'The data-channel value of the widget snippet provided by Heyou.', 'heyou-connector' ); ?></p>
						</td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Synchronization', 'heyou-connector' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="heyou-webhook-url"><?php esc_html_e( 'Webhook URL', 'heyou-connector' ); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="heyou-webhook-url" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[webhook_url]" value="<?php echo esc_attr( $settings['webhook_url'] ); ?>" placeholder="https://" />
							<p class="description"><?php esc_html_e( 'HTTPS endpoint that receives a signed notification whenever content changes.', 'heyou-connector' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Content types', 'heyou-connector' ); ?></th>
						<td>
							<?php foreach ( self::selectable_post_types() as $slug => $label ) : ?>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[post_types][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $selected, true ) ); ?> />
									<?php echo esc_html( $label ); ?>
								</label><br />
							<?php endforeach; ?>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
