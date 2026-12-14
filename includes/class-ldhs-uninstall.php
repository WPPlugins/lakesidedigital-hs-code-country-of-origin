<?php
/**
 * Uninstall cleanup, run via the Freemius `after_uninstall` action.
 *
 * @package HSCodeCountryOfOrigin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Removes plugin data when the shop opted in via the settings.
 */
class LDHS_Uninstall {

	/**
	 * Delete product meta, category meta and options if `ldhs_delete_on_uninstall` is set.
	 * Order item meta is kept: it belongs to past orders.
	 */
	public static function cleanup() {
		if ( 'yes' !== get_option( 'ldhs_delete_on_uninstall', 'no' ) ) {
			return;
		}
		foreach ( array( '_ldhs_hs_code', '_ldhs_origin', '_ldhs_customs_desc' ) as $key ) {
			delete_post_meta_by_key( $key );
		}
		foreach ( array( 'ldhs_hs_code', 'ldhs_origin' ) as $key ) {
			delete_metadata( 'term', 0, $key, '', true );
		}
		$options = array( 'ldhs_default_hs', 'ldhs_default_origin', 'ldhs_show_hs', 'ldhs_show_origin', 'ldhs_order_items', 'ldhs_order_emails', 'ldhs_delete_on_uninstall' );
		foreach ( $options as $option ) {
			delete_option( $option );
		}
	}
}
