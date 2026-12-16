<?php
/**
 * WooCommerce compatibility file.
 *
 * Theme support and stylesheet handling live in functions.php. This file holds
 * only markup-level integration: wrappers, body classes and cart fragments.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add 'woocommerce-active' class to the body tag.
 *
 * @param  array $classes CSS classes applied to the body tag.
 * @return array $classes modified to include 'woocommerce-active' class.
 */
function bashaer_woocommerce_active_body_class( $classes ) {
	$classes[] = 'woocommerce-active';

	if ( function_exists( 'bashaer_is_brand_archive' ) && bashaer_is_brand_archive() ) {
		$classes[] = 'bsh-brand-archive';
	}

	return $classes;
}
add_filter( 'body_class', 'bashaer_woocommerce_active_body_class' );

/**
 * Related Products Args.
 *
 * @param array $args related products args.
 * @return array $args related products args.
 */
function bashaer_woocommerce_related_products_args( $args ) {
	$defaults = array(
		'posts_per_page' => 8,
		'columns'        => 2,
	);

	$args = wp_parse_args( $defaults, $args );

	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'bashaer_woocommerce_related_products_args' );

/**
 * Remove default WooCommerce wrapper.
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

if ( ! function_exists( 'bashaer_woocommerce_wrapper_before' ) ) {
	/**
	 * Before Content.
	 *
	 * Wraps all WooCommerce content in wrappers which match the theme markup.
	 *
	 * @return void
	 */
	function bashaer_woocommerce_wrapper_before() {
		?>
			<main id="primary" class="site-main">
		<?php
	}
}
add_action( 'woocommerce_before_main_content', 'bashaer_woocommerce_wrapper_before' );

if ( ! function_exists( 'bashaer_woocommerce_wrapper_after' ) ) {
	/**
	 * After Content.
	 *
	 * Closes the wrapping divs.
	 *
	 * @return void
	 */
	function bashaer_woocommerce_wrapper_after() {
		?>
			</main><!-- #main -->
		<?php
	}
}
add_action( 'woocommerce_after_main_content', 'bashaer_woocommerce_wrapper_after' );

/*
 * The listing is a full-width grid. The default shop sidebar hook stays in
 * archive-product.php; nothing is registered to it.
 */
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/*
 * The header cart count is deliberately not handled here. It is owned by the
 * bashaer-functionality plugin, which serves it over REST and through
 * woocommerce_add_to_cart_fragments so nothing visitor-specific is ever printed
 * into LiteSpeed-cached HTML.
 */

/**
 * Prefer the theme's PHP catalog templates over WooCommerce's block ones.
 *
 * WooCommerce 8+ registers archive-product as a block template even for
 * classic themes, which means woocommerce/archive-product.php never loads.
 *
 * @param bool   $has_template Whether a block template exists.
 * @param string $template_name Template slug.
 * @return bool
 */
function bashaer_use_classic_catalog_templates( $has_template, $template_name = '' ) {
	$classic = array(
		'archive-product',
		'single-product',
		'taxonomy-product_cat',
		'taxonomy-product_tag',
		'taxonomy-product_attribute',
		'taxonomy-product_brand',
		'product-search-results',
	);

	if ( in_array( (string) $template_name, $classic, true ) ) {
		return false;
	}

	return $has_template;
}
add_filter( 'woocommerce_has_block_template', 'bashaer_use_classic_catalog_templates', 100, 2 );

/**
 * Product search is not the shop page, so WooCommerce will not pick
 * archive-product.php on its own. Point it there so the listing, sort and
 * load more stay the same as the rest of the catalogue.
 *
 * @param string $template Template path.
 * @return string
 */
function bashaer_product_search_template( $template ) {
	if ( ! is_search() || 'product' !== get_query_var( 'post_type' ) ) {
		return $template;
	}

	$archive = locate_template( array( 'woocommerce/archive-product.php' ) );

	return $archive ? $archive : $template;
}
add_filter( 'template_include', 'bashaer_product_search_template', 20 );

/**
 * Product listing: archive header, product card, sorting and load more.
 */
require get_template_directory() . '/inc/woocommerce-loop.php';

/**
 * Single product: Buy it now button, quick view chrome.
 */
require get_template_directory() . '/inc/woocommerce-product.php';

/**
 * Cart, then details, then payment.
 */
function bashaer_checkout_steps() {
	/* CartFlows steps print their own progress bar and skip the theme stylesheet. */
	if ( ! function_exists( 'is_cart' ) || 'cartflows_step' === get_post_type() ) {
		return;
	}

	$current = is_checkout() ? 2 : 1;
	$steps   = array(
		1 => __( 'Cart', 'bashaer' ),
		2 => __( 'Info', 'bashaer' ),
		3 => __( 'Payment', 'bashaer' ),
	);

	echo '<ol class="bsh-steps">';

	foreach ( $steps as $index => $label ) {
		$class = 'bsh-step';

		if ( $index < $current || ( is_checkout() && 3 === $index ) ) {
			$class .= ' is-done';
		}

		if ( $index === $current || ( is_checkout() && 3 === $index ) ) {
			$class .= ' is-current';
		}

		echo '<li class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</li>';
	}

	echo '</ol>';
}

/**
 * What the rider collects, plus the promises next to Place order.
 */
function bashaer_checkout_cod_note() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}

	echo '<p class="bsh-cod-note">';
	echo esc_html__( 'Pay', 'bashaer' ) . ' ';
	echo wp_kses_post( WC()->cart->get_total() );
	echo ' ' . esc_html__( 'to the rider on delivery.', 'bashaer' );
	echo '</p>';
	echo '<ul class="bsh-pay-trust">';
	echo '<li>' . esc_html__( 'Cash on delivery', 'bashaer' ) . '</li>';
	echo '<li>' . esc_html__( '2–3 business days in Rawalpindi & Islamabad, 3–5 business days nationwide', 'bashaer' ) . '</li>';
	echo '<li>' . esc_html__( '7-day size swap', 'bashaer' ) . '</li>';
	echo '</ul>';
}

/**
 * Steps above the cart and checkout, for the shortcode and the blocks.
 *
 * @param string $html  Block HTML.
 * @param array  $block Block data.
 * @return string
 */
function bashaer_checkout_block_chrome( $html, $block ) {
	if ( ! is_array( $block ) || empty( $block['blockName'] ) ) {
		return $html;
	}

	if ( in_array( $block['blockName'], array( 'woocommerce/cart', 'woocommerce/checkout' ), true ) ) {
		ob_start();
		bashaer_checkout_steps();
		return (string) ob_get_clean() . $html;
	}

	if ( 'woocommerce/checkout-actions-block' === $block['blockName'] ) {
		ob_start();
		bashaer_checkout_cod_note();
		return $html . (string) ob_get_clean();
	}

	return $html;
}
add_filter( 'render_block', 'bashaer_checkout_block_chrome', 10, 2 );
add_action( 'woocommerce_before_cart', 'bashaer_checkout_steps' );
add_action( 'woocommerce_before_checkout_form', 'bashaer_checkout_steps' );
add_action( 'woocommerce_review_order_before_submit', 'bashaer_checkout_cod_note' );

/**
 * Drop a broken header image stored in the bank-transfer instructions.
 *
 * The thank-you page prints those instructions as HTML. An <img alt="logo">
 * whose file is missing shows the browser's broken-image icon.
 *
 * @param mixed $value BACS gateway settings.
 * @return mixed
 */
function bashaer_bacs_strip_broken_logo( $value ) {
	if ( ! is_array( $value ) || empty( $value['instructions'] ) || ! is_string( $value['instructions'] ) ) {
		return $value;
	}

	$value['instructions'] = preg_replace(
		'/<img\b[^>]*\balt=(["\'])logo\1[^>]*>/i',
		'',
		$value['instructions']
	);

	return $value;
}
add_filter( 'option_woocommerce_bacs_settings', 'bashaer_bacs_strip_broken_logo' );
