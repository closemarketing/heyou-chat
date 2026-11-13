<?php
/**
 * Maps WooCommerce products to JSON. Only used when WooCommerce is active.
 *
 * @package Heyou_Connector
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce product mapper.
 */
class Heyou_Woo_Mapper {

	/**
	 * Map a product post to JSON.
	 *
	 * @param WP_Post $post Product post.
	 * @return array
	 */
	public static function map( WP_Post $post ) {
		$data    = Heyou_Content_Mapper::map_base( $post );
		$product = wc_get_product( $post->ID );

		if ( ! $product instanceof WC_Product ) {
			return $data;
		}

		$images = array();
		foreach ( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) as $image_id ) {
			$url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : false;
			if ( $url ) {
				$images[] = $url;
			}
		}

		$attributes = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( $attribute instanceof WC_Product_Attribute ) {
				$values = $attribute->is_taxonomy()
					? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
					: $attribute->get_options();

				$attributes[ wc_attribute_label( $attribute->get_name() ) ] = array_values( $values );
			}
		}

		return array_merge(
			$data,
			array(
				'sku'           => $product->get_sku(),
				'product_type'  => $product->get_type(),
				'price'         => $product->get_price(),
				'regular_price' => $product->get_regular_price(),
				'sale_price'    => $product->get_sale_price(),
				'currency'      => get_woocommerce_currency(),
				'on_sale'       => $product->is_on_sale(),
				'stock_status'  => $product->get_stock_status(),
				'short_text'    => Heyou_Content_Mapper::clean_text( $product->get_short_description() ),
				'images'        => $images,
				'attributes'    => $attributes,
			)
		);
	}
}
