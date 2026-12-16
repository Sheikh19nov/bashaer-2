<?php
/**
 * Buy it now: skip the cart and go to checkout from the single product form.
 *
 * The button itself is theme markup on woocommerce_after_add_to_cart_button.
 * This file decides whether that button may render, empties the cart when
 * asked, and redirects a successful add to checkout.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current request is a Buy it now submit.
 *
 * @return bool
 */
function bashaer_is_buy_now_request() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag on a public add-to-cart POST.
	return isset( $_REQUEST['bashaer_buy_now'] ) && '1' === (string) wp_unslash( $_REQUEST['bashaer_buy_now'] );
}

/**
 * Whether Buy it now should render for a product on the single product page.
 *
 * @param mixed $product Product.
 * @return bool
 */
function bashaer_product_supports_buy_now( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return false;
	}

	if ( $product->is_type( 'external' ) ) {
		return false;
	}

	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return false;
	}

	return (bool) apply_filters( 'bashaer/buy_now_supported', true, $product );
}

/**
 * Whether Buy it now should empty the cart before adding the new item.
 *
 * Default false: silently wiping a cart the customer already filled is hostile.
 *
 * @return bool
 */
function bashaer_buy_now_empties_cart() {
	return (bool) apply_filters( 'bashaer_buy_now_empties_cart', false );
}

/**
 * Empty the cart before the Buy it now item is added, when the option is on.
 *
 * Runs on validation so the new item is not thrown out with the old ones.
 *
 * @param bool  $passed     Whether the add may proceed.
 * @param int   $product_id Product being added.
 * @param mixed $quantity   Quantity.
 * @return bool
 */
function bashaer_buy_now_maybe_empty_cart( $passed, $product_id, $quantity ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( ! $passed || ! bashaer_is_buy_now_request() || ! bashaer_buy_now_empties_cart() ) {
		return $passed;
	}

	if ( function_exists( 'WC' ) && WC()->cart ) {
		WC()->cart->empty_cart();
	}

	return $passed;
}
add_filter( 'woocommerce_add_to_cart_validation', 'bashaer_buy_now_maybe_empty_cart', 5, 3 );

/**
 * Send a successful Buy it now add to checkout.
 *
 * @param string $url     Redirect URL.
 * @param mixed  $product Product that was added.
 * @return string
 */
function bashaer_buy_now_redirect( $url, $product = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( ! bashaer_is_buy_now_request() ) {
		return $url;
	}

	$checkout = wc_get_checkout_url();

	return $checkout ? $checkout : $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'bashaer_buy_now_redirect', 20, 2 );
