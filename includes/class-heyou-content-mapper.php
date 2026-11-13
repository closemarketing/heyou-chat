<?php
/**
 * Maps posts and pages to a clean JSON structure.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content mapper.
 */
class Heyou_Content_Mapper {

	/**
	 * Post meta key used to exclude a single item from Heyou.
	 */
	const META_EXCLUDE = '_heyou_exclude';

	/**
	 * Whether a post is eligible to be exposed to Heyou.
	 *
	 * @param WP_Post|int $post Post object or ID.
	 * @return bool
	 */
	public static function is_exposable( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return false;
		}
		if ( ! in_array( $post->post_type, Heyou_Settings::get_post_types(), true ) ) {
			return false;
		}
		if ( '' !== $post->post_password ) {
			return false;
		}
		return ! (bool) get_post_meta( $post->ID, self::META_EXCLUDE, true );
	}

	/**
	 * Map a post to its JSON representation.
	 *
	 * @param WP_Post $post Post object.
	 * @return array
	 */
	public static function map( WP_Post $post ) {
		if ( 'product' === $post->post_type && heyou_has_woocommerce() ) {
			return Heyou_Woo_Mapper::map( $post );
		}

		return self::map_base( $post );
	}

	/**
	 * Fields shared by every content type.
	 *
	 * @param WP_Post $post Post object.
	 * @return array
	 */
	public static function map_base( WP_Post $post ) {
		return array(
			'id'            => $post->ID,
			'type'          => $post->post_type,
			'status'        => $post->post_status,
			'title'         => wp_strip_all_tags( get_the_title( $post ) ),
			'slug'          => $post->post_name,
			'url'           => get_permalink( $post ),
			'excerpt'       => self::clean_text( get_the_excerpt( $post ) ),
			'content'       => self::clean_text( self::render_content( $post ) ),
			'language'      => get_locale(),
			'published_gmt' => mysql_to_rfc3339( $post->post_date_gmt ),
			'modified_gmt'  => mysql_to_rfc3339( $post->post_modified_gmt ),
			'image'         => has_post_thumbnail( $post ) ? get_the_post_thumbnail_url( $post, 'full' ) : null,
			'terms'         => self::get_terms( $post ),
		);
	}

	/**
	 * Render the post content the same way the frontend does.
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	private static function render_content( WP_Post $post ) {
		return apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
	}

	/**
	 * Turn HTML into plain text with collapsed whitespace.
	 *
	 * @param string $html HTML string.
	 * @return string
	 */
	public static function clean_text( $html ) {
		$text = wp_strip_all_tags( (string) $html );
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Get taxonomy terms grouped by taxonomy.
	 *
	 * @param WP_Post $post Post object.
	 * @return array<string,string[]>
	 */
	private static function get_terms( WP_Post $post ) {
		$result = array();
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->public ) {
				continue;
			}
			$terms = get_the_terms( $post, $taxonomy->name );
			if ( is_array( $terms ) ) {
				$result[ $taxonomy->name ] = wp_list_pluck( $terms, 'name' );
			}
		}
		return $result;
	}
}
