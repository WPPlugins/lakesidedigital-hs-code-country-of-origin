<?php
/**
 * Products list column, quick edit, bulk edit and the Customs Data overview screen.
 *
 * @package HSCodeCountryOfOrigin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
class LDHS_Admin {

	const PAGE = 'ldhs-customs';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
		add_action( 'woocommerce_product_quick_edit_end', array( __CLASS__, 'quick_edit' ) );
		add_action( 'woocommerce_product_quick_edit_save', array( __CLASS__, 'quick_edit_save' ) );
		add_action( 'woocommerce_product_bulk_edit_end', array( __CLASS__, 'bulk_edit' ) );
		add_action( 'woocommerce_product_bulk_edit_save', array( __CLASS__, 'bulk_edit_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LDHS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * WooCommerce > Customs Data.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Customs Data', 'lakesidedigital-hs-code-country-of-origin' ),
			__( 'Customs Data', 'lakesidedigital-hs-code-country-of-origin' ),
			'edit_products',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( LDHS_Settings::url() ) . '">' . esc_html__( 'Settings', 'lakesidedigital-hs-code-country-of-origin' ) . '</a>' );
		return $links;
	}

	/**
	 * Quick edit script on the products list.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( 'edit.php' !== $hook || ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script( 'ldhs-quick-edit', LDHS_URL . 'assets/ldhs-quick-edit.js', array( 'jquery', 'inline-edit-post' ), LDHS_VERSION, true );
		wp_register_style( 'ldhs-admin', false, array(), LDHS_VERSION );
		wp_enqueue_style( 'ldhs-admin' );
		wp_add_inline_style( 'ldhs-admin', 'table.wp-list-table .column-ldhs{width:120px}' );
	}

	/**
	 * Products list column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'price' === $key ) {
				$out['ldhs'] = __( 'HS code / Origin', 'lakesidedigital-hs-code-country-of-origin' );
			}
		}
		if ( ! isset( $out['ldhs'] ) ) {
			$out['ldhs'] = __( 'HS code / Origin', 'lakesidedigital-hs-code-country-of-origin' );
		}
		return $out;
	}

	/**
	 * Column value with hidden raw values for quick edit.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Product ID.
	 */
	public static function column_value( $column, $post_id ) {
		if ( 'ldhs' !== $column ) {
			return;
		}
		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		$own  = LDHS_Data::own( $product );
		$data = LDHS_Data::get( $product );
		$hs   = '' !== $data['hs'] ? LDHS_Data::format_hs( $data['hs'] ) : '–';
		$orig = '' !== $data['origin'] ? $data['origin'] : '–';
		$tip  = array();
		foreach ( array( 'hs', 'origin' ) as $field ) {
			if ( isset( $data['source'][ $field ] ) && 'product' !== $data['source'][ $field ] ) {
				$tip[] = $field;
			}
		}
		echo '<span' . ( $tip ? ' style="color:#787c82" title="' . esc_attr__( 'Inherited from category or default', 'lakesidedigital-hs-code-country-of-origin' ) . '"' : '' ) . '>';
		echo esc_html( $hs . ' / ' . $orig ) . '</span>';
		echo '<div class="hidden ldhs-inline" data-hs="' . esc_attr( LDHS_Data::format_hs( $own['hs'] ) ) . '" data-origin="' . esc_attr( $own['origin'] ) . '" data-desc="' . esc_attr( $own['desc'] ) . '"></div>';
	}

	/**
	 * Quick edit fields.
	 */
	public static function quick_edit() {
		self::inline_fields( false );
	}

	/**
	 * Bulk edit fields.
	 */
	public static function bulk_edit() {
		self::inline_fields( true );
	}

	/**
	 * Shared quick/bulk edit markup.
	 *
	 * @param bool $bulk Bulk edit.
	 */
	private static function inline_fields( $bulk ) {
		wp_nonce_field( 'ldhs_save', 'ldhs_nonce' );
		$keep = __( '— No change —', 'lakesidedigital-hs-code-country-of-origin' );
		?>
		<br class="clear" />
		<h4><?php esc_html_e( 'Customs data', 'lakesidedigital-hs-code-country-of-origin' ); ?></h4>
		<label>
			<span class="title"><?php esc_html_e( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ); ?></span>
			<span class="input-text-wrap"><input type="text" name="ldhs_hs_code" class="text ldhs-hs" value="" placeholder="<?php echo esc_attr( $bulk ? $keep : '6109.10' ); ?>" /></span>
		</label>
		<label>
			<span class="title"><?php esc_html_e( 'Origin', 'lakesidedigital-hs-code-country-of-origin' ); ?></span>
			<span class="input-text-wrap">
				<select name="ldhs_origin" class="ldhs-origin">
					<?php if ( $bulk ) : ?>
						<option value="_keep"><?php echo esc_html( $keep ); ?></option>
					<?php endif; ?>
					<?php foreach ( LDHS_Fields::country_options( __( '— Not set —', 'lakesidedigital-hs-code-country-of-origin' ) ) as $code => $label ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( html_entity_decode( $label, ENT_QUOTES, 'UTF-8' ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</span>
		</label>
		<?php if ( ! $bulk ) : ?>
		<label>
			<span class="title"><?php esc_html_e( 'Customs desc.', 'lakesidedigital-hs-code-country-of-origin' ); ?></span>
			<span class="input-text-wrap"><input type="text" name="ldhs_customs_desc" class="text ldhs-desc" value="" /></span>
		</label>
		<?php endif; ?>
		<?php
	}

	/**
	 * Whether the user may edit products and the inline edit request carries our nonce.
	 *
	 * @return bool
	 */
	private static function verified() {
		return current_user_can( 'edit_products' ) && isset( $_REQUEST['ldhs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['ldhs_nonce'] ) ), 'ldhs_save' );
	}

	/**
	 * Save quick edit.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function quick_edit_save( $product ) {
		if ( ! self::verified() ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- checked in verified().
		LDHS_Fields::apply(
			$product,
			isset( $_REQUEST['ldhs_hs_code'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ldhs_hs_code'] ) ) : '',
			isset( $_REQUEST['ldhs_origin'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ldhs_origin'] ) ) : '',
			isset( $_REQUEST['ldhs_customs_desc'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ldhs_customs_desc'] ) ) : ''
		);
		// phpcs:enable
		$product->save();
	}

	/**
	 * Save bulk edit: only changed fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function bulk_edit_save( $product ) {
		if ( ! self::verified() ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- checked in verified().
		$hs     = isset( $_REQUEST['ldhs_hs_code'] ) ? LDHS_Data::sanitize_hs( sanitize_text_field( wp_unslash( $_REQUEST['ldhs_hs_code'] ) ) ) : '';
		$origin = isset( $_REQUEST['ldhs_origin'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ldhs_origin'] ) ) : '_keep';
		// phpcs:enable
		$changed = false;
		if ( '' !== $hs && LDHS_Data::is_valid_hs( $hs ) ) {
			$product->update_meta_data( LDHS_Data::META_HS, $hs );
			$changed = true;
		}
		if ( '_keep' !== $origin ) {
			$product->update_meta_data( LDHS_Data::META_ORIGIN, LDHS_Data::sanitize_country( $origin ) );
			$changed = true;
		}
		if ( $changed ) {
			$product->save();
		}
	}

	/**
	 * Count of published products (parents) missing a value after inheritance.
	 *
	 * @param int $limit Max products to list.
	 * @return array{total:int,missing_hs:int,missing_origin:int,list:WC_Product[]}
	 */
	public static function coverage( $limit = 50 ) {
		$ids = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => -1,
				'return' => 'ids',
			)
		);
		$out = array(
			'total'          => count( $ids ),
			'missing_hs'     => 0,
			'missing_origin' => 0,
			'list'           => array(),
		);
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product || $product->is_virtual() || $product->is_downloadable() ) {
				--$out['total'];
				continue;
			}
			$data    = LDHS_Data::get( $product );
			$missing = false;
			if ( '' === $data['hs'] ) {
				++$out['missing_hs'];
				$missing = true;
			}
			if ( '' === $data['origin'] ) {
				++$out['missing_origin'];
				$missing = true;
			}
			if ( $missing && count( $out['list'] ) < $limit ) {
				$out['list'][] = $product;
			}
		}
		return $out;
	}

	/**
	 * Customs Data overview.
	 */
	public static function page() {
		$cov = self::coverage();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Customs Data', 'lakesidedigital-hs-code-country-of-origin' ); ?></h1>
			<p><?php esc_html_e( 'Physical, published products and whether they have an HS code and a country of origin, including values inherited from categories and defaults.', 'lakesidedigital-hs-code-country-of-origin' ); ?>
				<a href="<?php echo esc_url( LDHS_Settings::url() ); ?>"><?php esc_html_e( 'Settings', 'lakesidedigital-hs-code-country-of-origin' ); ?></a></p>
			<table class="widefat striped" style="max-width:520px">
				<tbody>
					<tr><td><?php esc_html_e( 'Physical products', 'lakesidedigital-hs-code-country-of-origin' ); ?></td><td><strong><?php echo esc_html( number_format_i18n( $cov['total'] ) ); ?></strong></td></tr>
					<tr><td><?php esc_html_e( 'Without HS code', 'lakesidedigital-hs-code-country-of-origin' ); ?></td><td><strong><?php echo esc_html( number_format_i18n( $cov['missing_hs'] ) ); ?></strong></td></tr>
					<tr><td><?php esc_html_e( 'Without country of origin', 'lakesidedigital-hs-code-country-of-origin' ); ?></td><td><strong><?php echo esc_html( number_format_i18n( $cov['missing_origin'] ) ); ?></strong></td></tr>
				</tbody>
			</table>
			<?php if ( $cov['list'] ) : ?>
				<h2><?php esc_html_e( 'Products with missing data', 'lakesidedigital-hs-code-country-of-origin' ); ?></h2>
				<table class="widefat striped" style="max-width:900px">
					<thead><tr>
						<th><?php esc_html_e( 'Product', 'lakesidedigital-hs-code-country-of-origin' ); ?></th>
						<th><?php esc_html_e( 'SKU', 'lakesidedigital-hs-code-country-of-origin' ); ?></th>
						<th><?php esc_html_e( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ); ?></th>
						<th><?php esc_html_e( 'Country of origin', 'lakesidedigital-hs-code-country-of-origin' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $cov['list'] as $product ) : ?>
						<?php $data = LDHS_Data::get( $product ); ?>
						<tr>
							<td><a href="<?php echo esc_url( (string) get_edit_post_link( $product->get_id() ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></td>
							<td><?php echo esc_html( $product->get_sku() ); ?></td>
							<td><?php echo '' !== $data['hs'] ? esc_html( LDHS_Data::format_hs( $data['hs'] ) ) : '<span style="color:#b32d2e">' . esc_html__( 'missing', 'lakesidedigital-hs-code-country-of-origin' ) . '</span>'; ?></td>
							<td><?php echo '' !== $data['origin'] ? esc_html( LDHS_Data::country_name( $data['origin'] ) ) : '<span style="color:#b32d2e">' . esc_html__( 'missing', 'lakesidedigital-hs-code-country-of-origin' ) . '</span>'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( 'Tip: set an HS code and origin on a product category to cover all its products at once, or use bulk edit on the Products screen.', 'lakesidedigital-hs-code-country-of-origin' ); ?></p>
			<?php elseif ( $cov['total'] ) : ?>
				<p><strong><?php esc_html_e( 'All physical products have an HS code and a country of origin.', 'lakesidedigital-hs-code-country-of-origin' ); ?></strong></p>
			<?php endif; ?>
			<?php do_action( 'ldhs_customs_page_after', $cov ); ?>
		</div>
		<?php
	}
}
