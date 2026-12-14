<?php
/**
 * Storage, sanitizing and inheritance of the customs data.
 *
 * @package HSCodeCountryOfOrigin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customs data of products, variations and categories.
 *
 * Inheritance: variation → parent product → first product category with a value → shop default.
 */
class LDHS_Data {

	const META_HS     = '_ldhs_hs_code';
	const META_ORIGIN = '_ldhs_origin';
	const META_DESC   = '_ldhs_customs_desc';
	const TERM_HS     = 'ldhs_hs_code';
	const TERM_ORIGIN = 'ldhs_origin';

	/**
	 * Register meta for the REST API.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
	}

	/**
	 * Expose the meta on products and variations in the WP REST API.
	 */
	public static function register_meta() {
		$keys = array(
			self::META_HS     => array( __CLASS__, 'sanitize_hs' ),
			self::META_ORIGIN => array( __CLASS__, 'sanitize_country' ),
			self::META_DESC   => 'sanitize_text_field',
		);
		foreach ( array( 'product', 'product_variation' ) as $post_type ) {
			foreach ( $keys as $key => $sanitize ) {
				register_post_meta(
					$post_type,
					$key,
					array(
						'type'              => 'string',
						'single'            => true,
						'show_in_rest'      => true,
						'sanitize_callback' => $sanitize,
						'auth_callback'     => array( __CLASS__, 'can_edit' ),
					)
				);
			}
		}
	}

	/**
	 * Meta auth callback.
	 *
	 * @return bool
	 */
	public static function can_edit() {
		return current_user_can( 'edit_products' );
	}

	/**
	 * Keep digits only (dots and spaces are formatting). Up to 14 digits.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_hs( $value ) {
		$digits = preg_replace( '/\D+/', '', (string) $value );
		return substr( $digits, 0, 14 );
	}

	/**
	 * Two-letter ISO country code known to WooCommerce, or empty.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_country( $value ) {
		$code = strtoupper( substr( sanitize_text_field( (string) $value ), 0, 2 ) );
		return array_key_exists( $code, self::countries() ) ? $code : '';
	}

	/**
	 * Whether an HS code has a valid length (6 to 14 digits; 6 = international HS level).
	 *
	 * @param string $code Sanitized code.
	 * @return bool
	 */
	public static function is_valid_hs( $code ) {
		$len = strlen( (string) $code );
		return 0 === $len || ( $len >= 6 && $len <= 14 );
	}

	/**
	 * Format an HS code for display: 6203.42.31.00.
	 *
	 * @param string $code Digits.
	 * @return string
	 */
	public static function format_hs( $code ) {
		$code = (string) $code;
		if ( strlen( $code ) <= 4 ) {
			return $code;
		}
		$parts = array( substr( $code, 0, 4 ) );
		$rest  = substr( $code, 4 );
		while ( '' !== $rest ) {
			$parts[] = substr( $rest, 0, 2 );
			$rest    = (string) substr( $rest, 2 );
		}
		return implode( '.', $parts );
	}

	/**
	 * WooCommerce country list.
	 *
	 * @return array
	 */
	public static function countries() {
		return function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries() : array();
	}

	/**
	 * Country name for a code.
	 *
	 * @param string $code ISO code.
	 * @return string
	 */
	public static function country_name( $code ) {
		$countries = self::countries();
		return isset( $countries[ $code ] ) ? html_entity_decode( $countries[ $code ], ENT_QUOTES, 'UTF-8' ) : $code;
	}

	/**
	 * Own (not inherited) values of a product or variation.
	 *
	 * @param WC_Product $product Product.
	 * @return array{hs:string,origin:string,desc:string}
	 */
	public static function own( $product ) {
		return array(
			'hs'     => (string) $product->get_meta( self::META_HS ),
			'origin' => (string) $product->get_meta( self::META_ORIGIN ),
			'desc'   => (string) $product->get_meta( self::META_DESC ),
		);
	}

	/**
	 * Effective values after inheritance, with the source of each value.
	 *
	 * @param WC_Product|int $product Product or ID.
	 * @return array{hs:string,origin:string,desc:string,source:array}
	 */
	public static function get( $product ) {
		$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
		$out     = array(
			'hs'     => '',
			'origin' => '',
			'desc'   => '',
			'source' => array(),
		);
		if ( ! $product instanceof WC_Product ) {
			return $out;
		}
		$chain = array( $product );
		if ( $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent ) {
				$chain[] = $parent;
			}
		}
		foreach ( $chain as $item ) {
			$own = self::own( $item );
			foreach ( array( 'hs', 'origin', 'desc' ) as $field ) {
				if ( '' === $out[ $field ] && '' !== $own[ $field ] ) {
					$out[ $field ]           = $own[ $field ];
					$out['source'][ $field ] = $item->is_type( 'variation' ) ? 'variation' : 'product';
				}
			}
		}
		$base = end( $chain );
		if ( '' === $out['hs'] || '' === $out['origin'] ) {
			foreach ( $base->get_category_ids() as $term_id ) {
				foreach ( array(
					'hs'     => self::TERM_HS,
					'origin' => self::TERM_ORIGIN,
				) as $field => $key ) {
					$value = (string) get_term_meta( $term_id, $key, true );
					if ( '' === $out[ $field ] && '' !== $value ) {
						$out[ $field ]           = $value;
						$out['source'][ $field ] = 'category';
					}
				}
			}
		}
		$defaults = array(
			'hs'     => self::sanitize_hs( get_option( 'ldhs_default_hs', '' ) ),
			'origin' => self::sanitize_country( get_option( 'ldhs_default_origin', '' ) ),
		);
		foreach ( $defaults as $field => $value ) {
			if ( '' === $out[ $field ] && '' !== $value ) {
				$out[ $field ]           = $value;
				$out['source'][ $field ] = 'default';
			}
		}
		/**
		 * Filter the effective customs data of a product.
		 *
		 * @param array      $out     hs, origin, desc, source.
		 * @param WC_Product $product Product or variation.
		 */
		return apply_filters( 'ldhs_product_data', $out, $product );
	}
}
