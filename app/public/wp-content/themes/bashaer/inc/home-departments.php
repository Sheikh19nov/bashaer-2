<?php
/**
 * Homepage departments: a short, curated view of the catalogue.
 *
 * The store's own categories are untouched. Each homepage group draws from
 * one or more existing product_cat slugs, so filters, URLs and the shop menu
 * stay as they are. Change the groups with the bashaer/home_departments and
 * bashaer/home_rooms filters.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Departments shown in the homepage switcher.
 *
 * `cats` are product_cat slugs, matched with OR. `exclude` drops any product
 * also filed under those slugs, so a women's trainer never lands under Men.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_home_department_config() {
	return (array) apply_filters(
		'bashaer/home_departments',
		array(
			array(
				'key'     => 'men',
				'name'    => __( 'Men', 'bashaer' ),
				'exclude' => array( 'women' ),
				'groups'  => array(
					array(
						'key'  => 'joggers',
						'name' => __( 'Joggers', 'bashaer' ),
						'cats' => array( 'running-shoes', 'trainers', 'training-shoes' ),
					),
					array(
						'key'  => 'sneakers',
						'name' => __( 'Sneakers', 'bashaer' ),
						'cats' => array( 'sneakers-shoes' ),
					),
					array(
						'key'  => 'formals',
						'name' => __( 'Formals', 'bashaer' ),
						'cats' => array( 'oxfords', 'loafers' ),
					),
				),
			),
			array(
				'key'     => 'women',
				'name'    => __( 'Women', 'bashaer' ),
				'exclude' => array(),
				'groups'  => array(
					array(
						'key'  => 'women-shoes',
						'name' => __( 'Shoes', 'bashaer' ),
						'cats' => array( 'women' ),
					),
					array(
						'key'  => 'cross-body',
						'name' => __( 'Cross-body bags', 'bashaer' ),
						'cats' => array( 'cross-body-bags' ),
					),
					array(
						'key'  => 'hand-bags',
						'name' => __( 'Hand bags & sets', 'bashaer' ),
						'cats' => array( 'hand-bags', 'bag-sets' ),
					),
				),
			),
		)
	);
}

/**
 * Tiles in the homepage "For the home" band.
 *
 * `cover` names a photo in assets/images/categories; without one the tile
 * uses its newest product's photo.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_home_room_config() {
	return (array) apply_filters(
		'bashaer/home_rooms',
		array(
			array(
				'key'   => 'sofas',
				'name'  => __( 'Sofas & armchairs', 'bashaer' ),
				'cats'  => array( 'sofas', 'armchairs' ),
				'cover' => '',
			),
			array(
				'key'   => 'swing-chairs',
				'name'  => __( 'Swing chairs', 'bashaer' ),
				'cats'  => array( 'swing-chair', 'hanging-chairs' ),
				'cover' => 'furniture',
			),
			array(
				'key'   => 'household',
				'name'  => __( 'Household', 'bashaer' ),
				'cats'  => array( 'household', 'mops-wipers' ),
				'cover' => 'household',
			),
		)
	);
}

/**
 * Slugs from a list that exist as product categories.
 *
 * @param string[] $slugs Category slugs.
 * @return string[]
 */
function bashaer_home_existing_cats( $slugs ) {
	$found = array();

	foreach ( (array) $slugs as $slug ) {
		$term = get_term_by( 'slug', (string) $slug, 'product_cat' );

		if ( $term instanceof WP_Term ) {
			$found[] = $term->slug;
		}
	}

	return $found;
}

/**
 * Where a group's "View all" goes: the category page, or every listed
 * category at once.
 *
 * @param string[] $cats Existing category slugs.
 * @return string
 */
function bashaer_home_group_url( $cats ) {
	if ( 1 === count( $cats ) ) {
		$link = get_term_link( $cats[0], 'product_cat' );

		return is_wp_error( $link ) ? '' : (string) $link;
	}

	return add_query_arg( 'product_cat', implode( ',', $cats ), home_url( '/' ) );
}

/**
 * Newest catalogue products in some categories, in-stock pairs first.
 *
 * @param string[] $cats    Category slugs, any of which may match.
 * @param string[] $exclude Category slugs to leave out.
 * @param int      $limit   Products to return.
 * @return array{ids:int[], count:int}
 */
function bashaer_home_query_group( $cats, $exclude, $limit ) {
	$hidden = array();

	if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		$visibility = wc_get_product_visibility_term_ids();
		$hidden[]   = (int) ( $visibility['exclude-from-catalog'] ?? 0 );

		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hidden[] = (int) ( $visibility['outofstock'] ?? 0 );
		}
	}

	$tax_query = array(
		'relation' => 'AND',
		array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $cats,
		),
	);

	if ( $exclude ) {
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $exclude,
			'operator' => 'NOT IN',
		);
	}

	$hidden = array_filter( $hidden );

	if ( $hidden ) {
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => array_values( $hidden ),
			'operator' => 'NOT IN',
		);
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'fields'                 => 'ids',
			'posts_per_page'         => $limit * 2,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'tax_query'              => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Cached below.
			'update_post_term_cache' => false,
		)
	);

	$ids      = array_map( 'intval', $query->posts );
	$in_stock = array();
	$sold_out = array();

	foreach ( $ids as $id ) {
		if ( 'outofstock' === get_post_meta( $id, '_stock_status', true ) ) {
			$sold_out[] = $id;
		} else {
			$in_stock[] = $id;
		}
	}

	return array(
		'ids'   => array_slice( array_merge( $in_stock, $sold_out ), 0, $limit ),
		'count' => (int) $query->found_posts,
	);
}

/**
 * The homepage departments, with each group's products.
 *
 * Product IDs are cached for half an hour and flushed with the category
 * tile cache whenever a product or category is saved.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_home_departments() {
	if ( ! taxonomy_exists( 'product_cat' ) || ! function_exists( 'wc_get_product' ) ) {
		return array();
	}

	$config    = bashaer_home_department_config();
	$cache_key = 'bashaer_home_depts_v1_' . md5( wp_json_encode( $config ) . (string) get_option( 'bashaer_tile_cache_ver', 1 ) );
	$cached    = get_transient( $cache_key );

	if ( ! is_array( $cached ) ) {
		$cached = array();

		foreach ( $config as $dept ) {
			$groups  = array();
			$exclude = bashaer_home_existing_cats( $dept['exclude'] ?? array() );

			foreach ( (array) ( $dept['groups'] ?? array() ) as $group ) {
				$cats = bashaer_home_existing_cats( $group['cats'] ?? array() );

				if ( ! $cats ) {
					continue;
				}

				$found = bashaer_home_query_group( $cats, $exclude, 12 );

				if ( ! $found['ids'] ) {
					continue;
				}

				$groups[] = array(
					'key'   => sanitize_html_class( (string) $group['key'] ),
					'name'  => (string) $group['name'],
					'url'   => bashaer_home_group_url( $cats ),
					'count' => $found['count'],
					'ids'   => $found['ids'],
				);
			}

			if ( $groups ) {
				$cached[] = array(
					'key'    => sanitize_html_class( (string) $dept['key'] ),
					'name'   => (string) $dept['name'],
					'groups' => $groups,
				);
			}
		}

		set_transient( $cache_key, $cached, 30 * MINUTE_IN_SECONDS );
	}

	foreach ( $cached as &$dept ) {
		foreach ( $dept['groups'] as &$group ) {
			$group['products'] = array_values( array_filter( array_map( 'wc_get_product', $group['ids'] ) ) );
		}
		unset( $group );
	}
	unset( $dept );

	return $cached;
}

/**
 * The "For the home" tiles, each with a link, a count and a photo.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_home_rooms() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$config    = bashaer_home_room_config();
	$cache_key = 'bashaer_home_rooms_v1_' . md5( wp_json_encode( $config ) . (string) get_option( 'bashaer_tile_cache_ver', 1 ) );
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$rooms = array();

	foreach ( $config as $room ) {
		$cats = bashaer_home_existing_cats( $room['cats'] ?? array() );

		if ( ! $cats ) {
			continue;
		}

		$found = bashaer_home_query_group( $cats, array(), 1 );

		if ( ! $found['count'] ) {
			continue;
		}

		$cover = sanitize_file_name( (string) ( $room['cover'] ?? '' ) );
		$rel   = '' !== $cover ? 'assets/images/categories/' . $cover . '-600.jpg' : '';

		$rooms[] = array(
			'key'      => sanitize_html_class( (string) $room['key'] ),
			'name'     => (string) $room['name'],
			'url'      => bashaer_home_group_url( $cats ),
			'count'    => $found['count'],
			'cover'    => '' !== $rel && is_readable( get_theme_file_path( $rel ) ) ? $rel : '',
			'image_id' => $found['ids'] ? (int) get_post_thumbnail_id( $found['ids'][0] ) : 0,
		);
	}

	set_transient( $cache_key, $rooms, 30 * MINUTE_IN_SECONDS );

	return $rooms;
}
