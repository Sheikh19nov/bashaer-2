<?php
/**
 * Homepage category rows.
 *
 * One carousel per category, using the catalogue already built for the
 * storefront. The theme styles .bsh-catalog-group and .bsh-scroller; this
 * file only prints that markup and places it under the hero.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Use the first gallery photo when a product has no featured image.
 *
 * @param int        $image_id Attachment ID.
 * @param WC_Product $product  Product.
 * @return int
 */
function bashaer_product_image_id_fallback( $image_id, $product ) {
	$image_id = (int) $image_id;

	if ( $image_id > 0 || ! $product instanceof WC_Product ) {
		return $image_id;
	}

	$gallery = $product->get_gallery_image_ids();

	return ! empty( $gallery ) ? (int) $gallery[0] : 0;
}
add_filter( 'woocommerce_product_get_image_id', 'bashaer_product_image_id_fallback', 10, 2 );

/**
 * Attachment IDs to show on a catalogue card: featured, then gallery.
 *
 * @param WC_Product $product Product.
 * @return int[]
 */
function bashaer_product_card_image_ids( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return array();
	}

	$ids = array_merge(
		array( (int) $product->get_image_id() ),
		array_map( 'intval', $product->get_gallery_image_ids() )
	);

	$unique = array();

	foreach ( $ids as $id ) {
		if ( $id > 0 && ! isset( $unique[ $id ] ) ) {
			$unique[ $id ] = $id;
		}
	}

	return array_values( $unique );
}

/**
 * Print one product card.
 *
 * @param WC_Product $product Product.
 */
function bashaer_home_catalog_card( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$ids     = bashaer_product_card_image_ids( $product );
	$primary = $ids[0] ?? 0;
	$hover   = $ids[1] ?? 0;
	$name    = $product->get_name();
	$url     = $product->get_permalink();

	echo '<li class="bsh-scroller-item">';
	echo '<a class="bsh-card" href="' . esc_url( $url ) . '">';
	echo '<span class="bsh-card-media">';

	if ( $primary > 0 ) {
		echo wp_get_attachment_image(
			$primary,
			'woocommerce_thumbnail',
			false,
			array(
				'class'    => 'bsh-card-img',
				'alt'      => $name,
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	} else {
		echo wc_placeholder_img(
			'woocommerce_thumbnail',
			array(
				'class' => 'bsh-card-img',
				'alt'   => $name,
			)
		);
	}

	if ( $hover > 0 ) {
		$hover_src = wp_get_attachment_image_url( $hover, 'woocommerce_thumbnail' );

		if ( $hover_src ) {
			echo '<img class="bsh-card-img-alt" alt="" data-bsh-hover data-src="' . esc_url( $hover_src ) . '" width="600" height="600" decoding="async" />';
		}
	}

	echo '</span>';
	echo '<span class="bsh-card-name">' . esc_html( $name ) . '</span>';

	$price = $product->get_price_html();

	if ( $price ) {
		echo '<span class="bsh-card-price">' . wp_kses_post( $price ) . '</span>';
	}

	echo '</a></li>';
}

/**
 * Previous / next control for a scroller.
 *
 * @param string $direction prev|next.
 * @param string $label     Category name for the accessible name.
 */
function bashaer_home_catalog_scroller_button( $direction, $label ) {
	$is_next = 'next' === $direction;
	$path    = $is_next ? 'M9 6l6 6-6 6' : 'M15 6l-6 6 6 6';
	$text    = $is_next
		? sprintf( /* translators: %s: category name. */ __( 'Next %s', 'bashaer' ), $label )
		: sprintf( /* translators: %s: category name. */ __( 'Previous %s', 'bashaer' ), $label );

	echo '<button type="button" class="bsh-scroller-btn" data-bsh-scroller-' . esc_attr( $direction ) . ' aria-label="' . esc_attr( $text ) . '">';
	echo '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . esc_attr( $path ) . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
	echo '</button>';
}

/**
 * One horizontal row of product cards.
 *
 * @param WC_Product[] $products Products.
 * @param string       $label    Accessible name for the arrows.
 */
function bashaer_home_catalog_scroller( $products, $label ) {
	if ( ! $products ) {
		return;
	}

	echo '<div data-bsh-scroller>';
	echo '<div class="bsh-scroller-nav">';
	bashaer_home_catalog_scroller_button( 'prev', $label );
	bashaer_home_catalog_scroller_button( 'next', $label );
	echo '</div>';
	echo '<ul class="bsh-scroller bsh-scroller--in" data-bsh-scroller-track>';

	foreach ( $products as $product ) {
		bashaer_home_catalog_card( $product );
	}

	echo '</ul></div>';
}

/**
 * Homepage catalogue: one group per department, one carousel per category.
 */
function bashaer_render_home_catalog() {
	if ( ! function_exists( 'bashaer_get_category_catalog' ) ) {
		return;
	}

	$groups = bashaer_get_category_catalog();

	if ( ! $groups ) {
		return;
	}

	echo '<div class="bsh-home-catalog" id="bsh-home-catalog">';
	echo '<div class="bsh-container">';

	foreach ( $groups as $group ) {
		$sections = array();

		foreach ( $group['sections'] as $section ) {
			$products = array_values(
				array_filter(
					$section['products'] ?? array(),
					static function ( $product ) {
						return $product instanceof WC_Product;
					}
				)
			);

			if ( ! $products ) {
				continue;
			}

			$section['products'] = $products;
			$sections[]          = $section;
		}

		if ( ! $sections ) {
			continue;
		}

		$name  = (string) $group['name'];
		$url   = (string) $group['url'];
		$count = (int) $group['count'];
		$slug  = sanitize_html_class( (string) $group['slug'] );

		echo '<section class="bsh-catalog-group" id="catalog-' . esc_attr( $slug ) . '">';
		echo '<header class="bsh-catalog-head">';
		echo '<h2 class="bsh-catalog-title">';

		if ( $url ) {
			echo '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>';
		} else {
			echo esc_html( $name );
		}

		echo '</h2>';
		echo '<p class="bsh-catalog-count">' . esc_html(
			sprintf(
				/* translators: %d: number of products in the category. */
				_n( '%d product', '%d products', $count, 'bashaer' ),
				$count
			)
		) . '</p>';
		echo '</header>';

		$multiple = count( $sections ) > 1;

		foreach ( $sections as $section ) {
			$section_name = (string) $section['name'];
			$section_url  = (string) $section['url'];
			$show_sub     = $multiple || ! empty( $section['nested'] );

			if ( $show_sub ) {
				echo '<div class="bsh-catalog-sub">';
				echo '<h3 class="bsh-catalog-sub-title">';

				if ( $section_url ) {
					echo '<a href="' . esc_url( $section_url ) . '">' . esc_html( $section_name ) . '</a>';
				} else {
					echo esc_html( $section_name );
				}

				echo '</h3>';
			}

			bashaer_home_catalog_scroller( $section['products'], $show_sub ? $section_name : $name );

			if ( $show_sub ) {
				echo '</div>';
			}
		}

		echo '</section>';
	}

	echo '</div></div>';
}

/**
 * Catalogue markup, captured before the page buffer starts.
 *
 * A buffer callback must not call ob_start(); doing so discards the page.
 *
 * @return string
 */
function bashaer_home_catalog_markup() {
	static $markup = null;

	if ( null !== $markup ) {
		return $markup;
	}

	ob_start();
	bashaer_render_home_catalog();
	$markup = (string) ob_get_clean();

	return $markup;
}

/**
 * Whether the active theme prints the category rows on its own front page.
 *
 * @return bool
 */
function bashaer_theme_prints_home_catalog() {
	return '' !== locate_template( 'template-parts/category-catalog.php' );
}

/**
 * Capture the front page so the catalogue can be inserted under the hero.
 *
 * Skipped when the theme prints the rows itself: pre-rendering every card here
 * takes over a minute on an uncached request, and the injector would discard it.
 */
function bashaer_home_catalog_buffer_start() {
	if ( is_admin() || wp_doing_ajax() || is_feed() || ! is_front_page() || bashaer_theme_prints_home_catalog() ) {
		return;
	}

	$GLOBALS['bashaer_home_catalog_markup'] = bashaer_home_catalog_markup();
	ob_start( 'bashaer_home_catalog_inject' );
}
add_action( 'template_redirect', 'bashaer_home_catalog_buffer_start', 0 );

/**
 * Insert the category rows after the hero. Leave the page alone when the
 * theme already printed them.
 *
 * @param string $html Full front-page HTML.
 * @return string
 */
function bashaer_home_catalog_inject( $html ) {
	if ( ! is_string( $html ) || false !== strpos( $html, 'bsh-catalog-group' ) ) {
		return (string) $html;
	}

	$markup = isset( $GLOBALS['bashaer_home_catalog_markup'] )
		? (string) $GLOBALS['bashaer_home_catalog_markup']
		: '';

	if ( '' === trim( $markup ) ) {
		return $html;
	}

	$start = strpos( $html, 'bsh-hero-wrap' );

	if ( false === $start ) {
		$start = strpos( $html, 'class="site-main"' );
	}

	if ( false === $start ) {
		return $html;
	}

	$close = strpos( $html, '</section>', $start );

	if ( false === $close ) {
		return $html;
	}

	$close += strlen( '</section>' );

	return substr( $html, 0, $close ) . $markup . substr( $html, $close );
}

/**
 * Image fit for the catalogue cards. The theme sizes the media box; this
 * keeps every product photo filling it.
 */
function bashaer_home_catalog_assets() {
	if ( ! is_front_page() || bashaer_theme_prints_home_catalog() ) {
		return;
	}

	$rel  = 'assets/css/home-catalog.css';
	$path = BASHAER_FUNCTIONALITY_PATH . $rel;

	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_enqueue_style(
		'bashaer-home-catalog',
		BASHAER_FUNCTIONALITY_URL . $rel,
		array(),
		(string) filemtime( $path )
	);
}
add_action( 'wp_enqueue_scripts', 'bashaer_home_catalog_assets' );
