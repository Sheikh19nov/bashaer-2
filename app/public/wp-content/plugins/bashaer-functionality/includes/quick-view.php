<?php
/**
 * Quick view endpoint: rendered product HTML fetched only when asked for.
 *
 * The theme owns the dialog chrome and the content template. This file
 * registers the route, caches the HTML for twelve hours, and flushes that
 * cache when the product is saved.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Transient lifetime for a quick view payload.
 */
const BASHAER_QUICKVIEW_TTL = 12 * HOUR_IN_SECONDS;

/**
 * Meta key that remembers the transient name currently holding this product.
 */
const BASHAER_QUICKVIEW_TRANSIENT_META = '_bashaer_qv_transient';

/**
 * Transient name for a product at a given modified time.
 *
 * @param int $product_id Product ID.
 * @param int $modified   Unix timestamp of the product's modified date.
 * @return string
 */
function bashaer_quickview_transient_key( $product_id, $modified ) {
	return 'bashaer_qv_' . (int) $product_id . '_' . (int) $modified . '_s1';
}

/**
 * Register the quick view route.
 */
function bashaer_register_quickview_route() {
	register_rest_route(
		'bashaer/v1',
		'/quickview/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bashaer_quickview_rest_callback',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array(
					'type'              => 'integer',
					'required'          => true,
					'sanitize_callback' => 'absint',
					'validate_callback' => static function ( $value ) {
						return (int) $value > 0;
					},
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'bashaer_register_quickview_route' );

/**
 * Serve the quick view HTML, from cache when the product has not changed.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bashaer_quickview_rest_callback( WP_REST_Request $request ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return new WP_Error(
			'bashaer_quickview_unavailable',
			__( 'The shop is unavailable.', 'bashaer' ),
			array( 'status' => 503 )
		);
	}

	$product = wc_get_product( (int) $request['id'] );

	if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
		return new WP_Error(
			'bashaer_quickview_not_found',
			__( 'This product is not available.', 'bashaer' ),
			array( 'status' => 404 )
		);
	}

	$modified = $product->get_date_modified() ? $product->get_date_modified()->getTimestamp() : 0;
	$key      = bashaer_quickview_transient_key( $product->get_id(), $modified );
	$html     = get_transient( $key );

	if ( false === $html ) {
		$html = bashaer_render_quickview_html( $product );

		if ( '' === $html ) {
			return new WP_Error(
				'bashaer_quickview_unavailable',
				__( 'This product cannot be previewed.', 'bashaer' ),
				array( 'status' => 501 )
			);
		}

		set_transient( $key, $html, BASHAER_QUICKVIEW_TTL );
		$product->update_meta_data( BASHAER_QUICKVIEW_TRANSIENT_META, $key );
		$product->save_meta_data();
	}

	$response = rest_ensure_response(
		array(
			'html' => $html,
			'url'  => $product->get_permalink(),
		)
	);

	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );

	return $response;
}

/**
 * Render the theme's quick view content template.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_render_quickview_html( WC_Product $product ) {
	$template = locate_template( 'template-parts/quick-view-content.php' );

	if ( ! $template ) {
		return '';
	}

	$post = get_post( $product->get_id() );

	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	$previous_post    = $GLOBALS['post'] ?? null;
	$previous_product = $GLOBALS['product'] ?? null;

	$GLOBALS['post']    = $post;
	$GLOBALS['product'] = $product;
	setup_postdata( $post );

	ob_start();
	include $template;
	$html = (string) ob_get_clean();

	if ( $previous_post instanceof WP_Post ) {
		$GLOBALS['post'] = $previous_post;
		setup_postdata( $previous_post );
	} else {
		wp_reset_postdata();
		unset( $GLOBALS['post'] );
	}

	if ( $previous_product instanceof WC_Product ) {
		$GLOBALS['product'] = $previous_product;
	} else {
		unset( $GLOBALS['product'] );
	}

	return $html;
}

/**
 * Drop the cached quick view HTML for a product (and its parent, for variations).
 *
 * @param WC_Product $product Product that was saved.
 */
function bashaer_clear_quickview_cache( $product ) {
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

		$key = $cached_product->get_meta( BASHAER_QUICKVIEW_TRANSIENT_META, true, 'edit' );

		if ( is_string( $key ) && '' !== $key ) {
			delete_transient( $key );
			$cached_product->delete_meta_data( BASHAER_QUICKVIEW_TRANSIENT_META );
			$cached_product->save_meta_data();
		}
	}
}
add_action( 'woocommerce_after_product_object_save', 'bashaer_clear_quickview_cache' );
