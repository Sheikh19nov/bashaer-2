<?php
/**
 * Product listing endpoint behind the archive's load more button.
 *
 * The theme hands us the archive's own query vars, base64 encoded, so a
 * category archive, a search result and a sorted view all keep paging through
 * the products they were already showing. A fresh generic product query would
 * silently drop whatever the visitor had filtered to.
 *
 * None of that payload is trusted. Every key is checked against an allowlist,
 * every clause is rebuilt from sanitised parts, and the visibility rules are
 * regenerated here so no tampering can surface a hidden, private or
 * out-of-stock product.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Products shown per page on product archives and per load more request.
 *
 * High enough that a category archive lists every product in that category
 * in one pass. Load more remains for a catalogue that grows past the ceiling.
 */
const BASHAER_PRODUCTS_PER_PAGE = 240;

/**
 * Hard ceiling on posts_per_page, whatever the request asks for.
 */
const BASHAER_PRODUCTS_PER_PAGE_MAX = 240;

/**
 * Longest accepted query payload, in bytes.
 */
const BASHAER_PRODUCTS_QUERY_MAX_BYTES = 8192;

/**
 * Products per page for product archives.
 *
 * @return int
 */
function bashaer_products_per_page() {
	$per_page = (int) apply_filters( 'bashaer/products_per_page', BASHAER_PRODUCTS_PER_PAGE );

	return min( BASHAER_PRODUCTS_PER_PAGE_MAX, max( 1, $per_page ) );
}

/**
 * Apply the archive page size to WooCommerce's loop.
 *
 * @return int
 */
function bashaer_loop_shop_per_page() {
	return bashaer_products_per_page();
}
add_filter( 'loop_shop_per_page', 'bashaer_loop_shop_per_page', 1000 );

/**
 * Keep a product archive on one page until it passes the catalogue ceiling.
 *
 * WooCommerce applies loop_shop_per_page inside its own pre_get_posts callback.
 * A later callback wins if a theme or another plugin sets 12 after that.
 *
 * @param WP_Query $query Query being prepared.
 */
function bashaer_force_catalog_page_size( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
		return;
	}

	$post_type = $query->get( 'post_type' );
	$is_product_search = $query->is_search() && (
		'product' === $post_type
		|| ( is_array( $post_type ) && in_array( 'product', $post_type, true ) )
	);

	if ( ! $is_product_search && ! $query->is_post_type_archive( 'product' ) && ! $query->is_tax( get_object_taxonomies( 'product' ) ) ) {
		return;
	}

	$query->set( 'posts_per_page', bashaer_products_per_page() );
}
add_action( 'pre_get_posts', 'bashaer_force_catalog_page_size', 999 );

/**
 * Query vars the endpoint will read. Everything else in the payload is dropped.
 *
 * @return string[]
 */
function bashaer_allowed_product_query_vars() {
	return array( 'post_type', 'tax_query', 's', 'orderby', 'order', 'meta_query', 'posts_per_page' );
}

/**
 * Meta keys a client may order or filter by.
 *
 * Restricted to WooCommerce's own catalog meta. Without this an arbitrary
 * meta_query would turn the endpoint into an oracle for private post meta.
 *
 * @return string[]
 */
function bashaer_allowed_product_meta_keys() {
	return (array) apply_filters(
		'bashaer/products_meta_key_allowlist',
		array(
			'_price',
			'_regular_price',
			'_sale_price',
			'_stock_status',
			'_sku',
			'_featured',
			'total_sales',
			'_wc_average_rating',
			'_wc_review_count',
		)
	);
}

/**
 * Register the product listing route.
 */
function bashaer_register_products_route() {
	register_rest_route(
		'bashaer/v1',
		'/products',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'bashaer_products_rest_callback',
			'permission_callback' => 'bashaer_products_rest_permission',
			'args'                => array(
				'page'  => array(
					'type'              => 'integer',
					'default'           => 1,
					'sanitize_callback' => 'absint',
					'validate_callback' => 'bashaer_validate_products_page',
				),
				'query' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'bashaer_sanitize_products_query_payload',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'bashaer_register_products_route' );

/**
 * Reject an obviously out of range page number.
 *
 * @param mixed $value Page number.
 * @return bool
 */
function bashaer_validate_products_page( $value ) {
	$page = (int) $value;

	return $page >= 1 && $page <= 1000;
}

/**
 * Keep the query payload to base64 characters and a sane length.
 *
 * @param mixed $value Raw payload.
 * @return string
 */
function bashaer_sanitize_products_query_payload( $value ) {
	if ( ! is_string( $value ) || strlen( $value ) > BASHAER_PRODUCTS_QUERY_MAX_BYTES ) {
		return '';
	}

	return preg_replace( '#[^A-Za-z0-9+/=]#', '', $value );
}

/**
 * Permission check.
 *
 * The catalog is public, so the route is readable by anyone. WordPress already
 * rejects a cookie-authenticated request carrying a bad X-WP-Nonce before this
 * runs; this repeats the check so a stale nonce fails with a message the front
 * end can act on rather than a generic cookie error.
 *
 * @param WP_REST_Request $request Request.
 * @return true|WP_Error
 */
function bashaer_products_rest_permission( WP_REST_Request $request ) {
	$nonce = $request->get_header( 'x_wp_nonce' );

	if ( is_string( $nonce ) && '' !== $nonce && ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error(
			'bashaer_products_invalid_nonce',
			__( 'This page has been open for a while. Reload it and try again.', 'bashaer' ),
			array( 'status' => 403 )
		);
	}

	return true;
}

/**
 * Decode the base64 JSON query payload.
 *
 * @param string $payload Base64 encoded JSON.
 * @return array
 */
function bashaer_decode_products_query( $payload ) {
	if ( '' === $payload ) {
		return array();
	}

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Transport encoding for a JSON payload, validated below.
	$json = base64_decode( $payload, true );

	if ( false === $json || strlen( $json ) > BASHAER_PRODUCTS_QUERY_MAX_BYTES ) {
		return array();
	}

	$vars = json_decode( $json, true );

	return is_array( $vars ) ? $vars : array();
}

/**
 * Normalise a catalog sort key into an orderby and an order.
 *
 * The order is deliberately left empty when the client did not ask for one, so
 * WooCommerce can apply its own default per sort key: newest means DESC, price
 * means ASC, and so on.
 *
 * @param mixed $orderby Requested sort key, e.g. price-desc.
 * @param mixed $order   Requested direction.
 * @return array{0:string,1:string}
 */
function bashaer_normalise_products_ordering( $orderby, $order ) {
	$orderby = is_string( $orderby ) ? strtolower( trim( $orderby ) ) : '';
	$order   = is_string( $order ) ? strtoupper( trim( $order ) ) : '';

	if ( str_contains( $orderby, '-' ) ) {
		$parts   = explode( '-', $orderby, 2 );
		$orderby = $parts[0];
		$order   = strtoupper( $parts[1] );
	}

	$allowed_orderby = array( 'menu_order', 'popularity', 'rating', 'date', 'modified', 'price', 'title', 'id', 'relevance' );

	if ( '' === $orderby || ! in_array( $orderby, $allowed_orderby, true ) ) {
		$orderby = 'date';
	}

	if ( 'date' === $orderby && '' === $order ) {
		$order = 'DESC';
	}

	if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
		$order = '';
	}

	return array( $orderby, $order );
}

/**
 * Rebuild a tax query from sanitised parts.
 *
 * Nested clauses are not accepted, and product_visibility is stripped: the
 * visibility rules are added server side in bashaer_products_tax_query().
 *
 * @param mixed $raw Tax query from the payload.
 * @return array
 */
function bashaer_sanitize_products_tax_query( $raw ) {
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$taxonomies = get_object_taxonomies( 'product' );
	$fields     = array( 'term_id', 'slug', 'term_taxonomy_id' );
	$operators  = array( 'IN', 'NOT IN', 'AND', 'EXISTS', 'NOT EXISTS' );
	$clean      = array();

	foreach ( $raw as $key => $clause ) {
		if ( 'relation' === $key ) {
			$clean['relation'] = ( is_string( $clause ) && 'OR' === strtoupper( $clause ) ) ? 'OR' : 'AND';
			continue;
		}

		if ( ! is_array( $clause ) || empty( $clause['taxonomy'] ) || ! is_string( $clause['taxonomy'] ) ) {
			continue;
		}

		$taxonomy = sanitize_key( $clause['taxonomy'] );

		if ( 'product_visibility' === $taxonomy || ! in_array( $taxonomy, $taxonomies, true ) ) {
			continue;
		}

		$field = isset( $clause['field'] ) && in_array( $clause['field'], $fields, true ) ? $clause['field'] : 'term_id';

		$terms = isset( $clause['terms'] ) ? (array) $clause['terms'] : array();
		$terms = 'slug' === $field
			? array_map( 'sanitize_title', array_map( 'strval', $terms ) )
			: array_map( 'absint', $terms );
		$terms = array_values( array_filter( $terms ) );

		$operator = isset( $clause['operator'] ) && is_string( $clause['operator'] ) ? strtoupper( $clause['operator'] ) : 'IN';

		if ( ! in_array( $operator, $operators, true ) ) {
			$operator = 'IN';
		}

		if ( empty( $terms ) && ! in_array( $operator, array( 'EXISTS', 'NOT EXISTS' ), true ) ) {
			continue;
		}

		$clean[] = array(
			'taxonomy'         => $taxonomy,
			'field'            => $field,
			'terms'            => $terms,
			'operator'         => $operator,
			'include_children' => ! isset( $clause['include_children'] ) || (bool) $clause['include_children'],
		);
	}

	return $clean;
}

/**
 * The tax query the endpoint will actually run.
 *
 * @param mixed $raw       Tax query from the payload.
 * @param bool  $is_search Whether this page is a search result.
 * @return array
 */
function bashaer_products_tax_query( $raw, $is_search ) {
	$tax_query = bashaer_sanitize_products_tax_query( $raw );

	// Mirrors WC_Query::get_tax_query(), rebuilt here so the payload cannot skip it.
	$visibility = wc_get_product_visibility_term_ids();
	$exclude    = array( $is_search ? $visibility['exclude-from-search'] : $visibility['exclude-from-catalog'] );

	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$exclude[] = $visibility['outofstock'];
	}

	$exclude = array_values( array_filter( array_map( 'absint', $exclude ) ) );

	if ( ! empty( $exclude ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => $exclude,
			'operator' => 'NOT IN',
		);
	}

	return $tax_query;
}

/**
 * Rebuild a meta query from sanitised parts, dropping any key not allowlisted.
 *
 * @param mixed $raw Meta query from the payload.
 * @return array
 */
function bashaer_sanitize_products_meta_query( $raw ) {
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$allowed_keys = bashaer_allowed_product_meta_keys();
	$compares     = array( '=', '!=', '>', '>=', '<', '<=', 'IN', 'NOT IN', 'BETWEEN', 'NOT BETWEEN', 'EXISTS', 'NOT EXISTS' );
	$types        = array( 'NUMERIC', 'DECIMAL', 'CHAR', 'BINARY', 'DATE', 'DATETIME', 'SIGNED', 'UNSIGNED', 'TIME' );
	$clean        = array();

	foreach ( $raw as $key => $clause ) {
		if ( 'relation' === $key ) {
			$clean['relation'] = ( is_string( $clause ) && 'OR' === strtoupper( $clause ) ) ? 'OR' : 'AND';
			continue;
		}

		if ( ! is_array( $clause ) || empty( $clause['key'] ) || ! is_string( $clause['key'] ) ) {
			continue;
		}

		if ( ! in_array( $clause['key'], $allowed_keys, true ) ) {
			continue;
		}

		$compare = isset( $clause['compare'] ) && is_string( $clause['compare'] ) ? strtoupper( $clause['compare'] ) : '=';

		if ( ! in_array( $compare, $compares, true ) ) {
			$compare = '=';
		}

		$entry = array(
			'key'     => $clause['key'],
			'compare' => $compare,
		);

		if ( isset( $clause['type'] ) && is_string( $clause['type'] ) && in_array( strtoupper( $clause['type'] ), $types, true ) ) {
			$entry['type'] = strtoupper( $clause['type'] );
		}

		if ( ! in_array( $compare, array( 'EXISTS', 'NOT EXISTS' ), true ) ) {
			if ( ! isset( $clause['value'] ) ) {
				continue;
			}

			$entry['value'] = is_array( $clause['value'] )
				? array_map( 'sanitize_text_field', array_map( 'strval', $clause['value'] ) )
				: sanitize_text_field( (string) $clause['value'] );
		}

		$clean[] = $entry;
	}

	return $clean;
}

/**
 * Build the WP_Query arguments for a load more request.
 *
 * @param array $vars Decoded payload.
 * @param int   $page Page to fetch.
 * @return array
 */
function bashaer_build_products_query_args( array $vars, $page ) {
	$vars = array_intersect_key( $vars, array_flip( bashaer_allowed_product_query_vars() ) );

	$per_page = isset( $vars['posts_per_page'] ) ? (int) $vars['posts_per_page'] : bashaer_products_per_page();
	$per_page = min( BASHAER_PRODUCTS_PER_PAGE_MAX, max( 1, $per_page ) );

	$search = isset( $vars['s'] ) && is_string( $vars['s'] ) ? sanitize_text_field( $vars['s'] ) : '';

	list( $orderby, $order ) = bashaer_normalise_products_ordering(
		$vars['orderby'] ?? '',
		$vars['order'] ?? ''
	);

	// Relevance has nothing to sort on without search terms.
	if ( 'relevance' === $orderby && '' === $search ) {
		$orderby = 'date';
		$order   = 'DESC';
	}

	$args = array(
		// post_type is allowlisted but pinned: this endpoint serves products only.
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'paged'               => $page,
		'posts_per_page'      => $per_page,
		'tax_query'           => bashaer_products_tax_query( $vars['tax_query'] ?? array(), '' !== $search ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- The archive this mirrors runs the same clauses.
		'meta_query'          => bashaer_sanitize_products_meta_query( $vars['meta_query'] ?? array() ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The archive this mirrors runs the same clauses.
		'wc_query'            => 'product_query',
	);

	if ( '' !== $search ) {
		$args['s'] = $search;
	}

	return array( $args, $orderby, $order, $per_page );
}

/**
 * Render a page of product cards.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function bashaer_products_rest_callback( WP_REST_Request $request ) {
	if ( ! function_exists( 'WC' ) || ! function_exists( 'wc_get_template_part' ) ) {
		return new WP_Error(
			'bashaer_products_unavailable',
			__( 'The shop is unavailable.', 'bashaer' ),
			array( 'status' => 503 )
		);
	}

	$page = max( 1, (int) $request->get_param( 'page' ) );
	$vars = bashaer_decode_products_query( (string) $request->get_param( 'query' ) );

	list( $args, $orderby, $order, $per_page ) = bashaer_build_products_query_args( $vars, $page );

	/*
	 * WooCommerce owns catalog ordering: price and popularity are posts_clauses
	 * filters, not orderby strings, so they are added here and taken off again
	 * once the query has run.
	 */
	$ordering        = WC()->query->get_catalog_ordering_args( $orderby, $order );
	$args['orderby'] = $ordering['orderby'];
	$args['order']   = $ordering['order'];

	if ( ! empty( $ordering['meta_key'] ) ) {
		$args['meta_key'] = $ordering['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce's own catalog ordering key.
	}

	$args = (array) apply_filters( 'bashaer/products_query_args', $args, $request );

	$query = new WP_Query( $args );

	WC()->query->remove_ordering_args();

	$html = '';

	if ( $query->have_posts() ) {
		wc_setup_loop(
			array(
				'name'         => '',
				'is_shortcode' => false,
				'is_paginated' => true,
				'is_search'    => ! empty( $args['s'] ),
				'is_filtered'  => false,
				'total'        => (int) $query->found_posts,
				'total_pages'  => (int) $query->max_num_pages,
				'per_page'     => $per_page,
				'current_page' => $page,
				'columns'      => wc_get_default_products_per_row(),
				'loop'         => ( $page - 1 ) * $per_page,
			)
		);

		ob_start();

		while ( $query->have_posts() ) {
			$query->the_post();

			/** This hook is documented in woocommerce/templates/archive-product.php */
			do_action( 'woocommerce_shop_loop' );

			wc_get_template_part( 'content', 'product' );
		}

		$html = (string) ob_get_clean();

		wp_reset_postdata();
		wc_reset_loop();
	}

	$has_more = $page < (int) $query->max_num_pages;

	$response = rest_ensure_response(
		array(
			'html'      => $html,
			'has_more'  => $has_more,
			'next_page' => $has_more ? $page + 1 : 0,
			'total'     => (int) $query->found_posts,
		)
	);

	/*
	 * Prices can differ per customer role, so this response is never safe for
	 * LiteSpeed or any proxy in front of it to hold on to.
	 */
	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );

	return $response;
}
