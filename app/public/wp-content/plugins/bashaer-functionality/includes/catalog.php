<?php
/**
 * Search suggestions, mini-cart data, stock alerts and compare-at prices.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register catalog REST routes.
 */
function bashaer_register_catalog_routes() {
	register_rest_route(
		'bashaer/v1',
		'/suggest',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bashaer_suggest_rest',
			'permission_callback' => '__return_true',
			'args'                => array(
				'term' => array(
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);

	register_rest_route(
		'bashaer/v1',
		'/mini-cart',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bashaer_mini_cart_rest',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'bashaer/v1',
		'/saved',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bashaer_saved_rest',
			'permission_callback' => '__return_true',
			'args'                => array(
				'ids' => array(
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);

	register_rest_route(
		'bashaer/v1',
		'/notify-nonce',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bashaer_notify_nonce_rest',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'bashaer/v1',
		'/notify',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'bashaer_notify_rest',
			'permission_callback' => 'bashaer_notify_permission',
			'args'                => array(
				'product_id' => array(
					'type'              => 'integer',
					'required'          => true,
					'sanitize_callback' => 'absint',
				),
				'email'      => array(
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_email',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'bashaer_register_catalog_routes' );

/**
 * Keep a REST response out of LiteSpeed and other caches.
 *
 * @param WP_REST_Response $response Response.
 * @return WP_REST_Response
 */
function bashaer_rest_nocache( WP_REST_Response $response ) {
	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );

	return $response;
}

/**
 * Product search suggestions.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function bashaer_suggest_rest( WP_REST_Request $request ) {
	$term = trim( (string) $request->get_param( 'term' ) );

	if ( strlen( $term ) < 2 ) {
		return rest_ensure_response( array( 'items' => array() ) );
	}

	$products = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => 8,
			's'      => $term,
		)
	);

	return rest_ensure_response(
		array(
			'items' => bashaer_public_product_cards( $products ),
		)
	);
}

/**
 * Cart contents for the slide-out drawer. Scoped to the visitor's session cookie.
 *
 * @return WP_REST_Response
 */
function bashaer_mini_cart_rest() {
	return bashaer_rest_nocache( rest_ensure_response( bashaer_mini_cart_payload() ) );
}

/**
 * Saved-product cards. IDs come from the browser; only published products are returned.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function bashaer_saved_rest( WP_REST_Request $request ) {
	$ids = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'ids' ) ) ) ), 0, 24 );

	if ( ! $ids ) {
		return rest_ensure_response( array( 'items' => array() ) );
	}

	$products = wc_get_products(
		array(
			'status'  => 'publish',
			'include' => $ids,
			'limit'   => count( $ids ),
		)
	);

	return rest_ensure_response(
		array(
			'items' => bashaer_public_product_cards( $products ),
		)
	);
}

/**
 * Price HTML as plain text, with the currency symbol decoded.
 *
 * wc_price() prints &#8360; inside tags. Stripping the tags leaves the entity,
 * which then shows up literally once the drawer escapes it for innerHTML.
 *
 * @param string $html Price markup.
 * @return string
 */
function bashaer_plain_price( $html ) {
	return html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Public card data for a list of products.
 *
 * @param WC_Product[] $products Products.
 * @return array<int, array<string, mixed>>
 */
function bashaer_public_product_cards( $products ) {
	$items = array();

	foreach ( $products as $product ) {
		if ( ! $product instanceof WC_Product ) {
			continue;
		}

		$image = wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_thumbnail' );

		$items[] = array(
			'id'        => $product->get_id(),
			'name'      => $product->get_name(),
			'url'       => $product->get_permalink(),
			'price'     => bashaer_plain_price( $product->get_price_html() ),
			'image'     => $image ? $image : '',
			'inStock'   => $product->is_in_stock(),
		);
	}

	return $items;
}

/**
 * Mini-cart payload from the current session cart.
 *
 * @return array<string, mixed>
 */
function bashaer_mini_cart_payload() {
	if ( function_exists( 'wc_load_cart' ) && ( ! function_exists( 'WC' ) || null === WC()->cart ) ) {
		wc_load_cart();
	}

	$items = array();
	$cart  = function_exists( 'WC' ) ? WC()->cart : null;

	if ( $cart instanceof WC_Cart ) {
		$cart->calculate_totals();

		foreach ( $cart->get_cart() as $key => $item ) {
			$product = isset( $item['data'] ) ? $item['data'] : null;

			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			$image = wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_thumbnail' );
			$meta  = '';

			if ( ! empty( $item['bashaer_swing'] ) && is_array( $item['bashaer_swing'] ) && function_exists( 'bashaer_swing_chair_preview_data_uri' ) ) {
				$swing   = $item['bashaer_swing'];
				$preview = bashaer_swing_chair_preview_data_uri( $swing );

				if ( '' !== $preview ) {
					$image = $preview;
				}

				$meta = sprintf(
					/* translators: 1: model name, 2: wicker color, 3: cushion color, 4: frame color. */
					__( '%1$s · %2$s wicker · %3$s cushion · %4$s frame', 'bashaer' ),
					isset( $swing['model_name'] ) ? (string) $swing['model_name'] : '',
					isset( $swing['wicker_name'] ) ? (string) $swing['wicker_name'] : '',
					isset( $swing['cushion_name'] ) ? (string) $swing['cushion_name'] : '',
					isset( $swing['frame_name'] ) ? (string) $swing['frame_name'] : ''
				);
			}

			$item_view = apply_filters(
				'bashaer/mini_cart_item',
				array(
					'image'        => $image ? (string) $image : '',
					'meta'         => $meta,
					'preview_html' => '',
				),
				$item
			);

			$items[] = array(
				'key'          => (string) $key,
				'name'         => $product->get_name(),
				'qty'          => (int) $item['quantity'],
				'url'          => $product->get_permalink(),
				'price'        => bashaer_plain_price( wc_price( (float) $product->get_price() * (float) $item['quantity'] ) ),
				'image'        => isset( $item_view['image'] ) ? (string) $item_view['image'] : '',
				'meta'         => isset( $item_view['meta'] ) ? (string) $item_view['meta'] : '',
				'preview_html' => isset( $item_view['preview_html'] ) ? (string) $item_view['preview_html'] : '',
			);
		}
	}

	return array(
		'items'    => $items,
		'count'    => function_exists( 'bashaer_get_cart_count' ) ? bashaer_get_cart_count() : 0,
		'subtotal' => $cart instanceof WC_Cart ? bashaer_plain_price( $cart->get_cart_subtotal() ) : '',
		'checkout' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/' ),
		'cart'     => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ),
	);
}

/**
 * Fresh nonce for the notify form. Cached HTML cannot carry one.
 *
 * @return WP_REST_Response
 */
function bashaer_notify_nonce_rest() {
	return bashaer_rest_nocache(
		rest_ensure_response(
			array(
				'nonce' => wp_create_nonce( 'bashaer_notify' ),
			)
		)
	);
}

/**
 * Nonce check for a stock-alert signup.
 *
 * @param WP_REST_Request $request Request.
 * @return bool
 */
function bashaer_notify_permission( WP_REST_Request $request ) {
	$nonce = (string) $request->get_param( 'nonce' );

	if ( '' === $nonce ) {
		$nonce = (string) $request->get_header( 'X-WP-Nonce' );
	}

	return (bool) wp_verify_nonce( $nonce, 'bashaer_notify' );
}

/**
 * Store an email against an out-of-stock product.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bashaer_notify_rest( WP_REST_Request $request ) {
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
	$key  = 'bashaer_notify_' . md5( $ip );
	$hits = (int) get_transient( $key );

	if ( $hits >= 10 ) {
		return new WP_Error( 'bashaer_notify_limit', __( 'Too many requests. Try again in an hour.', 'bashaer' ), array( 'status' => 429 ) );
	}

	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

	$email   = sanitize_email( (string) $request->get_param( 'email' ) );
	$product = wc_get_product( (int) $request->get_param( 'product_id' ) );

	if ( ! is_email( $email ) || ! $product instanceof WC_Product || 'publish' !== $product->get_status() ) {
		return new WP_Error( 'bashaer_notify_invalid', __( 'Enter a valid email for this product.', 'bashaer' ), array( 'status' => 400 ) );
	}

	if ( $product->is_in_stock() ) {
		return new WP_Error( 'bashaer_notify_instock', __( 'This pair is already in stock.', 'bashaer' ), array( 'status' => 400 ) );
	}

	$stored = get_post_meta( $product->get_id(), '_bashaer_notify_emails', true );
	$list   = is_array( $stored ) ? $stored : array();
	$list[] = $email;
	$list   = array_slice( array_values( array_unique( array_filter( $list, 'is_email' ) ) ), 0, 200 );

	update_post_meta( $product->get_id(), '_bashaer_notify_emails', $list );

	return bashaer_rest_nocache(
		rest_ensure_response(
			array(
				'ok' => true,
			)
		)
	);
}

/**
 * Email everyone who asked to be told when a pair is back.
 *
 * @param int        $product_id Product ID.
 * @param string     $status     New stock status.
 * @param WC_Product $product    Product.
 */
function bashaer_notify_restock( $product_id, $status, $product ) {
	if ( 'instock' !== $status || ! $product instanceof WC_Product ) {
		return;
	}

	$stored = get_post_meta( (int) $product_id, '_bashaer_notify_emails', true );

	if ( ! is_array( $stored ) || ! $stored ) {
		return;
	}

	delete_post_meta( (int) $product_id, '_bashaer_notify_emails' );

	$url = $product->get_permalink();

	foreach ( $stored as $email ) {
		$email = sanitize_email( (string) $email );

		if ( ! is_email( $email ) ) {
			continue;
		}

		wp_mail(
			$email,
			sprintf(
				/* translators: %s: product name. */
				__( '%s is back at bashaer.pk', 'bashaer' ),
				$product->get_name()
			),
			sprintf(
				/* translators: 1: product name, 2: product URL. */
				__( "%1\$s is back in stock.\n\n%2\$s\n", 'bashaer' ),
				$product->get_name(),
				$url
			)
		);
	}
}
add_action( 'woocommerce_product_set_stock_status', 'bashaer_notify_restock', 10, 3 );

/**
 * Compare-at price field on the product pricing panel.
 */
function bashaer_compare_at_field() {
	woocommerce_wp_text_input(
		array(
			'id'          => '_bashaer_compare_at',
			'label'       => __( 'Compare-at price (Rs)', 'bashaer' ),
			'data_type'   => 'price',
			'desc_tip'    => true,
			'description' => __( 'Crossed out above the selling price when it is higher. Use this for the original brand price.', 'bashaer' ),
		)
	);
}
add_action( 'woocommerce_product_options_pricing', 'bashaer_compare_at_field' );

/**
 * Save the compare-at price. WooCommerce has already checked the product nonce.
 *
 * @param WC_Product $product Product being saved.
 */
function bashaer_save_compare_at( $product ) {
	if ( ! $product instanceof WC_Product || ! isset( $_POST['_bashaer_compare_at'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	$raw = wc_format_decimal( wc_clean( wp_unslash( $_POST['_bashaer_compare_at'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( '' === $raw ) {
		$product->delete_meta_data( '_bashaer_compare_at' );
		return;
	}

	$product->update_meta_data( '_bashaer_compare_at', $raw );
}
add_action( 'woocommerce_admin_process_product_object', 'bashaer_save_compare_at' );

/**
 * Show the compare-at price crossed out when the product is not already on sale.
 *
 * @param string     $html    Price HTML.
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_compare_at_price_html( $html, $product ) {
	if ( ! $product instanceof WC_Product || $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) || $product->is_on_sale() ) {
		return $html;
	}

	$compare = $product->get_meta( '_bashaer_compare_at' );
	$price   = $product->get_price();

	if ( '' === $compare || '' === $price || (float) $compare <= (float) $price ) {
		return $html;
	}

	return wc_format_sale_price( $compare, $price ) . $product->get_price_suffix();
}
add_filter( 'woocommerce_get_price_html', 'bashaer_compare_at_price_html', 20, 2 );

/**
 * Archive add-to-cart buttons use WooCommerce's AJAX handler so the page does not reload.
 *
 * @param array $args Button args.
 * @return array
 */
function bashaer_loop_ajax_add_to_cart( $args ) {
	$class = isset( $args['class'] ) ? (string) $args['class'] : '';

	if ( ! str_contains( $class, 'ajax_add_to_cart' ) ) {
		$args['class'] = trim( $class . ' ajax_add_to_cart' );
	}

	return $args;
}
add_filter( 'woocommerce_loop_add_to_cart_args', 'bashaer_loop_ajax_add_to_cart' );

/**
 * Apply a brand-tag chip on the shop and category queries.
 *
 * @param WP_Query $query Product query.
 */
function bashaer_filter_brand_query( $query ) {
	if ( ! $query instanceof WP_Query ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue filter.
	$raw = isset( $_GET['bsh_brand'] ) ? wc_clean( wp_unslash( $_GET['bsh_brand'] ) ) : '';

	if ( is_array( $raw ) || '' === $raw ) {
		return;
	}

	$slugs  = function_exists( 'bashaer_brand_tag_slugs' ) ? bashaer_brand_tag_slugs() : array();
	$chosen = array_values( array_intersect( $slugs, array_filter( array_map( 'sanitize_title', explode( ',', (string) $raw ) ) ) ) );

	if ( ! $chosen ) {
		return;
	}

	$tax   = (array) $query->get( 'tax_query' );
	$tax[] = array(
		'taxonomy' => 'product_tag',
		'field'    => 'slug',
		'terms'    => $chosen,
		'operator' => 'IN',
	);

	$query->set( 'tax_query', $tax );
}
add_action( 'woocommerce_product_query', 'bashaer_filter_brand_query' );
