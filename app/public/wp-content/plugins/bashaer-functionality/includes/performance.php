<?php
/**
 * Image sizes and WooCommerce script scope.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * The three sizes the storefront prints. Theme may also register these names.
 */
function bashaer_plugin_register_image_sizes() {
	add_image_size( 'bashaer_card', 600, 600, true );
	add_image_size( 'bashaer_gallery', 1200, 1200, true );
}
add_action( 'after_setup_theme', 'bashaer_plugin_register_image_sizes' );

/**
 * Pages where a visitor can add to the cart.
 *
 * @return bool
 */
function bashaer_plugin_has_cart_interaction() {
	if ( is_admin() || ! function_exists( 'is_product' ) ) {
		return false;
	}

	if ( is_product() || is_cart() ) {
		return true;
	}

	if ( function_exists( 'bashaer_is_product_archive' ) ) {
		return bashaer_is_product_archive();
	}

	return is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) );
}

/**
 * Shop, product, cart, checkout and account screens.
 *
 * @return bool
 */
function bashaer_plugin_is_woocommerce_surface() {
	if ( is_admin() || ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}

	return is_woocommerce() || is_cart() || is_checkout() || is_account_page();
}

/**
 * Drop WooCommerce scripts this request cannot use.
 *
 * Cart fragments stay off. The header count and drawer use their own endpoints.
 * Theme may dequeue the same handles; a second dequeue is a no-op.
 */
function bashaer_plugin_dequeue_unused_scripts() {
	if ( is_admin() ) {
		return;
	}

	wp_dequeue_script( 'wc-cart-fragments' );
	wp_deregister_script( 'wc-cart-fragments' );

	if ( ! bashaer_plugin_has_cart_interaction() ) {
		wp_dequeue_script( 'wc-add-to-cart' );
	}

	if ( bashaer_plugin_is_woocommerce_surface() ) {
		return;
	}

	$woo = array(
		'woocommerce',
		'wc-jquery-blockui',
		'jquery-blockui',
		'js-cookie',
		'wc-add-to-cart',
		'wc-cart-fragments',
		'wc-cart',
		'wc-checkout',
		'wc-single-product',
		'wc-add-to-cart-variation',
		'wc-password-strength-meter',
		'wc-country-select',
		'wc-address-i18n',
		'selectWoo',
		'sourcebuster-js',
		'wc-order-attribution',
		'zoom',
		'flexslider',
		'photoswipe',
		'photoswipe-ui-default',
	);

	foreach ( $woo as $handle ) {
		wp_dequeue_script( $handle );
		wp_dequeue_style( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'bashaer_plugin_dequeue_unused_scripts', 100 );
