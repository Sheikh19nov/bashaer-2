<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function bashaer_body_classes( $classes ) {
	// Adds a class of hfeed to non-singular pages.
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	return $classes;
}
add_filter( 'body_class', 'bashaer_body_classes' );

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
 */
function bashaer_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'bashaer_pingback_header' );

/**
 * Shop, then each product category that has products, with its children.
 *
 * Shared by the drawer and the desktop bar whenever no menu is assigned under
 * Appearance → Menus.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_category_menu_items() {
	static $bashaer_cache = null;

	if ( null !== $bashaer_cache ) {
		return $bashaer_cache;
	}

	$bashaer_items   = array();
	$bashaer_current = 0;

	if ( is_tax( 'product_cat' ) ) {
		$bashaer_queried = get_queried_object();

		if ( $bashaer_queried instanceof WP_Term ) {
			$bashaer_current = (int) $bashaer_queried->term_id;
		}
	}

	$bashaer_items[] = array(
		'url'     => bashaer_shop_url(),
		'label'   => __( 'Shop', 'bashaer' ),
		'current' => function_exists( 'is_shop' ) && is_shop() && ! is_search(),
		'children' => array(),
	);

	if ( taxonomy_exists( 'product_cat' ) ) {
		$bashaer_terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		$bashaer_parents = array();
		$bashaer_kids    = array();

		if ( is_array( $bashaer_terms ) ) {
			foreach ( $bashaer_terms as $bashaer_term ) {
				if ( ! $bashaer_term instanceof WP_Term || bashaer_is_empty_storefront_category( $bashaer_term ) ) {
					continue;
				}

				if ( 0 === (int) $bashaer_term->parent ) {
					$bashaer_parents[] = $bashaer_term;
				} else {
					$bashaer_kids[ (int) $bashaer_term->parent ][] = $bashaer_term;
				}
			}
		}

		usort(
			$bashaer_parents,
			static function ( $left, $right ) {
				$rank = bashaer_menu_slug_rank( $left->slug ) <=> bashaer_menu_slug_rank( $right->slug );

				return 0 !== $rank ? $rank : strcasecmp( $left->name, $right->name );
			}
		);

		foreach ( $bashaer_parents as $bashaer_term ) {
			$bashaer_link = get_term_link( $bashaer_term );

			if ( is_wp_error( $bashaer_link ) ) {
				continue;
			}

			$bashaer_children = bashaer_menu_child_links( $bashaer_kids[ (int) $bashaer_term->term_id ] ?? array(), $bashaer_current );

			if ( 'furniture' === $bashaer_term->slug ) {
				$bashaer_hanging = get_term_by( 'slug', 'hanging-chairs', 'product_cat' );

				if ( $bashaer_hanging instanceof WP_Term ) {
					$bashaer_hanging_link = get_term_link( $bashaer_hanging );
					$bashaer_already      = false;

					foreach ( $bashaer_children as $bashaer_child ) {
						if ( str_contains( (string) ( $bashaer_child['url'] ?? '' ), 'hanging-chairs' ) ) {
							$bashaer_already = true;
							break;
						}
					}

					if ( ! $bashaer_already && ! is_wp_error( $bashaer_hanging_link ) ) {
						$bashaer_children[] = array(
							'url'     => $bashaer_hanging_link,
							'label'   => $bashaer_hanging->name,
							'current' => $bashaer_current === (int) $bashaer_hanging->term_id,
						);
					}
				}
			}

			$bashaer_items[] = array(
				'url'      => $bashaer_link,
				'label'    => $bashaer_term->name,
				'current'  => $bashaer_current === (int) $bashaer_term->term_id,
				'children' => $bashaer_children,
			);
		}
	}

	$bashaer_cache = $bashaer_items;

	return $bashaer_items;
}

/**
 * Drawer links used when neither the drawer nor the primary menu is assigned.
 *
 * @param array $args Menu arguments passed by wp_nav_menu().
 */
function bashaer_drawer_menu_fallback( $args ) {
	bashaer_render_category_menu(
		bashaer_category_menu_items(),
		isset( $args['menu_class'] ) ? (string) $args['menu_class'] : 'bsh-drawer-menu'
	);
}

/**
 * Desktop bar when no primary menu is assigned. Categories open a dropdown.
 *
 * @param array $args Menu arguments passed by wp_nav_menu().
 */
function bashaer_primary_menu_fallback( $args ) {
	bashaer_render_category_menu(
		bashaer_category_menu_items(),
		isset( $args['menu_class'] ) ? (string) $args['menu_class'] : 'bsh-nav'
	);
}

/**
 * Print a two-level list with the same classes a WordPress menu carries.
 *
 * @param array<int, array<string, mixed>> $bashaer_items Items from bashaer_category_menu_items().
 * @param string                           $bashaer_class List class.
 */
function bashaer_render_category_menu( $bashaer_items, $bashaer_class ) {
	if ( ! $bashaer_items ) {
		return;
	}

	echo '<ul class="' . esc_attr( $bashaer_class ) . '">';

	foreach ( $bashaer_items as $bashaer_item ) {
		$bashaer_li_class = 'menu-item' . ( ! empty( $bashaer_item['children'] ) ? ' menu-item-has-children' : '' );

		if ( ! empty( $bashaer_item['current'] ) ) {
			$bashaer_li_class .= ' current-menu-item';
		}

		echo '<li class="' . esc_attr( $bashaer_li_class ) . '"><a href="' . esc_url( $bashaer_item['url'] ) . '"';

		if ( ! empty( $bashaer_item['current'] ) ) {
			echo ' aria-current="page"';
		}

		echo '>' . esc_html( $bashaer_item['label'] ) . '</a>';

		if ( ! empty( $bashaer_item['children'] ) ) {
			echo '<ul class="sub-menu">';

			foreach ( $bashaer_item['children'] as $bashaer_child ) {
				echo '<li class="menu-item"><a href="' . esc_url( $bashaer_child['url'] ) . '"';

				if ( ! empty( $bashaer_child['current'] ) ) {
					echo ' aria-current="page"';
				}

				echo '>' . esc_html( $bashaer_child['label'] ) . '</a></li>';
			}

			echo '</ul>';
		}

		echo '</li>';
	}

	echo '</ul>';
}

/**
 * Drop empty categories (Bags while it has no stock) from assigned menus.
 *
 * @param array $items Menu items.
 * @return array
 */
function bashaer_filter_empty_nav_categories( $items ) {
	if ( ! is_array( $items ) || ! taxonomy_exists( 'product_cat' ) ) {
		return $items;
	}

	$hidden = array();

	foreach ( $items as $item ) {
		if ( ! is_object( $item ) ) {
			continue;
		}

		$term = null;

		if ( isset( $item->object, $item->object_id ) && 'product_cat' === $item->object ) {
			$term = get_term( (int) $item->object_id, 'product_cat' );
		} elseif ( ! empty( $item->url ) ) {
			$path = (string) wp_parse_url( (string) $item->url, PHP_URL_PATH );
			$slug = '';

			if ( is_string( $path ) && preg_match( '#/product-category/([a-z0-9-]+)/?#', $path, $match ) ) {
				$slug = $match[1];
			} elseif ( is_string( $path ) && preg_match( '#/(bags|handbags|wallets)/?$#', $path, $match ) ) {
				$slug = $match[1];
			}

			if ( '' !== $slug ) {
				$maybe = get_term_by( 'slug', $slug, 'product_cat' );
				$term  = $maybe instanceof WP_Term ? $maybe : null;
			}
		}

		if ( $term instanceof WP_Term && bashaer_is_empty_storefront_category( $term ) ) {
			$hidden[ (int) $item->ID ] = true;
		}
	}

	if ( ! $hidden ) {
		return $items;
	}

	$changed = true;

	while ( $changed ) {
		$changed = false;

		foreach ( $items as $item ) {
			if ( ! is_object( $item ) || isset( $hidden[ (int) $item->ID ] ) ) {
				continue;
			}

			$parent = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;

			if ( $parent && isset( $hidden[ $parent ] ) ) {
				$hidden[ (int) $item->ID ] = true;
				$changed                   = true;
			}
		}
	}

	return array_values(
		array_filter(
			$items,
			static function ( $item ) use ( $hidden ) {
				return is_object( $item ) && ! isset( $hidden[ (int) $item->ID ] );
			}
		)
	);
}
add_filter( 'wp_nav_menu_objects', 'bashaer_filter_empty_nav_categories' );

/**
 * Where a department sits in the shared header, drawer and footer.
 *
 * @param string $slug Category or page slug.
 * @return int
 */
function bashaer_menu_slug_rank( $slug ) {
	$ranks = array(
		'shop'       => 0,
		'men'        => 10,
		'women'      => 20,
		'bags'       => 30,
		'handbags'   => 31,
		'wallets'    => 32,
		'furniture'  => 40,
		'household'  => 50,
		'wholesale'  => 90,
	);

	return $ranks[ $slug ] ?? 70;
}

/**
 * Child links for one department, with trainer names collapsed to one item.
 *
 * @param WP_Term[] $children Child terms.
 * @param int       $current  Queried term id.
 * @return array<int, array<string, mixed>>
 */
function bashaer_menu_child_links( $children, $current ) {
	$links    = array();
	$trainers = array( 'trainers', 'training-shoes', 'training', 'joggers' );
	$kept     = false;

	foreach ( $children as $child ) {
		if ( ! $child instanceof WP_Term ) {
			continue;
		}

		$link = get_term_link( $child );

		if ( is_wp_error( $link ) ) {
			continue;
		}

		$label = $child->name;

		if ( in_array( $child->slug, $trainers, true ) ) {
			if ( $kept ) {
				continue;
			}

			$kept  = true;
			$label = __( 'Trainers', 'bashaer' );
		}

		$links[] = array(
			'url'     => $link,
			'label'   => $label,
			'slug'    => $child->slug,
			'current' => (int) $current === (int) $child->term_id,
		);
	}

	return $links;
}

/**
 * Same departments on every page: fill missing children such as Hanging Chairs,
 * collapse duplicate trainer labels, and keep Men, Women, Bags, Furniture,
 * Household, then Wholesale in that order.
 *
 * @param array  $items Menu items.
 * @param object $args  Menu arguments.
 * @return array
 */
function bashaer_complete_store_menu( $items, $args ) {
	$location = isset( $args->theme_location ) ? (string) $args->theme_location : '';

	if ( ! in_array( $location, array( 'primary', 'drawer' ), true ) || ! is_array( $items ) || ! taxonomy_exists( 'product_cat' ) ) {
		return $items;
	}

	$by_parent = array();

	foreach ( $items as $item ) {
		if ( ! is_object( $item ) ) {
			continue;
		}

		$parent = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;
		$by_parent[ $parent ][] = $item;
	}

	$trainers = array( 'trainers', 'training-shoes', 'training', 'joggers' );

	foreach ( $by_parent[0] ?? array() as $parent_item ) {
		$term = bashaer_menu_item_term( $parent_item );
		$title = strtolower( wp_strip_all_tags( (string) ( $parent_item->title ?? '' ) ) );
		$looks_like_furniture = 'furniture' === $title
			|| 'furniture' === bashaer_menu_item_slug( $parent_item )
			|| ( $term instanceof WP_Term && 'furniture' === $term->slug );

		if ( $looks_like_furniture ) {
			$hanging_present = false;

			foreach ( $by_parent[ (int) $parent_item->ID ] ?? array() as $child_item ) {
				if ( 'hanging-chairs' === bashaer_menu_item_slug( $child_item ) ) {
					$hanging_present = true;
					break;
				}
			}

			if ( ! $hanging_present ) {
				$hanging = get_term_by( 'slug', 'hanging-chairs', 'product_cat' );

				if ( $hanging instanceof WP_Term ) {
					$stub = bashaer_nav_term_item( $hanging, (int) $parent_item->ID );

					if ( $stub ) {
						if ( ! is_array( $parent_item->classes ) ) {
							$parent_item->classes = array();
						}

						$parent_item->classes[] = 'menu-item-has-children';
						$items[]                = $stub;
						$by_parent[ (int) $parent_item->ID ][] = $stub;
					}
				}
			}
		}

		if ( ! $term instanceof WP_Term || 0 !== (int) $term->parent ) {
			continue;
		}

		$children = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => (int) $term->term_id,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $children ) || ! is_array( $children ) ) {
			continue;
		}

		$present = array();

		foreach ( $by_parent[ (int) $parent_item->ID ] ?? array() as $child_item ) {
			$child_term = bashaer_menu_item_term( $child_item );

			if ( $child_term instanceof WP_Term ) {
				$present[ $child_term->slug ] = true;
			}
		}

		foreach ( $children as $child ) {
			$keep_empty = 'hanging-chairs' === $child->slug;

			if ( ! $child instanceof WP_Term || isset( $present[ $child->slug ] ) || ( bashaer_is_empty_storefront_category( $child ) && ! $keep_empty ) ) {
				continue;
			}

			$stub = bashaer_nav_term_item( $child, (int) $parent_item->ID );

			if ( $stub ) {
				if ( ! is_array( $parent_item->classes ) ) {
					$parent_item->classes = array();
				}

				$parent_item->classes[] = 'menu-item-has-children';
				$items[]                 = $stub;
				$by_parent[ (int) $parent_item->ID ][] = $stub;
				$present[ $child->slug ] = true;
			}
		}
	}

	$seen_trainer = array();
	$items        = array_values(
		array_filter(
			$items,
			static function ( $item ) use ( $trainers, &$seen_trainer ) {
				if ( ! is_object( $item ) ) {
					return false;
				}

				$term = bashaer_menu_item_term( $item );

				if ( ! $term instanceof WP_Term || ! in_array( $term->slug, $trainers, true ) ) {
					return true;
				}

				$parent = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;

				if ( isset( $seen_trainer[ $parent ] ) ) {
					return false;
				}

				$seen_trainer[ $parent ] = true;
				$item->title             = __( 'Trainers', 'bashaer' );

				return true;
			}
		)
	);

	usort(
		$items,
		static function ( $left, $right ) {
			$left_parent  = is_object( $left ) ? (int) $left->menu_item_parent : 0;
			$right_parent = is_object( $right ) ? (int) $right->menu_item_parent : 0;

			if ( $left_parent !== $right_parent ) {
				return $left_parent <=> $right_parent;
			}

			$left_slug  = bashaer_menu_item_slug( $left );
			$right_slug = bashaer_menu_item_slug( $right );
			$rank       = bashaer_menu_slug_rank( $left_slug ) <=> bashaer_menu_slug_rank( $right_slug );

			if ( 0 !== $rank ) {
				return $rank;
			}

			$left_title  = is_object( $left ) ? (string) $left->title : '';
			$right_title = is_object( $right ) ? (string) $right->title : '';

			return strcasecmp( $left_title, $right_title );
		}
	);

	return $items;
}
add_filter( 'wp_nav_menu_objects', 'bashaer_complete_store_menu', 20, 2 );

/**
 * Product category behind a menu row, from the term or from its URL.
 *
 * @param object $item Menu item.
 * @return WP_Term|null
 */
function bashaer_menu_item_term( $item ) {
	if ( ! is_object( $item ) ) {
		return null;
	}

	if ( isset( $item->object, $item->object_id ) && 'product_cat' === $item->object ) {
		$term = get_term( (int) $item->object_id, 'product_cat' );

		return $term instanceof WP_Term ? $term : null;
	}

	$slug = bashaer_menu_item_slug( $item );

	if ( '' === $slug || ! taxonomy_exists( 'product_cat' ) ) {
		return null;
	}

	$term = get_term_by( 'slug', $slug, 'product_cat' );

	return $term instanceof WP_Term ? $term : null;
}

/**
 * Slug used to order a menu row.
 *
 * @param object $item Menu item.
 * @return string
 */
function bashaer_menu_item_slug( $item ) {
	if ( ! is_object( $item ) ) {
		return '';
	}

	$url   = isset( $item->url ) ? (string) $item->url : '';
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	$title = isset( $item->title ) ? strtolower( wp_strip_all_tags( (string) $item->title ) ) : '';

	if ( 'shop' === $title || ( function_exists( 'bashaer_shop_url' ) && untrailingslashit( $url ) === untrailingslashit( bashaer_shop_url() ) ) ) {
		return 'shop';
	}

	if ( str_contains( $url, 'wholesale' ) || str_contains( $title, 'wholesale' ) ) {
		return 'wholesale';
	}

	if ( preg_match( '#/product-category/([a-z0-9-]+)/?#', $path, $match ) ) {
		return $match[1];
	}

	if ( preg_match( '#/(men|women|bags|handbags|furniture|household|hanging-chairs)/?$#', $path, $match ) ) {
		return $match[1];
	}

	return sanitize_title( $title );
}

/**
 * A category row the assigned menu did not already contain.
 *
 * @param WP_Term $term      Child category.
 * @param int     $parent_id Parent menu item id.
 * @return object|null
 */
function bashaer_nav_term_item( $term, $parent_id ) {
	$link = get_term_link( $term );

	if ( is_wp_error( $link ) ) {
		return null;
	}

	$item                    = new stdClass();
	$item->ID                = 800000 + (int) $term->term_id;
	$item->db_id             = $item->ID;
	$item->menu_item_parent  = (string) $parent_id;
	$item->object_id         = (int) $term->term_id;
	$item->object            = 'product_cat';
	$item->type              = 'taxonomy';
	$item->type_label        = '';
	$item->title             = $term->name;
	$item->url               = $link;
	$item->target            = '';
	$item->attr_title        = '';
	$item->description       = '';
	$item->xfn               = '';
	$item->classes           = array( 'menu-item', 'menu-item-type-taxonomy', 'menu-item-object-product_cat' );
	$item->current           = is_tax( 'product_cat', $term->term_id );
	$item->current_item_ancestor = false;
	$item->current_item_parent   = false;

	return $item;
}

/**
 * Shop column: the shop link, then every category and its children.
 *
 * Drawn from the catalogue rather than a hand-built menu, so a category added
 * in wp-admin shows up here with the rest.
 */
function bashaer_footer_shop_menu() {
	$bashaer_items = function_exists( 'bashaer_category_menu_items' ) ? bashaer_category_menu_items() : array();

	if ( ! $bashaer_items ) {
		bashaer_footer_link_list(
			array(
				array(
					'url'   => bashaer_shop_url(),
					'label' => __( 'Shop', 'bashaer' ),
				),
			)
		);
		return;
	}

	echo '<ul class="bsh-footer-menu">';

	foreach ( $bashaer_items as $bashaer_item ) {
		echo '<li><a href="' . esc_url( $bashaer_item['url'] ) . '">' . esc_html( $bashaer_item['label'] ) . '</a></li>';

		if ( empty( $bashaer_item['children'] ) || ! is_array( $bashaer_item['children'] ) ) {
			continue;
		}

		foreach ( $bashaer_item['children'] as $bashaer_child ) {
			echo '<li class="bsh-footer-sub"><a href="' . esc_url( $bashaer_child['url'] ) . '">' . esc_html( $bashaer_child['label'] ) . '</a></li>';
		}
	}

	echo '</ul>';
}

/**
 * Footer column used when that menu location has no links.
 *
 * @param array<int, array{url: string, label: string}> $links Links.
 */
function bashaer_footer_link_list( $links ) {
	echo '<ul class="bsh-footer-menu">';

	foreach ( $links as $link ) {
		echo '<li><a href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a></li>';
	}

	echo '</ul>';
}
