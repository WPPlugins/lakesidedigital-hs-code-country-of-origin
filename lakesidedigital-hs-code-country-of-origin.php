<?php

/**
 * Plugin Name:       LakesideDigital HS Code & Country of Origin for Online Shops
 * Plugin URI:        https://wordpress.org/plugins/lakesidedigital-hs-code-country-of-origin/
 * Description:       Adds HS tariff codes, country of origin and customs descriptions to products and variations, with category defaults, order item data and bulk editing.
 * Version:           1.0.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Lakeside Digital
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lakesidedigital-hs-code-country-of-origin
 * WC requires at least: 8.0
 * WC tested up to:   11.2
 *
 * @package HSCodeCountryOfOrigin
 */
defined( 'ABSPATH' ) || exit;
define( 'LDHS_VERSION', '1.0.1' );
define( 'LDHS_FILE', __FILE__ );
define( 'LDHS_DIR', plugin_dir_path( __FILE__ ) );
define( 'LDHS_URL', plugin_dir_url( __FILE__ ) );
if ( !function_exists( 'ldhs_fs' ) ) {
    /**
     * Freemius SDK instance.
     *
     * @return Freemius
     */
    function ldhs_fs() {
        global $ldhs_fs;
        if ( !isset( $ldhs_fs ) ) {
            require_once LDHS_DIR . 'vendor/freemius/start.php';
            $ldhs_fs = fs_dynamic_init( array(
                'id'               => '48391',
                'public_key'       => 'pk_7ed2ff69e9c5a50c88cda0f5bfc18',
                'slug'             => 'lakesidedigital-hs-code-country-of-origin',
                'premium_slug'     => 'lakesidedigital-hs-code-country-of-origin-premium',
                'type'             => 'plugin',
                'is_premium'       => false,
                'premium_suffix'   => 'Pro',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'is_org_compliant' => true,
                'menu'             => array(
                    'slug'    => 'ldhs-customs',
                    'support' => false,
                    'parent'  => array(
                        'slug' => 'woocommerce',
                    ),
                ),
                'is_live'          => true,
            ) );
        }
        return $ldhs_fs;
    }

    ldhs_fs();
    do_action( 'ldhs_fs_loaded' );
}
require_once LDHS_DIR . 'includes/class-ldhs-data.php';
require_once LDHS_DIR . 'includes/class-ldhs-settings.php';
require_once LDHS_DIR . 'includes/class-ldhs-fields.php';
require_once LDHS_DIR . 'includes/class-ldhs-display.php';
require_once LDHS_DIR . 'includes/class-ldhs-orders.php';
require_once LDHS_DIR . 'includes/class-ldhs-admin.php';
require_once LDHS_DIR . 'includes/class-ldhs-uninstall.php';
ldhs_fs()->add_action( 'after_uninstall', array('LDHS_Uninstall', 'cleanup') );
/**
 * Declare compatibility with WooCommerce features (HPOS, cart/checkout blocks).
 */
function ldhs_declare_wc_compatibility() {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
}

add_action( 'before_woocommerce_init', 'ldhs_declare_wc_compatibility' );
/**
 * Boot the plugin once all plugins are loaded and WooCommerce is available.
 */
function ldhs_init() {
    if ( !class_exists( 'WooCommerce' ) ) {
        return;
    }
    LDHS_Data::init();
    LDHS_Settings::init();
    LDHS_Fields::init();
    LDHS_Display::init();
    LDHS_Orders::init();
    LDHS_Admin::init();
    // ldhs-premium-end.
}

add_action( 'plugins_loaded', 'ldhs_init' );