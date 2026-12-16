<?php
/**
 * Cart count delivery.
 *
 * The storefront HTML is cached by LiteSpeed, so the cart count can never be
 * printed during a normal page render. It reaches the browser two ways:
 *
 * 1. A read-only REST route the header fetches on DOMContentLoaded.
 * 2. A WooCommerce fragment, so add-to-cart updates the bubble immediately.
 *
 * Both paths render through bashaer_cart_count_markup() so the markup the
 * theme prints and the markup that replaces it cannot drift apart.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Selector the cart count element is addressed by.
 *
 * Doubles as the WooCommerce fragment key, which WooCommerce hands straight to
 * jQuery as a selector.
 */
const BASHAER_CART_COUNT_SELECTOR = '[data-bsh-cart-count]';

/**
 * Current number of items in the visitor's cart.
 *
 * @return int
 */
function bashaer_get_cart_count() {
	if ( ! function_exists( 'WC' ) ) {
		return 0;
	}

	// REST requests do not boot the cart on their own.
	if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}

	if ( null === WC()->cart ) {
		return 0;
	}

	return (int) WC()->cart->get_cart_contents_count();
}

/**
 * Markup for the cart count bubble.
 *
 * The bubble itself is aria-hidden; the adjacent screen reader text carries the
 * meaning. Label templates travel as data attributes so the strings stay
 * translatable on the server and the JS needs no inline localisation blob.
 *
 * @param int $count Item count.
 * @return string
 */
function bashaer_cart_count_markup( $count = 0 ) {
	$count = max( 0, (int) $count );

	$sr_text = '';

	if ( $count > 0 ) {
		$sr_text = sprintf(
			/* translators: %s: number of items in the cart. */
			_n( '%s item in cart', '%s items in cart', $count, 'bashaer' ),
			number_format_i18n( $count )
		);
	} else {
		$sr_text = __( 'Cart is empty', 'bashaer' );
	}

	return sprintf(
		'<span class="bsh-cart-count-wrap" data-bsh-cart-count data-endpoint="%1$s" data-count="%2$d" data-label-one="%3$s" data-label-many="%4$s" data-label-empty="%5$s"><span class="bsh-cart-count"%6$s aria-hidden="true">%7$s</span><span class="screen-reader-text" data-bsh-cart-label>%8$s</span></span>',
		esc_url( rest_url( 'bashaer/v1/cart-count' ) ),
		$count,
		/* translators: %s: number of items in the cart. */
		esc_attr__( '%s item in cart', 'bashaer' ),
		/* translators: %s: number of items in the cart. */
		esc_attr__( '%s items in cart', 'bashaer' ),
		esc_attr__( 'Cart is empty', 'bashaer' ),
		$count > 0 ? '' : ' hidden',
		$count > 0 ? esc_html( number_format_i18n( $count ) ) : '',
		esc_html( $sr_text )
	);
}

/**
 * Register the cart count REST route.
 */
function bashaer_register_cart_count_route() {
	register_rest_route(
		'bashaer/v1',
		'/cart-count',
		array(
			'methods'  => WP_REST_Server::READABLE,
			'callback' => 'bashaer_cart_count_rest_callback',
			/*
			 * Public and deliberately unauthenticated. Guests have carts too, and
			 * a nonce cannot be delivered from LiteSpeed-cached HTML without
			 * either going stale or being shared between visitors. The route is
			 * read-only, changes no state, and returns a single integer the
			 * visitor already knows, scoped to their own session cookie.
			 */
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'bashaer_register_cart_count_route' );

/**
 * Cart count REST response.
 *
 * @return WP_REST_Response
 */
function bashaer_cart_count_rest_callback() {
	$response = rest_ensure_response(
		array(
			'count' => bashaer_get_cart_count(),
		)
	);

	// Never let a proxy or LiteSpeed hold on to one visitor's number.
	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );

	return $response;
}

/**
 * Refresh the bubble from WooCommerce's add-to-cart fragments.
 *
 * @param array $fragments Fragments to refresh via AJAX.
 * @return array
 */
function bashaer_cart_count_fragment( $fragments ) {
	$fragments[ BASHAER_CART_COUNT_SELECTOR ] = bashaer_cart_count_markup( bashaer_get_cart_count() );

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'bashaer_cart_count_fragment' );
