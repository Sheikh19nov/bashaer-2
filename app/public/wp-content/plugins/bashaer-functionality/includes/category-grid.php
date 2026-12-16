<?php
/**
 * Product category grid data and shortcode.
 *
 * The query lives here so the grid keeps working through a theme switch; the
 * theme owns nothing but the markup. No category name, slug or ID is ever
 * hardcoded, so adding a category in wp-admin is enough to make it appear.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Category slugs never shown in the grid.
 *
 * @return string[]
 */
function bashaer_excluded_category_slugs() {
	$excluded = array( 'uncategorized' );

	if ( taxonomy_exists( 'product_cat' ) ) {
		foreach ( array( 'bags', 'handbags', 'wallets' ) as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );

			if ( $term instanceof WP_Term && (int) $term->count < 1 ) {
				$excluded[] = $slug;
			}
		}
	}

	return (array) apply_filters( 'bashaer/excluded_category_slugs', $excluded );
}

/**
 * Whether a category should stay off shopper-facing lists until it has stock.
 *
 * @param mixed $term Term, or anything else.
 * @return bool
 */
function bashaer_plugin_is_empty_storefront_category( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return true;
	}

	if ( 'uncategorized' === $term->slug ) {
		return true;
	}

	return (int) $term->count < 1;
}

/**
 * Resolve the image for a category tile.
 *
 * Prefers the category's own thumbnail, and falls back to the featured image of
 * its most recent product so a freshly created category is never blank.
 *
 * @param WP_Term $term Product category term.
 * @return int Attachment ID, or 0 when nothing is available.
 */
function bashaer_get_category_image_id( $term ) {
	$thumbnail_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );

	if ( $thumbnail_id > 0 ) {
		return $thumbnail_id;
	}

	if ( ! function_exists( 'wc_get_products' ) ) {
		return 0;
	}

	$products = wc_get_products(
		array(
			'limit'      => 1,
			'status'     => 'publish',
			'visibility' => 'catalog',
			'category'   => array( $term->slug ),
			'orderby'    => 'date',
			'order'      => 'DESC',
		)
	);

	if ( empty( $products ) ) {
		return 0;
	}

	return (int) $products[0]->get_image_id();
}

/**
 * Build the tiles for the category grid.
 *
 * Terms are sorted in PHP rather than by the term query, because ordering on
 * the 'order' term meta inside get_terms() drops every category that has never
 * been given an explicit order.
 *
 * The default limit is raised to 16 so all main categories (shoes, household,
 * furniture, bags, etc.) are always included without needing an explicit limit.
 *
 * @param array $args {
 *     @type int $parent Parent term ID. 0 for top level.
 *     @type int $limit  Maximum tiles to return.
 * }
 * @return array<int, array{id:int, name:string, url:string, count:int, image_id:int}>
 */
function bashaer_get_product_category_tiles( $args = array() ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$args = wp_parse_args(
		$args,
		array(
			'parent' => 0,
			'limit'  => 16,
		)
	);

	$parent    = (int) $args['parent'];
	$cache_key = 'bashaer_tiles_' . (int) get_option( 'bashaer_tile_cache_ver', 1 ) . '_' . $parent . '_' . max( 1, (int) $args['limit'] );
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	/*
	 * A single top-level bucket such as "Shoes" hides the real departments.
	 * When that is the only parent AND it has children with products, list
	 * its children instead of the solitary parent tile.
	 *
	 * When there are multiple top-level categories (shoes, household,
	 * furniture, bags) this logic is skipped and all four are shown directly.
	 */
	if ( 0 === $parent ) {
		$top = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => 0,
				'hide_empty' => true,
			)
		);

		if ( ! is_wp_error( $top ) && 1 === count( $top ) ) {
			$child_ids = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'parent'     => (int) $top[0]->term_id,
					'hide_empty' => true,
					'fields'     => 'ids',
					'number'     => 1,
				)
			);

			if ( ! is_wp_error( $child_ids ) && ! empty( $child_ids ) ) {
				$parent = (int) $top[0]->term_id;
			}
		}
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $parent,
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	$excluded = bashaer_excluded_category_slugs();

	$terms = array_values(
		array_filter(
			$terms,
			function ( $term ) use ( $excluded ) {
				return ! in_array( $term->slug, $excluded, true );
			}
		)
	);

	// Stable sort on the 'order' term meta, leaving name order to break ties.
	$ordered = array();

	foreach ( $terms as $index => $term ) {
		$ordered[] = array(
			'term'  => $term,
			'order' => (int) get_term_meta( $term->term_id, 'order', true ),
			'index' => $index,
		);
	}

	usort(
		$ordered,
		function ( $a, $b ) {
			if ( $a['order'] === $b['order'] ) {
				return $a['index'] <=> $b['index'];
			}

			return $a['order'] <=> $b['order'];
		}
	);

	$limit = max( 1, (int) $args['limit'] );
	$tiles = array();

	foreach ( array_slice( $ordered, 0, $limit ) as $entry ) {
		$term = $entry['term'];

		$tiles[] = array(
			'id'       => (int) $term->term_id,
			'name'     => $term->name,
			'slug'     => (string) $term->slug,
			'url'      => (string) get_term_link( $term ),
			'count'    => (int) $term->count,
			'image_id' => bashaer_get_category_image_id( $term ),
		);
	}

	set_transient( $cache_key, $tiles, 30 * MINUTE_IN_SECONDS );

	return $tiles;
}

/**
 * Category tiles change when a category or a product is saved, not when stock moves.
 *
 * Also fires on product status transitions so the count stays accurate when a
 * product is published, un-published, or its visibility is changed.
 */
function bashaer_flush_category_tile_cache() {
	update_option( 'bashaer_tile_cache_ver', (string) time() );
}
add_action( 'created_product_cat', 'bashaer_flush_category_tile_cache' );
add_action( 'edited_product_cat', 'bashaer_flush_category_tile_cache' );
add_action( 'delete_product_cat', 'bashaer_flush_category_tile_cache' );
add_action( 'woocommerce_new_product', 'bashaer_flush_category_tile_cache' );
add_action( 'woocommerce_update_product', 'bashaer_flush_category_tile_cache' );
add_action( 'transition_post_status', 'bashaer_flush_tile_cache_on_status_change', 10, 3 );

/**
 * Flush the tile cache when a product transitions to or from publish.
 *
 * @param string  $new_status New post status.
 * @param string  $old_status Old post status.
 * @param WP_Post $post       Post object.
 */
function bashaer_flush_tile_cache_on_status_change( $new_status, $old_status, $post ) {
	if ( 'product' !== get_post_type( $post ) ) {
		return;
	}

	if ( $new_status !== $old_status && ( 'publish' === $new_status || 'publish' === $old_status ) ) {
		bashaer_flush_category_tile_cache();
	}
}

/**
 * Shop section order. Footwear departments lead. Furniture follows them.
 *
 * @param string $slug Category slug.
 * @return int
 */
function bashaer_catalog_department_rank( $slug ) {
	$ranks = array(
		'men'       => 10,
		'shoes'     => 12,
		'sandals'   => 14,
		'women'     => 20,
		'bags'      => 30,
		'handbags'  => 31,
		'household' => 40,
		'furniture' => 80,
	);

	return $ranks[ $slug ] ?? 60;
}

/**
 * Shoes first, then other priced goods, then wipers, then unpriced furniture.
 * Newest products lead inside each group.
 *
 * @param int[] $ids Product ids.
 * @return int[]
 */
function bashaer_catalog_sort_ids( $ids ) {
	$ids = array_values( array_unique( array_map( 'intval', (array) $ids ) ) );

	usort(
		$ids,
		static function ( $left, $right ) {
			$rank = bashaer_catalog_product_rank( $left ) <=> bashaer_catalog_product_rank( $right );

			if ( 0 !== $rank ) {
				return $rank;
			}

			return strcmp( (string) get_post_field( 'post_date_gmt', $right ), (string) get_post_field( 'post_date_gmt', $left ) );
		}
	);

	return $ids;
}

/**
 * Storefront rank. Lower is earlier on /store/.
 *
 * @param int $product_id Product id.
 * @return int
 */
function bashaer_catalog_product_rank( $product_id ) {
	$title = (string) get_post_field( 'post_title', $product_id );
	$price = get_post_meta( $product_id, '_price', true );
	$priced = is_numeric( $price ) && (float) $price > 0;
	$slugs  = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'slugs' ) );
	$slugs  = is_array( $slugs ) ? $slugs : array();
	$shoe_slugs = array( 'shoes', 'sandals', 'sneakers', 'trainers', 'training-shoes', 'training', 'joggers', 'slides', 'loafers', 'boots', 'men', 'women' );
	$furniture  = array( 'furniture', 'sofas', 'sofa', 'swing-chair', 'swing-chairs', 'hanging-chairs' );
	$not_shoes  = array( 'bags', 'handbags', 'wallets', 'household', 'furniture', 'sofas', 'sofa' );
	$is_shoe    = ( (bool) array_intersect( $slugs, $shoe_slugs ) || ( function_exists( 'bashaer_parse_shoe_size_labels' ) && bashaer_parse_shoe_size_labels( $title ) ) ) && ! array_intersect( $slugs, $not_shoes );
	$is_furniture = (bool) array_intersect( $slugs, $furniture );
	$is_wiper   = (bool) preg_match( '/\b(wipers?|mops?)\b/i', $title );

	if ( $is_shoe && $priced && ! $is_wiper ) {
		return 0;
	}

	if ( $is_wiper ) {
		return 2;
	}

	if ( $is_furniture && ! $priced ) {
		return 3;
	}

	return 1;
}

/**
 * Every category, with every catalog product that belongs to it.
 *
 * A parent groups its children. A product filed under a child is listed on
 * that child, so the parent heading is not a second copy of the same grid.
 * Categories with no products stay in the list.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_get_category_catalog() {
	if ( ! taxonomy_exists( 'product_cat' ) || ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$cache_key = 'bashaer_catalog_v5_' . (int) get_option( 'bashaer_tile_cache_ver', 1 );
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return bashaer_hydrate_category_catalog( $cached );
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return array();
	}

	$excluded = bashaer_excluded_category_slugs();
	$by_id    = array();
	$parents  = array();
	$children = array();

	foreach ( $terms as $term ) {
		if ( ! $term instanceof WP_Term || in_array( $term->slug, $excluded, true ) ) {
			continue;
		}

		$by_id[ (int) $term->term_id ] = $term;

		if ( 0 === (int) $term->parent ) {
			$parents[] = $term;
		} else {
			$children[ (int) $term->parent ][] = $term;
		}
	}

	$sort_terms = static function ( $left, $right ) {
		$order_left  = (int) get_term_meta( $left->term_id, 'order', true );
		$order_right = (int) get_term_meta( $right->term_id, 'order', true );

		if ( $order_left === $order_right ) {
			return strcasecmp( $left->name, $right->name );
		}

		return $order_left <=> $order_right;
	};

	usort(
		$parents,
		static function ( $left, $right ) use ( $sort_terms ) {
			$left_rank  = bashaer_catalog_department_rank( $left->slug );
			$right_rank = bashaer_catalog_department_rank( $right->slug );

			if ( $left_rank !== $right_rank ) {
				return $left_rank <=> $right_rank;
			}

			return $sort_terms( $left, $right );
		}
	);

	$product_ids = wc_get_products(
		array(
			'limit'      => -1,
			'status'     => 'publish',
			'visibility' => 'catalog',
			'return'     => 'ids',
			'orderby'    => 'date',
			'order'      => 'DESC',
		)
	);

	$product_ids = array_map( 'intval', is_array( $product_ids ) ? $product_ids : array() );

	if ( $product_ids ) {
		update_object_term_cache( $product_ids, 'product' );
	}

	$in_child  = array();
	$in_parent = array();

	foreach ( $product_ids as $product_id ) {
		$product_terms = get_the_terms( $product_id, 'product_cat' );

		if ( ! is_array( $product_terms ) ) {
			continue;
		}

		$child_hits  = array();
		$parent_hits = array();

		foreach ( $product_terms as $product_term ) {
			if ( ! $product_term instanceof WP_Term || ! isset( $by_id[ (int) $product_term->term_id ] ) ) {
				continue;
			}

			if ( 0 === (int) $product_term->parent ) {
				$parent_hits[] = (int) $product_term->term_id;
			} else {
				$child_hits[] = (int) $product_term->term_id;
			}
		}

		$child_parents = array();

		if ( $child_hits ) {
			foreach ( $child_hits as $child_id ) {
				$in_child[ $child_id ][] = $product_id;

				if ( isset( $by_id[ $child_id ] ) ) {
					$child_parents[ (int) $by_id[ $child_id ]->parent ] = true;
				}
			}
		}

		foreach ( $parent_hits as $parent_id ) {
			if ( isset( $child_parents[ $parent_id ] ) ) {
				continue;
			}

			$in_parent[ $parent_id ][] = $product_id;
		}
	}

	$groups = array();

	foreach ( $parents as $parent ) {
		$parent_id = (int) $parent->term_id;
		$kids      = $children[ $parent_id ] ?? array();

		usort( $kids, $sort_terms );

		$sections = array();
		$seen     = array();
		$direct   = bashaer_catalog_sort_ids( $in_parent[ $parent_id ] ?? array() );

		if ( $direct && $kids ) {
			$sections[] = array(
				'term_id'     => $parent_id,
				'product_ids' => $direct,
				'nested'      => false,
			);

			foreach ( $direct as $direct_id ) {
				$seen[ $direct_id ] = true;
			}
		}

		foreach ( $kids as $kid ) {
			$ids = bashaer_catalog_sort_ids( $in_child[ (int) $kid->term_id ] ?? array() );

			if ( ! $ids ) {
				continue;
			}

			$sections[] = array(
				'term_id'     => (int) $kid->term_id,
				'product_ids' => $ids,
				'nested'      => true,
			);

			foreach ( $ids as $id ) {
				$seen[ $id ] = true;
			}
		}

		if ( ! $kids ) {
			$own_ids = bashaer_catalog_sort_ids( $direct );

			$sections[] = array(
				'term_id'     => $parent_id,
				'product_ids' => $own_ids,
				'nested'      => false,
			);

			foreach ( $own_ids as $own_id ) {
				$seen[ $own_id ] = true;
			}
		}

		$count = count( $seen );

		if ( $count < 1 ) {
			continue;
		}

		$groups[] = array(
			'term_id'  => $parent_id,
			'sections' => $sections,
			'count'    => $count,
		);
	}

	set_transient( $cache_key, $groups, 30 * MINUTE_IN_SECONDS );

	return bashaer_hydrate_category_catalog( $groups );
}

/**
 * Turn a cached map of term and product IDs into terms and product objects.
 *
 * @param array<int, array<string, mixed>> $groups Cached catalogue.
 * @return array<int, array<string, mixed>>
 */
function bashaer_hydrate_category_catalog( $groups ) {
	$ids = array();

	foreach ( $groups as $group ) {
		if ( empty( $group['sections'] ) || ! is_array( $group['sections'] ) ) {
			continue;
		}

		foreach ( $group['sections'] as $section ) {
			if ( empty( $section['product_ids'] ) || ! is_array( $section['product_ids'] ) ) {
				continue;
			}

			foreach ( $section['product_ids'] as $product_id ) {
				$ids[] = (int) $product_id;
			}
		}
	}

	$ids      = array_values( array_unique( $ids ) );
	$products = array();

	if ( $ids && function_exists( 'wc_get_products' ) ) {
		$objects = wc_get_products(
			array(
				'include' => $ids,
				'limit'   => count( $ids ),
				'status'  => 'publish',
			)
		);

		foreach ( $objects as $product ) {
			if ( $product instanceof WC_Product ) {
				$products[ $product->get_id() ] = $product;
			}
		}
	}

	$hydrated = array();

	foreach ( $groups as $group ) {
		$term = get_term( (int) ( $group['term_id'] ?? 0 ), 'product_cat' );

		if ( ! $term instanceof WP_Term || bashaer_plugin_is_empty_storefront_category( $term ) ) {
			continue;
		}

		$link     = get_term_link( $term );
		$sections = array();

		foreach ( $group['sections'] as $section ) {
			$section_term = get_term( (int) ( $section['term_id'] ?? 0 ), 'product_cat' );

			if ( ! $section_term instanceof WP_Term ) {
				continue;
			}

			$section_link     = get_term_link( $section_term );
			$section_products = array();

			foreach ( $section['product_ids'] ?? array() as $product_id ) {
				if ( isset( $products[ (int) $product_id ] ) ) {
					$section_products[] = $products[ (int) $product_id ];
				}
			}

			if ( ! empty( $section['nested'] ) && ! $section_products ) {
				continue;
			}

			$sections[] = array(
				'id'       => (int) $section_term->term_id,
				'name'     => $section_term->name,
				'slug'     => $section_term->slug,
				'url'      => is_wp_error( $section_link ) ? '' : (string) $section_link,
				'nested'   => ! empty( $section['nested'] ),
				'products' => $section_products,
			);
		}

		$hydrated[] = array(
			'id'       => (int) $term->term_id,
			'name'     => $term->name,
			'slug'     => $term->slug,
			'url'      => is_wp_error( $link ) ? '' : (string) $link,
			'count'    => (int) ( $group['count'] ?? 0 ),
			'sections' => $sections,
		);
	}

	return $hydrated;
}

/**
 * Render the category grid through the theme's template part.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function bashaer_categories_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'parent'  => 0,
			'limit'   => 16,
			'columns' => 2,
		),
		$atts,
		'bashaer_categories'
	);

	$args = array(
		'parent'  => (int) $atts['parent'],
		'limit'   => (int) $atts['limit'],
		'columns' => (int) $atts['columns'],
	);

	$args['tiles'] = bashaer_get_product_category_tiles( $args );

	if ( empty( $args['tiles'] ) ) {
		return '';
	}

	if ( ! locate_template( 'template-parts/category-grid.php' ) ) {
		return '';
	}

	ob_start();
	get_template_part( 'template-parts/category-grid', null, $args );

	return (string) ob_get_clean();
}
add_shortcode( 'bashaer_categories', 'bashaer_categories_shortcode' );
