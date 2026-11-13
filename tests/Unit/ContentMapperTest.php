<?php
/**
 * Tests for the content mapper.
 *
 * @package Heyou_Chat
 */

/**
 * Heyou_Content_Mapper tests.
 */
class ContentMapperTest extends WP_UnitTestCase {

	/**
	 * Expose posts and pages.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		update_option( Heyou_Settings::OPTION_KEY, array( 'post_types' => array( 'post', 'page' ) ) );
	}

	/**
	 * Tags are stripped, entities decoded and whitespace collapsed.
	 *
	 * @return void
	 */
	public function test_clean_text() {
		$this->assertSame(
			'Hello & welcome to "us"',
			Heyou_Content_Mapper::clean_text( "<p>Hello &amp;\n\n  welcome</p><script>x()</script> to &quot;us&quot;" )
		);
		$this->assertSame( '', Heyou_Content_Mapper::clean_text( null ) );
	}

	/**
	 * A normal published post is exposable.
	 *
	 * @return void
	 */
	public function test_published_post_is_exposable() {
		$id = self::factory()->post->create();
		$this->assertTrue( Heyou_Content_Mapper::is_exposable( $id ) );
	}

	/**
	 * Unknown posts are not exposable.
	 *
	 * @return void
	 */
	public function test_missing_post_is_not_exposable() {
		$this->assertFalse( Heyou_Content_Mapper::is_exposable( 999999 ) );
	}

	/**
	 * Disabled post types are not exposable.
	 *
	 * @return void
	 */
	public function test_disabled_post_type_is_not_exposable() {
		update_option( Heyou_Settings::OPTION_KEY, array( 'post_types' => array( 'page' ) ) );
		$id = self::factory()->post->create( array( 'post_type' => 'post' ) );
		$this->assertFalse( Heyou_Content_Mapper::is_exposable( $id ) );
	}

	/**
	 * Password protected posts are not exposable.
	 *
	 * @return void
	 */
	public function test_password_protected_post_is_not_exposable() {
		$id = self::factory()->post->create( array( 'post_password' => 'secret' ) );
		$this->assertFalse( Heyou_Content_Mapper::is_exposable( $id ) );
	}

	/**
	 * The per-item exclusion flag hides a post.
	 *
	 * @return void
	 */
	public function test_excluded_post_is_not_exposable() {
		$id = self::factory()->post->create();
		update_post_meta( $id, Heyou_Content_Mapper::META_EXCLUDE, 1 );
		$this->assertFalse( Heyou_Content_Mapper::is_exposable( $id ) );
	}

	/**
	 * The base map exposes clean, structured fields.
	 *
	 * @return void
	 */
	public function test_map_base_fields() {
		$cat = self::factory()->category->create( array( 'name' => 'News' ) );
		$id  = self::factory()->post->create(
			array(
				'post_title'    => 'My <b>title</b>',
				'post_name'     => 'my-title',
				'post_content'  => '<p>Body <strong>text</strong></p>',
				'post_excerpt'  => 'Short',
				'post_category' => array( $cat ),
			)
		);

		$data = Heyou_Content_Mapper::map( get_post( $id ) );

		$this->assertSame( $id, $data['id'] );
		$this->assertSame( 'post', $data['type'] );
		$this->assertSame( 'publish', $data['status'] );
		$this->assertSame( 'My title', $data['title'] );
		$this->assertSame( 'my-title', $data['slug'] );
		$this->assertSame( get_permalink( $id ), $data['url'] );
		$this->assertSame( 'Short', $data['excerpt'] );
		$this->assertSame( 'Body text', $data['content'] );
		$this->assertSame( get_locale(), $data['language'] );
		$this->assertNull( $data['image'] );
		$this->assertSame( array( 'News' ), $data['terms']['category'] );
		$this->assertArrayHasKey( 'published_gmt', $data );
		$this->assertArrayHasKey( 'modified_gmt', $data );
	}
}
