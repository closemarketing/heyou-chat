<?php
/**
 * Tests for the front-end widget embed.
 *
 * @package Heyou_Chat
 */

/**
 * Widget tag and WP Rocket exclusion tests.
 */
class WidgetTest extends WP_UnitTestCase {

	/**
	 * Enable the widget with a test channel.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		update_option(
			Heyou_Settings::OPTION_KEY,
			array(
				'widget_enabled' => 1,
				'channel'        => 'wk_TEST123',
			)
		);
	}

	/**
	 * Print the widget script tag.
	 *
	 * @return string
	 */
	private function render_tag() {
		// A script prints only once per request; reset it between renders.
		wp_deregister_script( Heyou_Widget::HANDLE );
		wp_scripts()->done = array_diff( wp_scripts()->done, array( Heyou_Widget::HANDLE ) );

		Heyou_Widget::enqueue();
		ob_start();
		wp_print_scripts( Heyou_Widget::HANDLE );
		return (string) ob_get_clean();
	}

	/**
	 * The tag carries data-channel and data-host.
	 *
	 * @return void
	 */
	public function test_tag_contains_channel_and_host() {
		$tag = $this->render_tag();

		$this->assertStringContainsString( 'data-channel="wk_TEST123"', $tag );
		$this->assertStringContainsString( 'data-host="https://chat.heyou.es"', $tag );
		$this->assertStringContainsString( 'src="https://chat.heyou.es/widget.js"', $tag );
	}

	/**
	 * data-host follows the filtered source, including the port.
	 *
	 * @return void
	 */
	public function test_host_honours_src_filter() {
		$filter = static function () {
			return 'https://eu.heyou.es:8443/w/widget.js';
		};
		add_filter( 'heyou_widget_src', $filter );

		$this->assertSame( 'https://eu.heyou.es:8443', Heyou_Widget::get_host() );
		$this->assertStringContainsString( 'data-host="https://eu.heyou.es:8443"', $this->render_tag() );

		remove_filter( 'heyou_widget_src', $filter );
	}

	/**
	 * The exclusion callback appends an escaped host + path pattern.
	 *
	 * @return void
	 */
	public function test_rocket_exclusions_add_widget_pattern() {
		$result = Heyou_Widget::rocket_exclusions( array( 'existing' ) );

		$this->assertSame( array( 'existing', 'chat\.heyou\.es/widget\.js' ), $result );
		$this->assertSame( array( 'chat\.heyou\.es/widget\.js' ), Heyou_Widget::rocket_exclusions( null ) );
	}

	/**
	 * Without WP Rocket the exclusion filters are not hooked.
	 *
	 * @return void
	 */
	public function test_rocket_filters_not_hooked_without_wp_rocket() {
		$this->assertFalse( Heyou_Widget::has_wp_rocket() );
		$this->assertFalse( has_filter( 'rocket_exclude_js', array( 'Heyou_Widget', 'rocket_exclusions' ) ) );
	}
}
