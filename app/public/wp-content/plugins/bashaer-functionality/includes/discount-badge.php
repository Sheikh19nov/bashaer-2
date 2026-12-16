<?php
/**
 * Sale discount badge: a whole-percent figure instead of WooCommerce's "Sale!".
 *
 * Simple products use (regular - sale) / regular. Variable products loop every
 * variation, keep the largest figure, and prefix it "Up to". That loop is
 * cached on _bashaer_max_discount so archive pages do not walk variations on
 * every view.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whole-percent discount from a regular and a sale price, or 0 when the
 * numbers cannot produce one.
 *
 * @param mixed $regular Regular price.
 * @param mixed $sale    Sale price.
 * @return int
 */
function bashaer_discount_percent_from_prices( $regular, $sale ) {
	if ( '' === $regular || null === $regular ) {
		return 0;
	}

	if ( '' === $sale || null === $sale ) {
		return 0;
	}

	$regular = (float) $regular;
	$sale    = (float) $sale;

	if ( $regular <= 0 || $regular <= $sale ) {
		return 0;
	}

	return (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
}

/**
 * Discount percent for a simple product or a variation.
 *
 * @param WC_Product $product Product.
 * @return int
 */
function bashaer_product_discount_percent( WC_Product $product ) {
	return bashaer_discount_percent_from_prices( $product->get_regular_price(), $product->get_sale_price() );
}

/**
 * Largest variation discount for a variable product, cached in product meta.
 *
 * @param WC_Product $product Variable product.
 * @return int
 */
function bashaer_variable_max_discount_percent( WC_Product $product ) {
	$cached = $product->get_meta( '_bashaer_max_discount', true, 'edit' );

	if ( is_numeric( $cached ) ) {
		return (int) $cached;
	}

	$max = 0;

	foreach ( $product->get_children() as $variation_id ) {
		$variation = wc_get_product( (int) $variation_id );

		if ( ! $variation instanceof WC_Product ) {
			continue;
		}

		$max = max( $max, bashaer_product_discount_percent( $variation ) );
	}

	$product->update_meta_data( '_bashaer_max_discount', $max );
	$product->save_meta_data();

	return $max;
}

/**
 * Discount to show on a badge, or 0 when there is nothing to advertise.
 *
 * @param WC_Product $product Product.
 * @return array{percent:int,up_to:bool}
 */
function bashaer_sale_discount( WC_Product $product ) {
	if ( $product->is_type( 'variable' ) ) {
		return array(
			'percent' => bashaer_variable_max_discount_percent( $product ),
			'up_to'   => true,
		);
	}

	return array(
		'percent' => bashaer_product_discount_percent( $product ),
		'up_to'   => false,
	);
}

/**
 * Replace WooCommerce's "Sale!" flash with a percent badge.
 *
 * @param string     $html    Default flash HTML.
 * @param WP_Post    $post    Product post.
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_sale_flash( $html, $post, $product ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$discount = bashaer_sale_discount( $product );

	if ( $discount['percent'] < 1 ) {
		return '';
	}

	$label = $discount['up_to']
		? sprintf(
			/* translators: %s: discount as a whole number, e.g. 30. */
			__( 'Up to -%s%%', 'bashaer' ),
			number_format_i18n( $discount['percent'] )
		)
		: sprintf(
			/* translators: %s: discount as a whole number, e.g. 30. */
			__( '-%s%%', 'bashaer' ),
			number_format_i18n( $discount['percent'] )
		);

	return sprintf(
		'<span class="onsale bsh-badge">%s</span>',
		esc_html( $label )
	);
}
add_filter( 'woocommerce_sale_flash', 'bashaer_sale_flash', 10, 3 );

/**
 * Drop the cached max discount so the next view recomputes it.
 *
 * @param WC_Product $product Product that was saved.
 */
function bashaer_clear_max_discount_cache( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$ids = array( $product->get_id() );

	if ( $product->is_type( 'variation' ) ) {
		$ids[] = $product->get_parent_id();
	}

	foreach ( array_filter( array_map( 'absint', $ids ) ) as $id ) {
		$cached_product = wc_get_product( $id );

		if ( ! $cached_product instanceof WC_Product ) {
			continue;
		}

		$cached_product->delete_meta_data( '_bashaer_max_discount' );
		$cached_product->save_meta_data();
	}
}
add_action( 'woocommerce_after_product_object_save', 'bashaer_clear_max_discount_cache' );
