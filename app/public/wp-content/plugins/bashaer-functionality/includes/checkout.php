<?php
/**
 * Checkout fields and the default payment gateway.
 *
 * Classic checkout reads woocommerce_checkout_fields. The checkout block
 * reads the same country locale, plus wcSettings.defaultFields, which
 * checkout-fields.js adjusts for email.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Placeholder billing email so the Store API will place an order when the
 * shopper leaves email blank. Cleared before the order status email fires.
 */
const BASHAER_CHECKOUT_EMAIL_PLACEHOLDER = 'bashaer-no-email@example.invalid';

/**
 * Force the phone field to required for classic checkout and the block.
 *
 * @return string
 */
function bashaer_checkout_phone_field_visibility() {
	return 'required';
}
add_filter( 'option_woocommerce_checkout_phone_field', 'bashaer_checkout_phone_field_visibility' );
add_filter( 'default_option_woocommerce_checkout_phone_field', 'bashaer_checkout_phone_field_visibility' );

/**
 * Shape one address locale: one name field, no postcode, phone required.
 *
 * Keys are written even when a country locale only overrides some fields,
 * so a later country change cannot turn the postcode or last name back on.
 *
 * @param array $fields Address field definitions.
 * @return array
 */
function bashaer_checkout_shape_address_locale( $fields ) {
	if ( ! is_array( $fields ) ) {
		return $fields;
	}

	$fields['first_name'] = array_merge(
		isset( $fields['first_name'] ) && is_array( $fields['first_name'] ) ? $fields['first_name'] : array(),
		array(
			'label'        => __( 'Full name', 'bashaer' ),
			'required'     => true,
			'class'        => array( 'form-row-wide' ),
			'autocomplete' => 'name',
		)
	);

	$fields['last_name'] = array_merge(
		isset( $fields['last_name'] ) && is_array( $fields['last_name'] ) ? $fields['last_name'] : array(),
		array(
			'required' => false,
			'hidden'   => true,
		)
	);

	$fields['postcode'] = array_merge(
		isset( $fields['postcode'] ) && is_array( $fields['postcode'] ) ? $fields['postcode'] : array(),
		array(
			'required' => false,
			'hidden'   => true,
		)
	);

	$fields['phone'] = array_merge(
		isset( $fields['phone'] ) && is_array( $fields['phone'] ) ? $fields['phone'] : array(),
		array(
			'required' => true,
			'hidden'   => false,
		)
	);

	return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'bashaer_checkout_shape_address_locale' );
add_filter( 'woocommerce_get_country_locale_default', 'bashaer_checkout_shape_address_locale' );
add_filter( 'woocommerce_get_country_locale_base', 'bashaer_checkout_shape_address_locale' );

/**
 * Apply the same address rules to every country, so changing country
 * does not bring back a separate last name or a postcode.
 *
 * @param array $locale Country locale map.
 * @return array
 */
function bashaer_checkout_country_locale( $locale ) {
	if ( ! is_array( $locale ) ) {
		return $locale;
	}

	foreach ( $locale as $country => $fields ) {
		if ( ! is_array( $fields ) ) {
			continue;
		}

		$locale[ $country ] = bashaer_checkout_shape_address_locale( $fields );
	}

	return $locale;
}
add_filter( 'woocommerce_get_country_locale', 'bashaer_checkout_country_locale' );

/**
 * Classic checkout: optional email, required phones, one name, no postcode.
 *
 * @param array $fields Checkout fields.
 * @return array
 */
function bashaer_checkout_fields( $fields ) {
	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['required'] = false;
	}

	foreach ( array( 'billing', 'shipping' ) as $type ) {
		$phone_key = $type . '_phone';

		if ( isset( $fields[ $type ][ $phone_key ] ) ) {
			$fields[ $type ][ $phone_key ]['required'] = true;
		}

		$first_key = $type . '_first_name';

		if ( isset( $fields[ $type ][ $first_key ] ) ) {
			$fields[ $type ][ $first_key ]['label']        = __( 'Full name', 'bashaer' );
			$fields[ $type ][ $first_key ]['class']        = array( 'form-row-wide' );
			$fields[ $type ][ $first_key ]['autocomplete'] = 'name';
		}

		unset( $fields[ $type ][ $type . '_last_name' ], $fields[ $type ][ $type . '_postcode' ] );
	}

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'bashaer_checkout_fields' );

/**
 * Render the classic cart and checkout shortcodes.
 *
 * The Cart and Checkout blocks can paint an empty cart while the session
 * still has items, because their Store API hydration does not always land.
 * The shortcode reads that same session, which is what the drawer uses.
 *
 * @param string $content Page content.
 * @return string
 */
function bashaer_classic_cart_checkout_content( $content ) {
	if ( is_admin() || ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
		return $content;
	}

	if ( is_cart() ) {
		return do_shortcode( '[woocommerce_cart]' );
	}

	if ( is_checkout() && ! is_order_received_page() && ! is_wc_endpoint_url( 'order-pay' ) ) {
		return do_shortcode( '[woocommerce_checkout]' );
	}

	return $content;
}
add_filter( 'the_content', 'bashaer_classic_cart_checkout_content', 5 );

/**
 * Cash on delivery is the first gateway, which both checkouts select by default.
 *
 * @param array $gateways Available gateways keyed by id.
 * @return array
 */
function bashaer_checkout_default_gateway( $gateways ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $gateways;
	}

	if ( ! is_array( $gateways ) ) {
		return $gateways;
	}

	// COD can drop out when it is limited to shipping methods that are not the
	// one the customer just chose. The storefront tells them to pay the rider,
	// so cash on delivery stays available and selected.
	if ( ! isset( $gateways['cod'] ) && function_exists( 'WC' ) && WC()->payment_gateways() ) {
		$all = WC()->payment_gateways()->payment_gateways();

		if ( isset( $all['cod'] ) ) {
			$gateways['cod'] = $all['cod'];
		}
	}

	if ( ! isset( $gateways['cod'] ) ) {
		return $gateways;
	}

	$cod = $gateways['cod'];
	unset( $gateways['cod'] );

	return array( 'cod' => $cod ) + $gateways;
}
add_filter( 'woocommerce_available_payment_gateways', 'bashaer_checkout_default_gateway' );

/**
 * Let the Store API accept a blank email, then remove the stand-in before
 * payment so order mail is not sent to it.
 *
 * @param WC_Order $order Order being placed.
 */
function bashaer_checkout_allow_blank_email( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}

	if ( '' !== $order->get_billing_email() ) {
		return;
	}

	$order->update_meta_data( '_bashaer_email_omitted', 'yes' );
	$order->set_billing_email( BASHAER_CHECKOUT_EMAIL_PLACEHOLDER );
}
add_action( 'woocommerce_store_api_checkout_update_order_from_request', 'bashaer_checkout_allow_blank_email' );

/**
 * Remove the stand-in email after the draft is accepted and before payment.
 *
 * The Store API passes the order object. An order id is accepted too.
 *
 * @param int|WC_Order $order_id Order ID or order.
 * @param WC_Order     $order    Order, when the first argument is an ID.
 */
function bashaer_checkout_clear_blank_email( $order_id, $order = null ) {
	if ( ! $order instanceof WC_Order ) {
		$order = wc_get_order( $order_id );
	}

	if ( ! $order instanceof WC_Order || 'yes' !== $order->get_meta( '_bashaer_email_omitted' ) ) {
		return;
	}

	$order->set_billing_email( '' );
	$order->delete_meta_data( '_bashaer_email_omitted' );
	$order->save();
}
add_action( 'woocommerce_store_api_checkout_order_processed', 'bashaer_checkout_clear_blank_email', 1, 1 );

/**
 * Block checkout reads email's required flag from wcSettings, not the locale.
 *
 * The patch has to run on the wc-settings handle, before the checkout
 * block script reads defaultFields.
 */
function bashaer_checkout_enqueue_block_fields() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
		return;
	}

	$path = BASHAER_FUNCTIONALITY_PATH . 'assets/js/checkout-fields.js';

	if ( ! file_exists( $path ) || ! wp_script_is( 'wc-settings', 'registered' ) ) {
		return;
	}

	$config = 'window.bashaerCheckoutFields = ' . wp_json_encode(
		array(
			'fullName' => __( 'Full name', 'bashaer' ),
		)
	) . ';';

	wp_add_inline_script( 'wc-settings', $config . file_get_contents( $path ), 'after' );
}
add_action( 'wp_enqueue_scripts', 'bashaer_checkout_enqueue_block_fields', 20 );

/**
 * Do not assume a state before the customer types an address.
 *
 * "Shipping to Punjab" comes from Default customer location = Shop base address.
 */
function bashaer_checkout_no_default_location() {
	if ( '' === get_option( 'woocommerce_default_customer_address' ) ) {
		return;
	}

	update_option( 'woocommerce_default_customer_address', '' );
}
add_action( 'init', 'bashaer_checkout_no_default_location' );

/**
 * A one-pair listing cannot be ordered twice.
 *
 * @param bool       $sold    Whether WooCommerce already treats it as sold individually.
 * @param WC_Product $product Product.
 * @return bool
 */
function bashaer_sold_individually_when_last_pair( $sold, $product ) {
	if ( $sold || ! $product instanceof WC_Product || ! $product->managing_stock() ) {
		return $sold;
	}

	return 1 === (int) $product->get_stock_quantity();
}
add_filter( 'woocommerce_is_sold_individually', 'bashaer_sold_individually_when_last_pair', 10, 2 );

/**
 * Friendlier required-field copy for the classic checkout.
 *
 * @param string $notice  Default notice.
 * @param string $label   Field label.
 * @param string $key     Field key.
 * @return string
 */
function bashaer_checkout_required_notice( $notice, $label, $key ) {
	$messages = array(
		'billing_first_name'  => __( 'Please enter your full name.', 'bashaer' ),
		'shipping_first_name' => __( 'Please enter the name for delivery.', 'bashaer' ),
		'billing_phone'       => __( 'Please enter a phone number so the rider can call.', 'bashaer' ),
		'shipping_phone'      => __( 'Please enter a phone number for delivery.', 'bashaer' ),
		'billing_address_1'   => __( 'Please enter the street address.', 'bashaer' ),
		'shipping_address_1'  => __( 'Please enter the street address.', 'bashaer' ),
		'billing_city'        => __( 'Please enter the city.', 'bashaer' ),
		'shipping_city'       => __( 'Please enter the city.', 'bashaer' ),
		'billing_state'       => __( 'Please enter the state.', 'bashaer' ),
		'shipping_state'      => __( 'Please enter the state.', 'bashaer' ),
		'billing_country'     => __( 'Please choose a country.', 'bashaer' ),
		'shipping_country'    => __( 'Please choose a country.', 'bashaer' ),
	);

	if ( isset( $messages[ $key ] ) ) {
		return $messages[ $key ];
	}

	return $notice;
}
add_filter( 'woocommerce_checkout_required_field_notice', 'bashaer_checkout_required_notice', 10, 3 );

/**
 * Store API address errors use "%s is required". Make that a sentence.
 *
 * @param string $translated Translated text.
 * @param string $text       Original text.
 * @param string $domain     Text domain.
 * @return string
 */
function bashaer_checkout_required_gettext( $translated, $text, $domain ) {
	if ( 'woocommerce' === $domain && '%s is required' === $text && wp_is_json_request() ) {
		return __( 'Please enter your %s.', 'bashaer' );
	}

	return $translated;
}
add_filter( 'gettext', 'bashaer_checkout_required_gettext', 10, 3 );
