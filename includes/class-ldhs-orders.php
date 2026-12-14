<?php
/**
 * Copy customs data to order items.
 *
 * @package HSCodeCountryOfOrigin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Order item data. Stored as hidden item meta so it survives later product changes
 * and is available to invoice, packing slip and shipping label plugins.
 */
class LDHS_Orders {

	const ITEM_HS     = '_ldhs_hs_code';
	const ITEM_ORIGIN = '_ldhs_origin';
	const ITEM_DESC   = '_ldhs_customs_desc';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'add_item_meta' ), 10, 3 );
		add_action( 'woocommerce_after_order_itemmeta', array( __CLASS__, 'admin_item' ), 10, 2 );
		add_action( 'woocommerce_order_item_meta_end', array( __CLASS__, 'customer_item' ), 10, 4 );
	}

	/**
	 * Save the values when an order is created (classic and block checkout).
	 *
	 * @param WC_Order_Item_Product $item          Item.
	 * @param string                $cart_item_key Key.
	 * @param array                 $values        Cart item.
	 */
	public static function add_item_meta( $item, $cart_item_key, $values ) {
		if ( ! LDHS_Settings::on( 'order_items' ) || empty( $values['data'] ) ) {
			return;
		}
		self::fill( $item, $values['data'] );
	}

	/**
	 * Write the meta to an item.
	 *
	 * @param WC_Order_Item_Product $item    Item.
	 * @param WC_Product            $product Product.
	 */
	public static function fill( $item, $product ) {
		$data = LDHS_Data::get( $product );
		$map  = array(
			self::ITEM_HS     => $data['hs'],
			self::ITEM_ORIGIN => $data['origin'],
			self::ITEM_DESC   => $data['desc'],
		);
		foreach ( $map as $key => $value ) {
			if ( '' !== $value ) {
				$item->update_meta_data( $key, $value );
			}
		}
	}

	/**
	 * Values of an order item; falls back to the current product for older orders.
	 *
	 * @param WC_Order_Item $item Item.
	 * @return array{hs:string,origin:string,desc:string,live:bool}
	 */
	public static function item_data( $item ) {
		$out = array(
			'hs'     => (string) $item->get_meta( self::ITEM_HS ),
			'origin' => (string) $item->get_meta( self::ITEM_ORIGIN ),
			'desc'   => (string) $item->get_meta( self::ITEM_DESC ),
			'live'   => false,
		);
		if ( '' === $out['hs'] && '' === $out['origin'] && $item instanceof WC_Order_Item_Product ) {
			$product = $item->get_product();
			if ( $product ) {
				$data          = LDHS_Data::get( $product );
				$out['hs']     = $data['hs'];
				$out['origin'] = $data['origin'];
				$out['desc']   = $data['desc'];
				$out['live']   = true;
			}
		}
		return $out;
	}

	/**
	 * Lines for output.
	 *
	 * @param array $data Item data.
	 * @return array label => value
	 */
	private static function lines( $data ) {
		$lines = array();
		if ( '' !== $data['hs'] ) {
			$lines[ __( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ) ] = LDHS_Data::format_hs( $data['hs'] );
		}
		if ( '' !== $data['origin'] ) {
			$lines[ __( 'Country of origin', 'lakesidedigital-hs-code-country-of-origin' ) ] = LDHS_Data::country_name( $data['origin'] );
		}
		if ( '' !== $data['desc'] ) {
			$lines[ __( 'Customs description', 'lakesidedigital-hs-code-country-of-origin' ) ] = $data['desc'];
		}
		return $lines;
	}

	/**
	 * Show values below each item in the admin order screen.
	 *
	 * @param int           $item_id Item ID.
	 * @param WC_Order_Item $item    Item.
	 */
	public static function admin_item( $item_id, $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			return;
		}
		$data  = self::item_data( $item );
		$lines = self::lines( $data );
		if ( ! $lines ) {
			return;
		}
		echo '<div class="ldhs-item-meta" style="margin-top:6px;color:#50575e;font-size:12px">';
		foreach ( $lines as $label => $value ) {
			echo '<div><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '</div>';
		}
		if ( $data['live'] ) {
			echo '<div><em>' . esc_html__( 'From the current product (not saved with this order).', 'lakesidedigital-hs-code-country-of-origin' ) . '</em></div>';
		}
		echo '</div>';
	}

	/**
	 * Show values in emails and on the customer's order page.
	 *
	 * @param int           $item_id    Item ID.
	 * @param WC_Order_Item $item       Item.
	 * @param WC_Order      $order      Order.
	 * @param bool          $plain_text Plain text email.
	 */
	public static function customer_item( $item_id, $item, $order, $plain_text = false ) {
		if ( ! LDHS_Settings::on( 'order_emails', 'no' ) || ! $item instanceof WC_Order_Item_Product ) {
			return;
		}
		$lines = self::lines( self::item_data( $item ) );
		if ( ! $lines ) {
			return;
		}
		if ( $plain_text ) {
			foreach ( $lines as $label => $value ) {
				echo "\n" . esc_html( $label . ': ' . $value );
			}
			return;
		}
		echo '<div class="ldhs-item-meta" style="font-size:small">';
		foreach ( $lines as $label => $value ) {
			echo '<div>' . esc_html( $label ) . ': ' . esc_html( $value ) . '</div>';
		}
		echo '</div>';
	}
}
