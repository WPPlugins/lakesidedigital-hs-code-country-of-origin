<?php
/**
 * Storefront output: "Additional information" tab, variations, shortcode.
 *
 * @package HSCodeCountryOfOrigin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frontend display.
 */
class LDHS_Display {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_display_product_attributes', array( __CLASS__, 'attributes' ), 10, 2 );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'ensure_tab' ), 20 );
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'variation_data' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_shortcode( 'ldhs_customs_info', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Whether anything is shown on product pages.
	 *
	 * @return bool
	 */
	private static function enabled() {
		return LDHS_Settings::on( 'show_hs', 'no' ) || LDHS_Settings::on( 'show_origin' );
	}

	/**
	 * Rows for a product.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array key => [label, value]
	 */
	public static function rows( $product ) {
		$data = LDHS_Data::get( $product );
		$rows = array();
		if ( LDHS_Settings::on( 'show_hs', 'no' ) && '' !== $data['hs'] ) {
			$rows['ldhs_hs'] = array(
				'label' => __( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ),
				'value' => LDHS_Data::format_hs( $data['hs'] ),
			);
		}
		if ( LDHS_Settings::on( 'show_origin' ) && '' !== $data['origin'] ) {
			$rows['ldhs_origin'] = array(
				'label' => __( 'Country of origin', 'lakesidedigital-hs-code-country-of-origin' ),
				'value' => LDHS_Data::country_name( $data['origin'] ),
			);
		}
		return apply_filters( 'ldhs_display_rows', $rows, $product );
	}

	/**
	 * Add rows to the "Additional information" table.
	 *
	 * @param array      $attributes Rows.
	 * @param WC_Product $product    Product.
	 * @return array
	 */
	public static function attributes( $attributes, $product ) {
		foreach ( self::rows( $product ) as $key => $row ) {
			$attributes[ $key ] = array(
				'label' => $row['label'],
				'value' => '<span class="' . esc_attr( str_replace( '_', '-', $key ) ) . '">' . esc_html( $row['value'] ) . '</span>',
			);
		}
		return $attributes;
	}

	/**
	 * WooCommerce hides the "Additional information" tab for products without attributes, weight or dimensions.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function ensure_tab( $tabs ) {
		global $product;
		if ( isset( $tabs['additional_information'] ) || ! $product instanceof WC_Product || ! self::rows( $product ) ) {
			return $tabs;
		}
		$tabs['additional_information'] = array(
			'title'    => __( 'Additional information', 'lakesidedigital-hs-code-country-of-origin' ),
			'priority' => 20,
			'callback' => 'woocommerce_product_additional_information_tab',
		);
		return $tabs;
	}

	/**
	 * Values of each variation for the live update script.
	 *
	 * @param array                $data      Variation data.
	 * @param WC_Product           $product   Parent.
	 * @param WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public static function variation_data( $data, $product, $variation ) {
		if ( self::enabled() ) {
			$rows                = self::rows( $variation );
			$data['ldhs_hs']     = isset( $rows['ldhs_hs'] ) ? $rows['ldhs_hs']['value'] : '';
			$data['ldhs_origin'] = isset( $rows['ldhs_origin'] ) ? $rows['ldhs_origin']['value'] : '';
		}
		return $data;
	}

	/**
	 * Script for variable products.
	 */
	public static function assets() {
		if ( ! self::enabled() || ! is_product() ) {
			return;
		}
		wp_enqueue_script( 'ldhs-variations', LDHS_URL . 'assets/ldhs-variations.js', array( 'jquery' ), LDHS_VERSION, true );
	}

	/**
	 * Shortcode [ldhs_customs_info id="123" show="hs,origin,desc"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts(
			array(
				'id'   => 0,
				'show' => 'hs,origin',
			),
			$atts,
			'ldhs_customs_info'
		);
		$product = $atts['id'] ? wc_get_product( absint( $atts['id'] ) ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$data   = LDHS_Data::get( $product );
		$show   = array_map( 'trim', explode( ',', strtolower( $atts['show'] ) ) );
		$labels = array(
			'hs'     => array( __( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ), LDHS_Data::format_hs( $data['hs'] ) ),
			'origin' => array( __( 'Country of origin', 'lakesidedigital-hs-code-country-of-origin' ), '' !== $data['origin'] ? LDHS_Data::country_name( $data['origin'] ) : '' ),
			'desc'   => array( __( 'Customs description', 'lakesidedigital-hs-code-country-of-origin' ), $data['desc'] ),
		);
		$out    = '';
		foreach ( $show as $key ) {
			if ( isset( $labels[ $key ] ) && '' !== $labels[ $key ][1] ) {
				$out .= '<li class="ldhs-' . esc_attr( $key ) . '"><strong>' . esc_html( $labels[ $key ][0] ) . ':</strong> ' . esc_html( $labels[ $key ][1] ) . '</li>';
			}
		}
		return '' === $out ? '' : '<ul class="ldhs-customs-info">' . $out . '</ul>';
	}
}
