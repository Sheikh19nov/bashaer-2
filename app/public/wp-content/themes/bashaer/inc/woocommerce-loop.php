<?php
/**
 * Product listing: archive header, product card, sorting and load more.
 *
 * The WooCommerce template overrides in themes/bashaer/woocommerce/ keep every
 * hook of the originals. All of the markup changes live here, as callbacks on
 * those hooks, so an extension that adds or removes something from the loop
 * still lands where it expects to.
 *
 * Nothing in this file touches product or order data. The REST endpoint the
 * load more button talks to, and the products-per-page setting it shares with
 * the archive, belong to the bashaer-functionality plugin.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current request renders a product archive.
 *
 * Covers the shop page, product taxonomy archives and product search results.
 *
 * @return bool
 */
function bashaer_is_product_archive() {
	if ( is_admin() || ! function_exists( 'is_shop' ) ) {
		return false;
	}

	if ( is_shop() || is_product_taxonomy() ) {
		return true;
	}

	return is_search() && 'product' === get_query_var( 'post_type' );
}

/**
 * Whether the loop being rendered is the archive's own loop.
 *
 * Related products, up-sells and shortcode grids all run through the same loop
 * templates, and none of them should grow a load more button or become the
 * target load-more.js appends to.
 *
 * @return bool
 */
function bashaer_is_product_archive_loop() {
	if ( ! bashaer_is_product_archive() ) {
		return false;
	}

	return '' === (string) wc_get_loop_prop( 'name' ) && ! wc_get_loop_prop( 'is_shortcode' );
}

/**
 * Whether the shop should list every category with its products.
 *
 * A search, a chosen sort, or an attribute or price filter keeps the flat loop
 * so those controls still narrow the same catalogue.
 *
 * @return bool
 */
function bashaer_is_plain_shop() {
	if ( ! function_exists( 'is_shop' ) || ! is_shop() || is_search() ) {
		return false;
	}

	if ( max( 1, (int) get_query_var( 'paged' ) ) > 1 ) {
		return false;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue view.
	$orderby = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : '';

	if ( is_array( $orderby ) ) {
		$orderby = '';
	}

	if ( is_string( $orderby ) && '' !== $orderby && 'menu_order' !== $orderby ) {
		return false;
	}

	$blocked = array( 'min_price', 'max_price', 'rating_filter', 's' );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue view.
	foreach ( $_GET as $bashaer_key => $bashaer_value ) {
		$bashaer_key = (string) $bashaer_key;

		if ( in_array( $bashaer_key, $blocked, true ) || str_starts_with( $bashaer_key, 'filter_' ) || str_starts_with( $bashaer_key, 'query_type_' ) ) {
			if ( is_array( $bashaer_value ) || '' !== (string) $bashaer_value ) {
				return false;
			}
		}
	}

	return true;
}

/**
 * Four columns at the widest breakpoint.
 *
 * The grid itself is CSS. This only keeps the columns-4 class WooCommerce
 * prints on ul.products honest for anything that reads it.
 *
 * @return int
 */
function bashaer_loop_shop_columns() {
	return 4;
}
add_filter( 'loop_shop_columns', 'bashaer_loop_shop_columns', 20 );

/**
 * Breadcrumb wrapper and separator.
 *
 * @param array $defaults Breadcrumb arguments.
 * @return array
 */
function bashaer_breadcrumb_defaults( $defaults ) {
	$defaults['delimiter']   = '<span class="mx-2 text-line" aria-hidden="true">/</span>';
	$defaults['wrap_before'] = '<nav class="bsh-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'bashaer' ) . '"><div class="bsh-container">';
	$defaults['wrap_after']  = '</div></nav>';

	return $defaults;
}
add_filter( 'woocommerce_breadcrumb_defaults', 'bashaer_breadcrumb_defaults' );

/*
 * Archive header.
 *
 * WooCommerce's own header only renders on taxonomy archives and carries no
 * product count, so it is replaced wholesale. Both hooks it exposes are kept.
 */
remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header' );

/**
 * Short muted loops for a category and its children.
 *
 * A child such as sneakers uses the shoes clip. Unknown categories stay on
 * the plain text header.
 *
 * @return array<string, string> Category slug to a file in assets/videos.
 */
function bashaer_category_hero_map() {
	return array(
		'shoes'       => 'shoes-hero.mp4',
		'sandals'     => 'shoes-hero.mp4',
		'women'       => 'women-hero.mp4',
		'bags'        => 'bags-hero.mp4',
		'handbags'    => 'bags-hero.mp4',
		'wallets'     => 'bags-hero.mp4',
		'furniture'   => 'furniture-hero.mp4',
		'swing-chair'   => 'furniture-hero.mp4',
		'hanging-chairs' => 'furniture-hero.mp4',
		'decor'       => 'furniture-hero.mp4',
		'household'   => 'household-hero.mp4',
		'clothing'    => 'clothing-hero.mp4',
		'bedding'     => 'bedding-hero.mp4',
	);
}

/**
 * Video file for a category, walking up to a mapped parent.
 *
 * @param WP_Term|null $bashaer_term Category being viewed.
 * @return string File name, or empty when this category has no clip.
 */
function bashaer_category_hero_file( $bashaer_term ) {
	$map   = bashaer_category_hero_map();
	$guard = 0;

	while ( $bashaer_term instanceof WP_Term && $guard < 6 ) {
		$slug = $bashaer_term->slug;

		if ( isset( $map[ $slug ] ) && file_exists( get_theme_file_path( 'assets/videos/' . $map[ $slug ] ) ) ) {
			return $map[ $slug ];
		}

		if ( ! $bashaer_term->parent ) {
			break;
		}

		$bashaer_term = get_term( (int) $bashaer_term->parent, 'product_cat' );

		if ( is_wp_error( $bashaer_term ) ) {
			break;
		}

		++$guard;
	}

	return '';
}

/**
 * Whether the current category archive should open with a video banner.
 *
 * @return bool
 */
function bashaer_show_category_hero() {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
		return false;
	}

	return '' !== bashaer_category_hero_file( get_queried_object() );
}

/**
 * Looping video banner above a category catalogue.
 */
function bashaer_category_hero() {
	if ( ! bashaer_show_category_hero() ) {
		return;
	}

	get_template_part( 'template-parts/category', 'hero' );
}
add_action( 'woocommerce_shop_loop_header', 'bashaer_category_hero', 5 );

/**
 * Title, description and product count above the grid.
 */
function bashaer_shop_loop_header() {
	$total        = (int) wc_get_loop_prop( 'total' );
	$bashaer_hero = bashaer_show_category_hero();

	ob_start();

	/**
	 * Hook: woocommerce_archive_description.
	 *
	 * @hooked woocommerce_taxonomy_archive_description - 10
	 * @hooked woocommerce_product_archive_description - 10
	 */
	do_action( 'woocommerce_archive_description' );

	$description          = trim( (string) ob_get_clean() );
	$bashaer_show_title   = apply_filters( 'woocommerce_show_page_title', true ) && ! $bashaer_hero;
	$bashaer_header_class = 'bsh-archive-header woocommerce-products-header';

	if ( $bashaer_hero ) {
		$bashaer_header_class .= ' bsh-archive-header--after-hero';
	}

	if ( ! $bashaer_show_title && '' === $description && $total < 1 ) {
		return;
	}
	?>
	<header class="<?php echo esc_attr( $bashaer_header_class ); ?>">
		<div class="bsh-container">
			<?php
			/**
			 * Hook: woocommerce_show_page_title.
			 *
			 * @since 2.0.6
			 */
			if ( $bashaer_show_title ) :
				?>
				<?php if ( function_exists( 'bashaer_is_brand_archive' ) && bashaer_is_brand_archive() ) : ?>
					<p class="bsh-brand-kicker"><?php esc_html_e( 'Brand', 'bashaer' ); ?></p>
				<?php endif; ?>
				<h1 class="bsh-archive-title woocommerce-products-header__title page-title"><?php woocommerce_page_title(); ?></h1>
				<?php
			endif;
			?>

			<?php if ( '' !== $description ) : ?>
				<div class="bsh-archive-desc">
					<?php echo $description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the callbacks on woocommerce_archive_description. ?>
				</div>
			<?php endif; ?>

			<?php if ( $total > 0 ) : ?>
				<p class="bsh-archive-count">
					<?php
					printf(
						/* translators: %s: number of products in this archive. */
						esc_html( _n( '%s product', '%s products', $total, 'bashaer' ) ),
						esc_html( number_format_i18n( $total ) )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
	</header>
	<?php
}
add_action( 'woocommerce_shop_loop_header', 'bashaer_shop_loop_header' );

/**
 * Child categories on a parent archive, or the rest of the department on a child.
 *
 * Every category in the department stays one tap away, including ones that do
 * not have products yet.
 */
function bashaer_category_department_nav() {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
		return;
	}

	$bashaer_term = get_queried_object();

	if ( ! $bashaer_term instanceof WP_Term ) {
		return;
	}

	$bashaer_links = array();
	$bashaer_kids  = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => (int) $bashaer_term->term_id,
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( ! is_wp_error( $bashaer_kids ) && $bashaer_kids ) {
		foreach ( $bashaer_kids as $bashaer_child ) {
			if ( ! $bashaer_child instanceof WP_Term || bashaer_is_empty_storefront_category( $bashaer_child ) ) {
				continue;
			}

			$bashaer_url = get_term_link( $bashaer_child );

			if ( is_wp_error( $bashaer_url ) ) {
				continue;
			}

			$bashaer_links[] = array(
				'url'     => $bashaer_url,
				'label'   => $bashaer_child->name,
				'count'   => (int) $bashaer_child->count,
				'current' => false,
			);
		}
	} elseif ( (int) $bashaer_term->parent > 0 ) {
		$bashaer_parent = get_term( (int) $bashaer_term->parent, 'product_cat' );

		if ( $bashaer_parent instanceof WP_Term && ! is_wp_error( $bashaer_parent ) ) {
			$bashaer_parent_url = get_term_link( $bashaer_parent );

			if ( ! is_wp_error( $bashaer_parent_url ) ) {
				$bashaer_links[] = array(
					'url'     => $bashaer_parent_url,
					'label'   => sprintf(
						/* translators: %s: parent category name. */
						__( 'All %s', 'bashaer' ),
						$bashaer_parent->name
					),
					'count'   => (int) $bashaer_parent->count,
					'current' => false,
				);
			}
		}

		$bashaer_siblings = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => (int) $bashaer_term->parent,
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( ! is_wp_error( $bashaer_siblings ) ) {
			foreach ( $bashaer_siblings as $bashaer_sibling ) {
				if ( ! $bashaer_sibling instanceof WP_Term || bashaer_is_empty_storefront_category( $bashaer_sibling ) ) {
					continue;
				}

				$bashaer_url = get_term_link( $bashaer_sibling );

				if ( is_wp_error( $bashaer_url ) ) {
					continue;
				}

				$bashaer_links[] = array(
					'url'     => $bashaer_url,
					'label'   => $bashaer_sibling->name,
					'count'   => (int) $bashaer_sibling->count,
					'current' => (int) $bashaer_sibling->term_id === (int) $bashaer_term->term_id,
				);
			}
		}
	}

	if ( ! $bashaer_links ) {
		return;
	}
	?>
	<nav class="bsh-cat-nav" aria-label="<?php esc_attr_e( 'Categories', 'bashaer' ); ?>">
		<ul>
			<?php foreach ( $bashaer_links as $bashaer_link ) : ?>
				<li>
					<a href="<?php echo esc_url( $bashaer_link['url'] ); ?>"<?php echo $bashaer_link['current'] ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $bashaer_link['label'] ); ?>
						<span class="bsh-cat-nav-count"><?php echo esc_html( number_format_i18n( (int) $bashaer_link['count'] ) ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php
}
add_action( 'woocommerce_before_shop_loop', 'bashaer_category_department_nav', 12 );

/**
 * Attribute filters for the shop and category archives. Size comes first.
 *
 * Chips use WooCommerce's own layered-nav query vars, so the catalogue query
 * does the filtering. Price uses min_price and max_price, which WooCommerce
 * already reads.
 */
function bashaer_catalog_filters() {
	if ( ! bashaer_is_product_archive() || is_search() ) {
		return;
	}

	$groups = bashaer_catalog_filter_groups();

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue filters.
	$min_price = isset( $_GET['min_price'] ) ? wc_clean( wp_unslash( $_GET['min_price'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$max_price = isset( $_GET['max_price'] ) ? wc_clean( wp_unslash( $_GET['max_price'] ) ) : '';

	if ( is_array( $min_price ) ) {
		$min_price = '';
	}

	if ( is_array( $max_price ) ) {
		$max_price = '';
	}

	$action = bashaer_catalog_ordering_action_url();

	$bashaer_size_slug    = bashaer_selected_shoe_size();
	$bashaer_active_count = ( '' !== (string) $min_price || '' !== (string) $max_price ) ? 1 : 0;
	$bashaer_clear_keys   = array( 'min_price', 'max_price', 'filter_shoe_size', 'paged', 'product-page' );

	if ( '' !== $bashaer_size_slug ) {
		++$bashaer_active_count;
	}

	foreach ( $groups as $bashaer_group ) {
		$bashaer_clear_keys[] = $bashaer_group['query_key'];
		$bashaer_clear_keys[] = $bashaer_group['type_key'];

		foreach ( $bashaer_group['terms'] as $bashaer_term ) {
			if ( $bashaer_term instanceof WP_Term && bashaer_filter_term_active( $bashaer_group['query_key'], $bashaer_term->slug ) ) {
				++$bashaer_active_count;
			}
		}
	}

	if ( ! $groups && ! $bashaer_active_count && (int) wc_get_loop_prop( 'total' ) < 2 ) {
		return;
	}
	?>
	<details class="bsh-filters-details" data-bsh-filters-details<?php echo $bashaer_active_count ? ' open data-has-active' : ''; ?>>
		<summary class="bsh-filters-toggle">
			<?php bashaer_icon( 'filter', 'h-4 w-4' ); ?>
			<span><?php esc_html_e( 'Filters', 'bashaer' ); ?></span>
			<?php if ( $bashaer_active_count ) : ?>
				<span class="bsh-filters-count"><?php echo esc_html( number_format_i18n( $bashaer_active_count ) ); ?></span>
			<?php endif; ?>
			<?php bashaer_icon( 'chevron-down', 'bsh-filters-chevron h-4 w-4' ); ?>
		</summary>

	<form class="bsh-filters" method="get" action="<?php echo esc_url( $action ); ?>">
		<?php if ( $bashaer_active_count ) : ?>
			<p class="bsh-filters-clear">
				<a href="<?php echo esc_url( remove_query_arg( $bashaer_clear_keys ) ); ?>"><?php esc_html_e( 'Clear all filters', 'bashaer' ); ?></a>
			</p>
		<?php endif; ?>

		<?php foreach ( $groups as $bashaer_group ) : ?>
			<fieldset class="bsh-filter">
				<legend class="bsh-filter-legend"><?php echo esc_html( $bashaer_group['label'] ); ?></legend>
				<div class="bsh-filter-options">
					<?php foreach ( $bashaer_group['terms'] as $bashaer_term ) : ?>
						<?php
						if ( ! $bashaer_term instanceof WP_Term ) {
							continue;
						}

						$bashaer_active = bashaer_filter_term_active( $bashaer_group['query_key'], $bashaer_term->slug );
						?>
						<a
							class="bsh-filter-chip<?php echo $bashaer_active ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( bashaer_filter_chip_url( $bashaer_group, $bashaer_term->slug ) ); ?>"
							<?php echo $bashaer_active ? 'aria-current="true"' : ''; ?>
						>
							<?php echo esc_html( $bashaer_term->name ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>

		<?php bashaer_catalog_size_filter( $bashaer_size_slug ); ?>

		<fieldset class="bsh-filter bsh-filter-price">
			<legend class="bsh-filter-legend"><?php esc_html_e( 'Price', 'bashaer' ); ?></legend>
			<div class="bsh-filter-price-row">
				<label class="screen-reader-text" for="bsh-min-price"><?php esc_html_e( 'Minimum price', 'bashaer' ); ?></label>
				<input class="bsh-input" id="bsh-min-price" type="number" inputmode="numeric" min="0" name="min_price" placeholder="<?php esc_attr_e( 'Min', 'bashaer' ); ?>" value="<?php echo esc_attr( (string) $min_price ); ?>">
				<label class="screen-reader-text" for="bsh-max-price"><?php esc_html_e( 'Maximum price', 'bashaer' ); ?></label>
				<input class="bsh-input" id="bsh-max-price" type="number" inputmode="numeric" min="0" name="max_price" placeholder="<?php esc_attr_e( 'Max', 'bashaer' ); ?>" value="<?php echo esc_attr( (string) $max_price ); ?>">
				<button class="bsh-btn" type="submit"><?php esc_html_e( 'Apply', 'bashaer' ); ?></button>
			</div>
		</fieldset>

		<?php wc_query_string_form_fields( null, array( 'min_price', 'max_price', 'paged', 'product-page' ) ); ?>
	</form>
	</details>
	<?php
}
add_action( 'woocommerce_before_shop_loop', 'bashaer_catalog_filters', 15 );

/**
 * One toolbar row holding the filter toggle and the sort control.
 */
function bashaer_catalog_toolbar_open() {
	echo '<div class="bsh-toolbar">';
}
add_action( 'woocommerce_before_shop_loop', 'bashaer_catalog_toolbar_open', 14 );

/**
 * Close the toolbar row.
 */
function bashaer_catalog_toolbar_close() {
	echo '</div>';
}
add_action( 'woocommerce_before_shop_loop', 'bashaer_catalog_toolbar_close', 31 );

/**
 * Filter groups in shopper order: size, then colour.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_catalog_filter_groups() {
	$groups = array();

	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		$wanted = array(
			'size'   => __( 'Size', 'bashaer' ),
			'color'  => __( 'Colour', 'bashaer' ),
			'colour' => __( 'Colour', 'bashaer' ),
		);

		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$name = isset( $attribute->attribute_name ) ? strtolower( (string) $attribute->attribute_name ) : '';

			if ( ! isset( $wanted[ $name ] ) || 'size' === $name ) {
				continue;
			}

			$taxonomy = wc_attribute_taxonomy_name( $name );

			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => true,
				)
			);

			if ( is_wp_error( $terms ) || ! $terms ) {
				continue;
			}

			$groups[ $name ] = array(
				'label'      => $wanted[ $name ],
				'taxonomy'   => $taxonomy,
				'query_key'  => 'filter_' . $name,
				'type_key'   => 'query_type_' . $name,
				'terms'      => $terms,
			);
		}
	}

	$order  = array( 'size', 'color', 'colour' );
	$sorted = array();

	foreach ( $order as $key ) {
		if ( isset( $groups[ $key ] ) && ! ( 'colour' === $key && isset( $sorted['color'] ) ) ) {
			$sorted[] = $groups[ $key ];
		}
	}

	return $sorted;
}

/**
 * Whether a filter chip is the one currently applied.
 *
 * @param string $query_key Query var.
 * @param string $slug      Term slug.
 * @return bool
 */
function bashaer_filter_term_active( $query_key, $slug ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue filter.
	$raw = isset( $_GET[ $query_key ] ) ? wc_clean( wp_unslash( $_GET[ $query_key ] ) ) : '';

	if ( is_array( $raw ) ) {
		$raw = implode( ',', $raw );
	}

	$selected = array_filter( array_map( 'sanitize_title', explode( ',', (string) $raw ) ) );

	return in_array( $slug, $selected, true );
}

/**
 * Toggle one term in the current filter URL.
 *
 * @param array  $group Filter group.
 * @param string $slug  Term slug.
 * @return string
 */
function bashaer_filter_chip_url( $group, $slug ) {
	$key = (string) $group['query_key'];

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue filter.
	$raw = isset( $_GET[ $key ] ) ? wc_clean( wp_unslash( $_GET[ $key ] ) ) : '';

	if ( is_array( $raw ) ) {
		$raw = implode( ',', $raw );
	}

	$selected = array_values( array_filter( array_map( 'sanitize_title', explode( ',', (string) $raw ) ) ) );

	if ( in_array( $slug, $selected, true ) ) {
		$selected = array_values( array_diff( $selected, array( $slug ) ) );
	} else {
		$selected[] = $slug;
	}

	$url = bashaer_catalog_ordering_action_url();
	$keep = array();

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue filter.
	foreach ( $_GET as $param => $value ) {
		$param = (string) $param;

		if ( in_array( $param, array( $key, 'paged', 'product-page' ), true ) ) {
			continue;
		}

		if ( ! empty( $group['type_key'] ) && $param === (string) $group['type_key'] ) {
			continue;
		}

		if ( is_array( $value ) ) {
			continue;
		}

		$keep[ $param ] = wc_clean( wp_unslash( $value ) );
	}

	if ( $keep ) {
		$url = add_query_arg( $keep, $url );
	}

	if ( $selected ) {
		$url = add_query_arg( $key, implode( ',', $selected ), $url );

		if ( ! empty( $group['type_key'] ) ) {
			$url = add_query_arg( (string) $group['type_key'], 'or', $url );
		}
	}

	return $url;
}

/**
 * Shoe size currently selected on an archive, as a slug such as us-7-5.
 *
 * @return string
 */
function bashaer_selected_shoe_size() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue filter.
	$raw = isset( $_GET['filter_shoe_size'] ) ? wc_clean( wp_unslash( $_GET['filter_shoe_size'] ) ) : '';

	if ( is_array( $raw ) ) {
		$raw = (string) reset( $raw );
	}

	return sanitize_title( (string) $raw );
}

/**
 * Footwear product ids grouped by the size label parsed from the title or pa_size.
 *
 * @return array<string, array{label: string, ids: int[]}>
 */
function bashaer_catalog_size_index() {
	$cached = get_transient( 'bashaer_size_index_v1' );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$index = array();

	if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'bashaer_product_card_sizes' ) ) {
		return $index;
	}

	$ids = wc_get_products(
		array(
			'limit'      => -1,
			'status'     => 'publish',
			'return'     => 'ids',
			'visibility' => 'catalog',
		)
	);

	foreach ( array_map( 'intval', is_array( $ids ) ? $ids : array() ) as $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product instanceof WC_Product ) {
			continue;
		}

		foreach ( bashaer_product_card_sizes( $product ) as $label ) {
			$slug = sanitize_title( $label );

			if ( '' === $slug ) {
				continue;
			}

			if ( ! isset( $index[ $slug ] ) ) {
				$index[ $slug ] = array(
					'label' => $label,
					'ids'   => array(),
				);
			}

			$index[ $slug ]['ids'][] = $product_id;
		}
	}

	uksort(
		$index,
		static function ( $left, $right ) use ( $index ) {
			return bashaer_compare_shoe_size_labels( $index[ $left ]['label'], $index[ $right ]['label'] );
		}
	);

	set_transient( 'bashaer_size_index_v1', $index, HOUR_IN_SECONDS );

	return $index;
}

/**
 * US, then UK, then EU, and the number within each.
 *
 * @param string $left  Label.
 * @param string $right Label.
 * @return int
 */
function bashaer_compare_shoe_size_labels( $left, $right ) {
	$rank = array(
		'US' => 0,
		'UK' => 1,
		'EU' => 2,
	);

	$read = static function ( $label ) use ( $rank ) {
		$system = 'ZZ';
		$number = 0.0;

		if ( preg_match( '/^(US|UK|EU)\s+([0-9.]+)/i', $label, $match ) ) {
			$system = strtoupper( $match[1] );
			$number = (float) $match[2];
		}

		return array( $rank[ $system ] ?? 9, $number, $label );
	};

	$a = $read( $left );
	$b = $read( $right );

	return $a[0] <=> $b[0] ?: ( $a[1] <=> $b[1] ?: strcasecmp( $a[2], $b[2] ) );
}

/**
 * Size chips belong on the shop and on footwear categories, not on furniture or household.
 *
 * @return bool
 */
function bashaer_show_shoe_size_filter() {
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}

	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
		return false;
	}

	$term = get_queried_object();

	if ( ! $term instanceof WP_Term ) {
		return false;
	}

	$shoe = array( 'shoes', 'sandals', 'sneakers', 'trainers', 'training-shoes', 'training', 'joggers', 'slides', 'loafers', 'boots', 'men', 'women' );

	if ( in_array( $term->slug, $shoe, true ) ) {
		return true;
	}

	foreach ( get_ancestors( $term->term_id, 'product_cat' ) as $ancestor_id ) {
		$ancestor = get_term( (int) $ancestor_id, 'product_cat' );

		if ( $ancestor instanceof WP_Term && in_array( $ancestor->slug, $shoe, true ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Filter by size chips. Uses sizes found on footwear, including titles, until pa_size is filled in.
 *
 * @param string $selected Selected slug.
 */
function bashaer_catalog_size_filter( $selected ) {
	if ( ! bashaer_show_shoe_size_filter() ) {
		return;
	}

	$index = bashaer_catalog_size_index();

	if ( ! $index ) {
		return;
	}
	?>
	<fieldset class="bsh-filter">
		<legend class="bsh-filter-legend"><?php esc_html_e( 'Filter by size', 'bashaer' ); ?></legend>
		<div class="bsh-filter-options">
			<?php foreach ( $index as $slug => $row ) : ?>
				<?php $active = $selected === $slug; ?>
				<a
					class="bsh-filter-chip<?php echo $active ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( bashaer_shoe_size_chip_url( $slug, $active ) ); ?>"
					<?php echo $active ? 'aria-current="true"' : ''; ?>
				>
					<?php echo esc_html( $row['label'] ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<?php
}

/**
 * Toggle one shoe size on the current archive URL.
 *
 * @param string $slug   Size slug.
 * @param bool   $active Whether it is already selected.
 * @return string
 */
function bashaer_shoe_size_chip_url( $slug, $active ) {
	$url  = bashaer_catalog_ordering_action_url();
	$keep = array();

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalogue filter.
	foreach ( $_GET as $param => $value ) {
		$param = (string) $param;

		if ( in_array( $param, array( 'filter_shoe_size', 'paged', 'product-page' ), true ) || is_array( $value ) ) {
			continue;
		}

		$keep[ $param ] = wc_clean( wp_unslash( $value ) );
	}

	if ( $keep ) {
		$url = add_query_arg( $keep, $url );
	}

	if ( ! $active ) {
		$url = add_query_arg( 'filter_shoe_size', $slug, $url );
	}

	return $url;
}

/**
 * Narrow the catalogue to the selected shoe size.
 *
 * @param WP_Query $query Product query.
 */
function bashaer_filter_catalog_shoe_size( $query ) {
	if ( ! $query instanceof WP_Query ) {
		return;
	}

	$slug = bashaer_selected_shoe_size();

	if ( '' === $slug ) {
		return;
	}

	$index = bashaer_catalog_size_index();
	$ids   = isset( $index[ $slug ]['ids'] ) ? $index[ $slug ]['ids'] : array();
	$have  = $query->get( 'post__in' );

	if ( is_array( $have ) && $have ) {
		$ids = array_values( array_intersect( array_map( 'intval', $have ), $ids ) );
	}

	$query->set( 'post__in', $ids ? $ids : array( 0 ) );
}
add_action( 'woocommerce_product_query', 'bashaer_filter_catalog_shoe_size', 20 );

/*
 * Sorting.
 *
 * The result count moved into the archive header, and the sort control is our
 * own form rather than WooCommerce's, so both defaults come off.
 */
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );

/**
 * Sort dropdown.
 *
 * A plain GET form. It works with no JavaScript at all: the Apply button
 * submits it, and CSS hides that button once archive-sort.js has taken over
 * and started submitting on change.
 */
function bashaer_catalog_ordering() {
	if ( ! wc_get_loop_prop( 'is_paginated' ) || ! woocommerce_products_will_display() ) {
		return;
	}

	$options = array(
		'menu_order' => __( 'Default', 'bashaer' ),
		'price'      => __( 'Price: low to high', 'bashaer' ),
		'price-desc' => __( 'Price: high to low', 'bashaer' ),
		'date'       => __( 'Newest', 'bashaer' ),
		'popularity' => __( 'Popularity', 'bashaer' ),
	);

	if ( is_search() ) {
		unset( $options['menu_order'] );

		$options = array( 'relevance' => __( 'Relevance', 'bashaer' ) ) + $options;
	}

	/** This filter is documented in woocommerce/includes/wc-template-functions.php */
	$options = (array) apply_filters( 'woocommerce_catalog_orderby', $options );

	if ( empty( $options ) ) {
		return;
	}

	$current = bashaer_current_catalog_orderby();

	if ( ! isset( $options[ $current ] ) ) {
		$current = (string) key( $options );
	}
	?>
	<div class="bsh-loop-bar">
		<form class="bsh-sort" method="get" action="<?php echo esc_url( bashaer_catalog_ordering_action_url() ); ?>">
			<label class="bsh-sort-label" for="bsh-orderby"><?php esc_html_e( 'Sort', 'bashaer' ); ?></label>

			<select name="orderby" id="bsh-orderby" class="bsh-sort-select" data-bsh-sort>
				<?php foreach ( $options as $bashaer_value => $bashaer_label ) : ?>
					<option value="<?php echo esc_attr( $bashaer_value ); ?>" <?php selected( $current, $bashaer_value ); ?>>
						<?php echo esc_html( $bashaer_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<button type="submit" class="bsh-sort-go"><?php esc_html_e( 'Apply', 'bashaer' ); ?></button>

			<input type="hidden" name="paged" value="1" />
			<?php // Carries the rest of the query string, minus anything that would fight the new sort. ?>
			<?php wc_query_string_form_fields( null, array( 'orderby', 'submit', 'paged', 'product-page' ) ); ?>
		</form>
	</div>
	<?php
}
add_action( 'woocommerce_before_shop_loop', 'bashaer_catalog_ordering', 30 );

/**
 * The catalog sort key in effect for this request.
 *
 * Returns the user-facing key such as menu_order or price-desc, not the
 * WP_Query orderby WooCommerce derives from it.
 *
 * @return string
 */
function bashaer_current_catalog_orderby() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sort preference from a GET form.
	$orderby = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : '';

	if ( is_array( $orderby ) ) {
		$orderby = (string) reset( $orderby );
	}

	if ( '' === $orderby ) {
		/** This filter is documented in woocommerce/includes/class-wc-query.php */
		$orderby = is_search()
			? 'relevance'
			: (string) apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'date' ) );
	}

	return (string) $orderby;
}

/**
 * Newest first, ahead of the Customizer catalog setting.
 *
 * @param string $orderby Saved default.
 * @return string
 */
function bashaer_default_catalog_orderby( $orderby ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $orderby;
	}

	return 'date';
}
add_filter( 'woocommerce_default_catalog_orderby', 'bashaer_default_catalog_orderby', 99 );

/**
 * Unpaginated URL the sort form posts back to.
 *
 * Pretty permalinks keep the page number in the path (/shop/page/2/), so a
 * form with no action would sort page 2 rather than start the new order from
 * the first page.
 *
 * @return string
 */
function bashaer_catalog_ordering_action_url() {
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$link = get_term_link( get_queried_object() );

		if ( ! is_wp_error( $link ) ) {
			return $link;
		}
	}

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return wc_get_page_permalink( 'shop' );
	}

	if ( is_search() ) {
		return home_url( '/' );
	}

	return get_pagenum_link( 1, false );
}

/*
 * Product card.
 *
 * The default loop wraps the whole card in one anchor and then puts the add to
 * cart button inside it. These come off so the anchor can be closed before any
 * control is printed.
 */
remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );

/**
 * Open the card.
 */
function bashaer_loop_card_open() {
	echo '<div class="bsh-loop-card">';
}
add_action( 'woocommerce_before_shop_loop_item', 'bashaer_loop_card_open', 5 );

/**
 * Open the anchor that covers the image, title and price.
 */
function bashaer_loop_link_open() {
	global $product;

	/** This filter is documented in woocommerce/includes/wc-template-functions.php */
	$link = apply_filters( 'woocommerce_loop_product_link', get_the_permalink(), $product );

	echo '<a class="woocommerce-LoopProduct-link woocommerce-loop-product__link bsh-loop-link" href="' . esc_url( $link ) . '">';
}
add_action( 'woocommerce_before_shop_loop_item', 'bashaer_loop_link_open', 10 );

/**
 * Product image, hover image and discount badge.
 */
function bashaer_loop_media() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$gallery_ids = $product->get_gallery_image_ids();
	$hover_id    = isset( $gallery_ids[0] ) ? (int) $gallery_ids[0] : 0;
	$room_id     = bashaer_furniture_room_image_id( $product );
	?>
	<span class="bsh-loop-media">
		<?php
		// The title next to it carries the product name, so the image is decorative.
		$loop_index = (int) wc_get_loop_prop( 'loop' );
		$has_hero   = function_exists( 'bashaer_show_category_hero' ) && bashaer_show_category_hero();
		$eager      = ! $has_hero && 1 === $loop_index;
		$image_attr = array(
			'class'    => 'bsh-loop-img',
			'sizes'    => '(min-width: 1024px) 300px, 45vw',
			'alt'      => $product->get_name(),
			'loading'  => $eager ? 'eager' : 'lazy',
			'decoding' => 'async',
			'width'    => 600,
			'height'   => 600,
		);

		if ( $eager ) {
			$image_attr['fetchpriority'] = 'high';
		}

		$featured_id = (int) $product->get_image_id();

		if ( $featured_id > 0 ) {
			echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the attributes.
				$featured_id,
				BASHAER_SIZE_CARD,
				false,
				$image_attr
			);

			if ( $room_id > 0 && $room_id !== $featured_id ) {
				$hover_id = $room_id;
			}
		} elseif ( $room_id > 0 ) {
			echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the attributes.
				$room_id,
				BASHAER_SIZE_CARD,
				false,
				$image_attr
			);
			$hover_id = 0;
		} else {
			echo $product->get_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the attributes.
				BASHAER_SIZE_CARD,
				$image_attr
			);
		}

		/*
		 * The hover image is display:none below md, and lazy, so a phone on 3G
		 * never spends a request on an image it can never reveal.
		 */
		if ( $hover_id > 0 ) {
			echo bashaer_defer_hover_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the attributes; helper only rewrites src.
				wp_get_attachment_image(
					$hover_id,
					BASHAER_SIZE_CARD,
					false,
					array(
						'class'       => 'bsh-loop-img-alt',
						'sizes'       => '(min-width: 1024px) 300px, 33vw',
						'alt'         => $product->get_name(),
						'aria-hidden' => 'true',
					)
				)
			);
		}

		woocommerce_show_product_loop_sale_flash();
		?>
	</span>
	<?php
}
add_action( 'woocommerce_before_shop_loop_item_title', 'bashaer_loop_media', 10 );

/**
 * Shoe size pill directly above the archive title.
 */
function bashaer_loop_size_above_title() {
	global $product;

	if ( function_exists( 'bashaer_product_card_size_badge' ) ) {
		bashaer_product_card_size_badge( $product );
	}
}
add_action( 'woocommerce_shop_loop_item_title', 'bashaer_loop_size_above_title', 5 );

/**
 * Room photograph for a furniture card, when the product has one beside its studio shot.
 *
 * @param WC_Product $product Product.
 * @return int Attachment id, or 0.
 */
function bashaer_furniture_room_image_id( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return 0;
	}

	$furniture = has_term( 'furniture', 'product_cat', $product->get_id() );

	if ( ! $furniture && function_exists( 'bashaer_sofa_is_product' ) ) {
		$furniture = bashaer_sofa_is_product( $product );
	}

	if ( ! $furniture && function_exists( 'bashaer_swing_product_is_customizable' ) ) {
		$furniture = bashaer_swing_product_is_customizable( $product );
	}

	if ( ! $furniture ) {
		return 0;
	}

	$gallery = $product->get_gallery_image_ids();

	return isset( $gallery[0] ) ? (int) $gallery[0] : 0;
}

/**
 * Close the anchor before any control is printed.
 */
function bashaer_loop_link_close() {
	echo '</a>';
}
add_action( 'woocommerce_after_shop_loop_item', 'bashaer_loop_link_close', 5 );

/**
 * Quick view control.
 *
 * Overlays the bottom of the image but is a sibling of the card anchor, never a
 * child of it. Hidden entirely without JavaScript, since it has nowhere to go.
 */
function bashaer_loop_quick_view() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	if ( function_exists( 'bashaer_needs_quick_view' ) && ! bashaer_needs_quick_view() ) {
		return;
	}
	?>
	<span class="bsh-quick-view-slot">
		<button
			type="button"
			class="bsh-quick-view"
			data-bsh-quick-view
			data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>"
			data-product-url="<?php echo esc_url( $product->get_permalink() ); ?>"
			aria-label="<?php echo esc_attr( sprintf( __( 'Quick view %s', 'bashaer' ), $product->get_name() ) ); ?>"
		>
			<?php bashaer_icon( 'eye', 'h-5 w-5' ); ?>
			<span class="bsh-quick-view-label"><?php esc_html_e( 'Quick view', 'bashaer' ); ?></span>
		</button>
	</span>
	<?php
}
add_action( 'woocommerce_after_shop_loop_item', 'bashaer_loop_quick_view', 6 );

/**
 * Open the add to cart row.
 */
function bashaer_loop_actions_open() {
	echo '<div class="bsh-loop-actions">';
}
add_action( 'woocommerce_after_shop_loop_item', 'bashaer_loop_actions_open', 8 );

/**
 * Save control on the card. The list itself lives in the browser.
 */
function bashaer_loop_wishlist() {
	global $product;

	if ( function_exists( 'bashaer_wishlist_button' ) ) {
		bashaer_wishlist_button( $product );
	}
}
add_action( 'woocommerce_after_shop_loop_item', 'bashaer_loop_wishlist', 11 );

/**
 * Close the add to cart row.
 */
function bashaer_loop_actions_close() {
	echo '</div>';
}
add_action( 'woocommerce_after_shop_loop_item', 'bashaer_loop_actions_close', 12 );

/**
 * Close the card.
 */
function bashaer_loop_card_close() {
	echo '</div>';
}
add_action( 'woocommerce_after_shop_loop_item', 'bashaer_loop_card_close', 20 );

/*
 * Load more in place of pagination.
 */
remove_action( 'woocommerce_after_shop_loop', 'woocommerce_pagination', 10 );

/**
 * Load more button, live region and the crawlable pagination fallback.
 */
function bashaer_loop_load_more() {
	if ( ! bashaer_is_product_archive_loop() ) {
		woocommerce_pagination();
		return;
	}

	$total        = (int) wc_get_loop_prop( 'total' );
	$total_pages  = (int) wc_get_loop_prop( 'total_pages' );
	$per_page     = (int) wc_get_loop_prop( 'per_page' );
	$current_page = max( 1, (int) wc_get_loop_prop( 'current_page' ) );
	$shown        = $per_page > 0 ? min( $total, $per_page * $current_page ) : $total;

	if ( $total < 1 ) {
		return;
	}
	?>
	<div class="bsh-loop-footer" data-bsh-load-more-region>
		<p class="bsh-loop-count" data-bsh-product-count>
			<?php
			printf(
				/* translators: 1: products shown, 2: total products. */
				esc_html__( 'Showing %1$s of %2$s', 'bashaer' ),
				esc_html( number_format_i18n( $shown ) ),
				esc_html( number_format_i18n( $total ) )
			);
			?>
		</p>

		<?php if ( $current_page < $total_pages ) : ?>
			<button type="button" class="bsh-load-more" data-bsh-load-more>
				<?php esc_html_e( 'Load more', 'bashaer' ); ?>
			</button>
		<?php endif; ?>

		<p class="bsh-loop-status" role="status" aria-live="polite" data-bsh-load-more-status></p>

		<?php
		/*
		 * Page 2 and beyond has to stay reachable without JavaScript, for
		 * visitors and for crawlers. CSS also hides this block once JS is
		 * running, for the case where scripts load but noscript is ignored.
		 */
		?>
		<noscript>
			<?php woocommerce_pagination(); ?>
		</noscript>
	</div>
	<?php
}
add_action( 'woocommerce_after_shop_loop', 'bashaer_loop_load_more', 10 );

/**
 * Enqueue the archive scripts.
 */
function bashaer_enqueue_archive_assets() {
	if ( ! bashaer_is_product_archive() ) {
		return;
	}

	wp_enqueue_script(
		'bashaer-archive-sort',
		get_theme_file_uri( 'src/js/archive-sort.js' ),
		array(),
		bashaer_asset_version( 'src/js/archive-sort.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	global $wp_query;

	if ( ! $wp_query instanceof WP_Query || (int) $wp_query->max_num_pages < 2 ) {
		return;
	}

	wp_enqueue_script(
		'bashaer-load-more',
		get_theme_file_uri( 'src/js/load-more.js' ),
		array(),
		bashaer_asset_version( 'src/js/load-more.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_localize_script( 'bashaer-load-more', 'bashaerProducts', bashaer_load_more_settings( $wp_query ) );
}
add_action( 'wp_enqueue_scripts', 'bashaer_enqueue_archive_assets' );

/**
 * Settings handed to load-more.js.
 *
 * The nonce travels in page HTML that LiteSpeed caches. It is only CSRF
 * hygiene on a read-only public endpoint, so load-more.js retries once without
 * it rather than leaving the button dead if a cached page outlives the nonce.
 *
 * @param WP_Query $query The archive query.
 * @return array
 */
function bashaer_load_more_settings( WP_Query $query ) {
	return array(
		'endpoint' => esc_url_raw( rest_url( 'bashaer/v1/products' ) ),
		'nonce'    => wp_create_nonce( 'wp_rest' ),
		'query'    => bashaer_archive_query_payload( $query ),
		'page'     => max( 1, (int) $query->get( 'paged' ) ),
		'maxPages' => (int) $query->max_num_pages,
		'total'    => (int) $query->found_posts,
		'perPage'  => (int) $query->get( 'posts_per_page' ),
		'pageBase' => esc_url_raw( str_replace( 999999999, '%#%', remove_query_arg( 'add-to-cart', get_pagenum_link( 999999999, false ) ) ) ),
		'i18n'     => array(
			'loadMore' => __( 'Load more', 'bashaer' ),
			'loading'  => __( 'Loading…', 'bashaer' ),
			'allShown' => __( 'All products shown', 'bashaer' ),
			'error'    => __( 'Could not load more products. Please try again.', 'bashaer' ),
			/* translators: 1: number of products shown so far, 2: total number of products. */
			'showing'  => __( 'Showing %1$s of %2$s', 'bashaer' ),
		),
	);
}

/**
 * The archive's own query vars, encoded for the load more endpoint.
 *
 * The parsed tax query is sent rather than the raw query vars: a
 * /product-category/shoes/ URL carries its term in product_cat, and only
 * WP_Query's parser turns that into a clause. Rebuilding a generic product
 * query here would quietly drop the category, the tag and every filter.
 *
 * The endpoint does not trust any of this. It validates every key against an
 * allowlist and rebuilds the visibility rules itself.
 *
 * @param WP_Query $query The archive query.
 * @return string Base64 encoded JSON.
 */
function bashaer_archive_query_payload( WP_Query $query ) {
	$vars = is_array( $query->query_vars ) ? $query->query_vars : array();

	// Catalog keys the endpoint will actually honour, overlaid so a category
	// slug in the URL survives as a tax_query rather than disappearing when
	// everything outside the allowlist is dropped.
	$vars['post_type']      = 'product';
	$vars['posts_per_page'] = (int) $query->get( 'posts_per_page' );
	$vars['orderby']        = bashaer_current_catalog_orderby();

	$search = $query->get( 's' );

	if ( is_string( $search ) && '' !== $search ) {
		$vars['s'] = $search;
	} else {
		unset( $vars['s'] );
	}

	if ( isset( $query->tax_query ) && ! empty( $query->tax_query->queries ) ) {
		$vars['tax_query'] = $query->tax_query->queries;
	}

	$meta_query = $query->get( 'meta_query' );

	if ( is_array( $meta_query ) && ! empty( $meta_query ) ) {
		$vars['meta_query'] = $meta_query;
	}

	$allowed = array( 'post_type', 'tax_query', 's', 'orderby', 'order', 'meta_query', 'posts_per_page' );
	$vars    = array_intersect_key( $vars, array_flip( $allowed ) );

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Transport encoding for a JSON payload, not obfuscation.
	return base64_encode( (string) wp_json_encode( $vars ) );
}
