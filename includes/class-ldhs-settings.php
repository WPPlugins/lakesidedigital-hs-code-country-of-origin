<?php
/**
 * Settings section in WooCommerce > Settings > Products.
 *
 * @package HSCodeCountryOfOrigin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings.
 */
class LDHS_Settings {

	const SECTION = 'ldhs';

	/**
	 * Hook into WooCommerce.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_sections_products', array( __CLASS__, 'section' ) );
		add_filter( 'woocommerce_get_settings_products', array( __CLASS__, 'fields' ), 10, 2 );
		add_filter( 'woocommerce_admin_settings_sanitize_option_ldhs_default_hs', array( 'LDHS_Data', 'sanitize_hs' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_ldhs_default_origin', array( 'LDHS_Data', 'sanitize_country' ) );
	}

	/**
	 * Add the section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function section( $sections ) {
		$sections[ self::SECTION ] = __( 'HS code & origin', 'lakesidedigital-hs-code-country-of-origin' );
		return $sections;
	}

	/**
	 * Settings URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=wc-settings&tab=products&section=' . self::SECTION );
	}

	/**
	 * Settings fields of the section.
	 *
	 * @param array  $settings Settings.
	 * @param string $section  Current section.
	 * @return array
	 */
	public static function fields( $settings, $section ) {
		if ( self::SECTION !== $section ) {
			return $settings;
		}
		$fields   = array(
			array(
				'type'  => 'title',
				'id'    => 'ldhs_options',
				'title' => __( 'HS code & country of origin', 'lakesidedigital-hs-code-country-of-origin' ),
				'desc'  => __( 'Values set on a variation win over the product, the product wins over its category, and the category wins over the defaults below.', 'lakesidedigital-hs-code-country-of-origin' ),
			),
			array(
				'type'        => 'text',
				'id'          => 'ldhs_default_hs',
				'title'       => __( 'Default HS code', 'lakesidedigital-hs-code-country-of-origin' ),
				'desc'        => __( 'Used for products without their own code or a category code. Leave empty for none.', 'lakesidedigital-hs-code-country-of-origin' ),
				'default'     => '',
				'placeholder' => '6109.10',
				'desc_tip'    => false,
			),
			array(
				'type'    => 'single_select_country',
				'id'      => 'ldhs_default_origin',
				'title'   => __( 'Default country of origin', 'lakesidedigital-hs-code-country-of-origin' ),
				'desc'    => __( 'Where your products are made, if not set per product or category.', 'lakesidedigital-hs-code-country-of-origin' ),
				'default' => '',
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'ldhs_show_hs',
				'title'   => __( 'Product page', 'lakesidedigital-hs-code-country-of-origin' ),
				'desc'    => __( 'Show the HS code in the "Additional information" tab', 'lakesidedigital-hs-code-country-of-origin' ),
				'default' => 'no',
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'ldhs_show_origin',
				'desc'    => __( 'Show the country of origin in the "Additional information" tab', 'lakesidedigital-hs-code-country-of-origin' ),
				'default' => 'yes',
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'ldhs_order_items',
				'title'   => __( 'Orders', 'lakesidedigital-hs-code-country-of-origin' ),
				'desc'    => __( 'Save HS code, country of origin and customs description with each order item', 'lakesidedigital-hs-code-country-of-origin' ),
				'default' => 'yes',
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'ldhs_order_emails',
				'desc'    => __( 'Also show them in order emails and on the customer\'s order page', 'lakesidedigital-hs-code-country-of-origin' ),
				'default' => 'no',
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'ldhs_delete_on_uninstall',
				'title'   => __( 'Uninstall', 'lakesidedigital-hs-code-country-of-origin' ),
				'desc'    => __( 'Delete all HS codes, countries of origin and settings when the plugin is deleted', 'lakesidedigital-hs-code-country-of-origin' ),
				'default' => 'no',
			),
		);
		$fields   = apply_filters( 'ldhs_settings_fields', $fields );
		$fields[] = array(
			'type' => 'sectionend',
			'id'   => 'ldhs_options',
		);
		return $fields;
	}

	/**
	 * Option getter with "yes"/"no" handling.
	 *
	 * @param string $key      Option name without prefix.
	 * @param string $fallback Default.
	 * @return bool
	 */
	public static function on( $key, $fallback = 'yes' ) {
		return 'yes' === get_option( 'ldhs_' . $key, $fallback );
	}
}
