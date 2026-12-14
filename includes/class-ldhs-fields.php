<?php
/**
 * Edit fields on products, variations and product categories.
 *
 * @package HSCodeCountryOfOrigin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin input fields.
 */
class LDHS_Fields {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_shipping', array( __CLASS__, 'product_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'variation_fields' ), 10, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'term_add_fields' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'term_edit_fields' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'save_term' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'save_term' ) );
		add_action( 'admin_notices', array( __CLASS__, 'invalid_notice' ) );
	}

	/**
	 * Country options with an empty first entry.
	 *
	 * @param string $empty_label Label of the empty option.
	 * @return array
	 */
	public static function country_options( $empty_label ) {
		return array( '' => $empty_label ) + LDHS_Data::countries();
	}

	/**
	 * Fields in the Shipping tab of the product data box.
	 */
	public static function product_fields() {
		global $product_object;
		if ( ! $product_object instanceof WC_Product ) {
			return;
		}
		$own       = LDHS_Data::own( $product_object );
		$inherited = LDHS_Data::get( $product_object );
		echo '<div class="options_group ldhs-fields">';
		woocommerce_wp_text_input(
			array(
				'id'          => 'ldhs_hs_code',
				'value'       => LDHS_Data::format_hs( $own['hs'] ),
				'label'       => __( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ),
				'placeholder' => '' === $own['hs'] && '' !== $inherited['hs'] ? LDHS_Data::format_hs( $inherited['hs'] ) : '6109.10',
				'desc_tip'    => true,
				'description' => __( 'Harmonized System tariff code, 6 to 14 digits. Dots and spaces are optional. Empty = taken from the category or the default.', 'lakesidedigital-hs-code-country-of-origin' ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'          => 'ldhs_origin',
				'value'       => $own['origin'],
				'label'       => __( 'Country of origin', 'lakesidedigital-hs-code-country-of-origin' ),
				'options'     => self::country_options( self::inherit_label( $inherited['origin'] ) ),
				'class'       => 'wc-enhanced-select',
				'desc_tip'    => true,
				'description' => __( 'Where the product was manufactured.', 'lakesidedigital-hs-code-country-of-origin' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'ldhs_customs_desc',
				'value'       => $own['desc'],
				'label'       => __( 'Customs description', 'lakesidedigital-hs-code-country-of-origin' ),
				'placeholder' => __( 'e.g. Men\'s cotton T-shirt, knitted', 'lakesidedigital-hs-code-country-of-origin' ),
				'desc_tip'    => true,
				'description' => __( 'Short description for customs forms: what it is and what it is made of.', 'lakesidedigital-hs-code-country-of-origin' ),
			)
		);
		wp_nonce_field( 'ldhs_save', 'ldhs_nonce' );
		echo '</div>';
	}

	/**
	 * Label of the empty country option.
	 *
	 * @param string $inherited Inherited country code.
	 * @return string
	 */
	private static function inherit_label( $inherited ) {
		if ( '' === $inherited ) {
			return __( '— Not set —', 'lakesidedigital-hs-code-country-of-origin' );
		}
		/* translators: %s: country name */
		return sprintf( __( '— Inherit (%s) —', 'lakesidedigital-hs-code-country-of-origin' ), LDHS_Data::country_name( $inherited ) );
	}

	/**
	 * Whether the user may edit products and the request carries our nonce.
	 *
	 * @return bool
	 */
	private static function verified() {
		return current_user_can( 'edit_products' ) && isset( $_POST['ldhs_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ldhs_nonce'] ) ), 'ldhs_save' );
	}

	/**
	 * Set the three values on a product object and remember invalid codes.
	 *
	 * @param WC_Product $product Product or variation.
	 * @param string     $hs      Raw HS code.
	 * @param string     $origin  Raw country.
	 * @param string     $desc    Raw description.
	 */
	public static function apply( $product, $hs, $origin, $desc ) {
		$hs = LDHS_Data::sanitize_hs( $hs );
		if ( ! LDHS_Data::is_valid_hs( $hs ) ) {
			set_transient( 'ldhs_invalid_' . get_current_user_id(), $product->get_name(), 60 );
			$hs = '';
		}
		$product->update_meta_data( LDHS_Data::META_HS, $hs );
		$product->update_meta_data( LDHS_Data::META_ORIGIN, LDHS_Data::sanitize_country( $origin ) );
		$product->update_meta_data( LDHS_Data::META_DESC, sanitize_text_field( $desc ) );
	}

	/**
	 * Save product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function save_product( $product ) {
		if ( ! self::verified() ) {
			return;
		}
		// Nonce checked in verified().
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		self::apply(
			$product,
			isset( $_POST['ldhs_hs_code'] ) ? sanitize_text_field( wp_unslash( $_POST['ldhs_hs_code'] ) ) : '',
			isset( $_POST['ldhs_origin'] ) ? sanitize_text_field( wp_unslash( $_POST['ldhs_origin'] ) ) : '',
			isset( $_POST['ldhs_customs_desc'] ) ? sanitize_text_field( wp_unslash( $_POST['ldhs_customs_desc'] ) ) : ''
		);
		// phpcs:enable
	}

	/**
	 * Fields in each variation.
	 *
	 * @param int     $loop           Index.
	 * @param array   $variation_data Data.
	 * @param WP_Post $variation      Variation post.
	 */
	public static function variation_fields( $loop, $variation_data, $variation ) {
		$product = wc_get_product( $variation->ID );
		if ( ! $product ) {
			return;
		}
		$own    = LDHS_Data::own( $product );
		$parent = wc_get_product( $product->get_parent_id() );
		$inh    = $parent ? LDHS_Data::get( $parent ) : array(
			'hs'     => '',
			'origin' => '',
		);
		echo '<div class="ldhs-variation-fields">';
		woocommerce_wp_text_input(
			array(
				'id'            => "ldhs_hs_code_{$loop}",
				'name'          => "ldhs_hs_code[{$loop}]",
				'value'         => LDHS_Data::format_hs( $own['hs'] ),
				'label'         => __( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ),
				'placeholder'   => '' !== $inh['hs'] ? LDHS_Data::format_hs( $inh['hs'] ) : __( 'Same as parent', 'lakesidedigital-hs-code-country-of-origin' ),
				'wrapper_class' => 'form-row form-row-first',
			)
		);
		woocommerce_wp_select(
			array(
				'id'            => "ldhs_origin_{$loop}",
				'name'          => "ldhs_origin[{$loop}]",
				'value'         => $own['origin'],
				'label'         => __( 'Country of origin', 'lakesidedigital-hs-code-country-of-origin' ),
				'options'       => self::country_options( self::inherit_label( $inh['origin'] ) ),
				'wrapper_class' => 'form-row form-row-last',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => "ldhs_customs_desc_{$loop}",
				'name'          => "ldhs_customs_desc[{$loop}]",
				'value'         => $own['desc'],
				'label'         => __( 'Customs description', 'lakesidedigital-hs-code-country-of-origin' ),
				'placeholder'   => __( 'Same as parent', 'lakesidedigital-hs-code-country-of-origin' ),
				'wrapper_class' => 'form-row form-row-full',
			)
		);
		echo '</div>';
	}

	/**
	 * Save variation fields.
	 *
	 * @param WC_Product_Variation $variation Variation.
	 * @param int                  $i         Index.
	 */
	public static function save_variation( $variation, $i ) {
		$ajax_ok = current_user_can( 'edit_products' ) && isset( $_POST['security'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'save-variations' );
		if ( ! $ajax_ok && ! self::verified() ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
		$get = static function ( $key ) use ( $i ) {
			return isset( $_POST[ $key ][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ][ $i ] ) ) : '';
		};
		// phpcs:enable
		self::apply( $variation, $get( 'ldhs_hs_code' ), $get( 'ldhs_origin' ), $get( 'ldhs_customs_desc' ) );
	}

	/**
	 * Category add-form fields.
	 */
	public static function term_add_fields() {
		wp_nonce_field( 'ldhs_save', 'ldhs_nonce' );
		?>
		<div class="form-field">
			<label for="ldhs_term_hs"><?php esc_html_e( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ); ?></label>
			<input type="text" id="ldhs_term_hs" name="ldhs_term_hs" value="" placeholder="6109.10" />
			<p><?php esc_html_e( 'Used for products in this category that have no HS code of their own.', 'lakesidedigital-hs-code-country-of-origin' ); ?></p>
		</div>
		<div class="form-field">
			<label for="ldhs_term_origin"><?php esc_html_e( 'Country of origin', 'lakesidedigital-hs-code-country-of-origin' ); ?></label>
			<?php self::country_select( 'ldhs_term_origin', '' ); ?>
		</div>
		<?php
	}

	/**
	 * Category edit-form fields.
	 *
	 * @param WP_Term $term Term.
	 */
	public static function term_edit_fields( $term ) {
		$hs     = (string) get_term_meta( $term->term_id, LDHS_Data::TERM_HS, true );
		$origin = (string) get_term_meta( $term->term_id, LDHS_Data::TERM_ORIGIN, true );
		?>
		<tr class="form-field">
			<th scope="row"><label for="ldhs_term_hs"><?php esc_html_e( 'HS code', 'lakesidedigital-hs-code-country-of-origin' ); ?></label></th>
			<td>
				<?php wp_nonce_field( 'ldhs_save', 'ldhs_nonce' ); ?>
				<input type="text" id="ldhs_term_hs" name="ldhs_term_hs" value="<?php echo esc_attr( LDHS_Data::format_hs( $hs ) ); ?>" placeholder="6109.10" />
				<p class="description"><?php esc_html_e( 'Used for products in this category that have no HS code of their own.', 'lakesidedigital-hs-code-country-of-origin' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="ldhs_term_origin"><?php esc_html_e( 'Country of origin', 'lakesidedigital-hs-code-country-of-origin' ); ?></label></th>
			<td><?php self::country_select( 'ldhs_term_origin', $origin ); ?></td>
		</tr>
		<?php
	}

	/**
	 * Plain country select.
	 *
	 * @param string $name     Field name and ID.
	 * @param string $selected Selected code.
	 */
	public static function country_select( $name, $selected ) {
		echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" class="wc-enhanced-select" style="min-width:260px">';
		foreach ( self::country_options( __( '— Not set —', 'lakesidedigital-hs-code-country-of-origin' ) ) as $code => $label ) {
			echo '<option value="' . esc_attr( $code ) . '"' . selected( $selected, (string) $code, false ) . '>' . esc_html( html_entity_decode( $label, ENT_QUOTES, 'UTF-8' ) ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Save category fields.
	 *
	 * @param int $term_id Term ID.
	 */
	public static function save_term( $term_id ) {
		if ( ! self::verified() || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in verified().
		$hs     = isset( $_POST['ldhs_term_hs'] ) ? LDHS_Data::sanitize_hs( sanitize_text_field( wp_unslash( $_POST['ldhs_term_hs'] ) ) ) : '';
		$origin = isset( $_POST['ldhs_term_origin'] ) ? LDHS_Data::sanitize_country( sanitize_text_field( wp_unslash( $_POST['ldhs_term_origin'] ) ) ) : '';
		// phpcs:enable
		if ( ! LDHS_Data::is_valid_hs( $hs ) ) {
			$hs = '';
		}
		update_term_meta( $term_id, LDHS_Data::TERM_HS, $hs );
		update_term_meta( $term_id, LDHS_Data::TERM_ORIGIN, $origin );
	}

	/**
	 * Notice after an HS code with the wrong length was discarded.
	 */
	public static function invalid_notice() {
		$key  = 'ldhs_invalid_' . get_current_user_id();
		$name = get_transient( $key );
		if ( false === $name ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-warning is-dismissible"><p>';
		/* translators: %s: product name */
		echo esc_html( sprintf( __( 'The HS code of "%s" was not saved: it needs 6 to 14 digits.', 'lakesidedigital-hs-code-country-of-origin' ), $name ) );
		echo '</p></div>';
	}
}
