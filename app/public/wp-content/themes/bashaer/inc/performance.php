<?php
/**
 * Front-end performance: script scope, image sizes, resource hints, defer.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Catalog card size. 600×600, cropped.
 */
const BASHAER_SIZE_CARD = 'bashaer_card';

/**
 * Product/lot gallery size. 1200×1200, cropped.
 */
const BASHAER_SIZE_GALLERY = 'bashaer_gallery';

/**
 * Small square. 300×300, cropped. WordPress name: thumbnail.
 */
const BASHAER_SIZE_THUMB = 'thumbnail';

/**
 * Register the three sizes we actually print.
 */
function bashaer_register_image_sizes() {
	set_post_thumbnail_size( 300, 300, true );
	add_image_size( BASHAER_SIZE_CARD, 600, 600, true );
	add_image_size( BASHAER_SIZE_GALLERY, 1200, 1200, true );
}
add_action( 'after_setup_theme', 'bashaer_register_image_sizes', 11 );

/**
 * Drop every intermediate size we never output.
 *
 * @param array $sizes Size name => width/height/crop.
 * @return array
 */
function bashaer_limit_image_sizes( $sizes ) {
	if ( ! is_array( $sizes ) ) {
		return array();
	}

	$keep = array(
		'thumbnail'          => array(
			'width'  => 300,
			'height' => 300,
			'crop'   => true,
		),
		BASHAER_SIZE_CARD    => array(
			'width'  => 600,
			'height' => 600,
			'crop'   => true,
		),
		BASHAER_SIZE_GALLERY => array(
			'width'  => 1200,
			'height' => 1200,
			'crop'   => true,
		),
	);

	foreach ( $keep as $name => $args ) {
		if ( isset( $sizes[ $name ] ) && is_array( $sizes[ $name ] ) ) {
			$keep[ $name ] = array_merge( $sizes[ $name ], $args );
		}
	}

	return $keep;
}
add_filter( 'intermediate_image_sizes_advanced', 'bashaer_limit_image_sizes', 99 );

/**
 * Drop unused size names from the public list as well.
 *
 * @param array $sizes Size names.
 * @return array
 */
function bashaer_limit_image_size_names( $sizes ) {
	unset( $sizes );

	return array( 'thumbnail', BASHAER_SIZE_CARD, BASHAER_SIZE_GALLERY );
}
add_filter( 'intermediate_image_sizes', 'bashaer_limit_image_size_names', 99 );

/**
 * Align WooCommerce size requests with the three sizes above.
 *
 * @param array $size Width/height/crop.
 * @return array
 */
function bashaer_wc_image_size_card( $size ) {
	unset( $size );

	return array(
		'width'  => 600,
		'height' => 600,
		'crop'   => 1,
	);
}
add_filter( 'woocommerce_get_image_size_thumbnail', 'bashaer_wc_image_size_card' );

/**
 * @param array $size Width/height/crop.
 * @return array
 */
function bashaer_wc_image_size_gallery( $size ) {
	unset( $size );

	return array(
		'width'  => 1200,
		'height' => 1200,
		'crop'   => 1,
	);
}
add_filter( 'woocommerce_get_image_size_single', 'bashaer_wc_image_size_gallery' );

/**
 * @param array $size Width/height/crop.
 * @return array
 */
function bashaer_wc_image_size_thumb( $size ) {
	unset( $size );

	return array(
		'width'  => 300,
		'height' => 300,
		'crop'   => 1,
	);
}
add_filter( 'woocommerce_get_image_size_gallery_thumbnail', 'bashaer_wc_image_size_thumb' );

/**
 * Guarantee width and height on every attachment image we print.
 *
 * @param array        $attr       Attributes.
 * @param WP_Post      $attachment Attachment.
 * @param string|int[] $size       Size.
 * @return array
 */
function bashaer_image_dimensions( $attr, $attachment, $size ) {
	if ( ! is_array( $attr ) ) {
		$attr = array();
	}

	if ( ! empty( $attr['width'] ) && ! empty( $attr['height'] ) ) {
		return $attr;
	}

	$src = wp_get_attachment_image_src( $attachment->ID, $size );

	if ( ! is_array( $src ) || count( $src ) < 3 ) {
		return $attr;
	}

	if ( empty( $attr['width'] ) ) {
		$attr['width'] = (int) $src[1];
	}

	if ( empty( $attr['height'] ) ) {
		$attr['height'] = (int) $src[2];
	}

	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'bashaer_image_dimensions', 10, 3 );

/**
 * Pages where a visitor can add to the cart (AJAX fragments, add-to-cart JS).
 *
 * @return bool
 */
function bashaer_has_cart_interaction() {
	if ( is_admin() || ! function_exists( 'is_product' ) ) {
		return false;
	}

	if ( is_product() || is_cart() ) {
		return true;
	}

	return function_exists( 'bashaer_is_product_archive' ) && bashaer_is_product_archive();
}

/**
 * Shop, product, cart, checkout and account screens.
 *
 * @return bool
 */
function bashaer_is_woocommerce_surface() {
	if ( is_admin() || ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}

	return is_woocommerce() || is_cart() || is_checkout() || is_account_page();
}

/**
 * Archives (shop, taxonomy, product search), single product, homepage cards.
 *
 * @return bool
 */
function bashaer_needs_quick_view() {
	if ( is_admin() || ! function_exists( 'is_product' ) ) {
		return false;
	}

	if ( is_product() ) {
		return true;
	}

	return function_exists( 'bashaer_is_product_archive' ) && bashaer_is_product_archive();
}

/**
 * Drop WooCommerce scripts that this request cannot use.
 */
function bashaer_dequeue_unused_scripts() {
	if ( is_admin() ) {
		return;
	}

	/*
	 * Cart fragments hits admin-ajax on every page view and starts a session,
	 * which keeps a public page out of the cache. The header count and the
	 * drawer each have their own endpoint.
	 */
	wp_dequeue_script( 'wc-cart-fragments' );
	wp_deregister_script( 'wc-cart-fragments' );

	if ( ! bashaer_has_cart_interaction() ) {
		wp_dequeue_script( 'wc-add-to-cart' );
	}

	if ( bashaer_is_woocommerce_surface() ) {
		return;
	}

	$woo = array(
		'woocommerce',
		'wc-jquery-blockui',
		'jquery-blockui',
		'js-cookie',
		'wc-add-to-cart',
		'wc-cart-fragments',
		'wc-cart',
		'wc-checkout',
		'wc-single-product',
		'wc-add-to-cart-variation',
		'wc-password-strength-meter',
		'wc-country-select',
		'wc-address-i18n',
		'selectWoo',
		'sourcebuster-js',
		'wc-order-attribution',
		'zoom',
		'flexslider',
		'photoswipe',
		'photoswipe-ui-default',
		'prettyPhoto',
		'prettyPhoto-init',
	);

	foreach ( $woo as $handle ) {
		wp_dequeue_script( $handle );
		wp_dequeue_style( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'bashaer_dequeue_unused_scripts', 100 );

/**
 * WordPress preconnects s.w.org for emoji. We do not load third-party fonts or CDNs.
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Rel value.
 * @return array
 */
function bashaer_trim_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type || 'dns-prefetch' === $relation_type ) {
		return array();
	}

	return $urls;
}
add_filter( 'wp_resource_hints', 'bashaer_trim_resource_hints', 99, 2 );

/**
 * Inline the build-time critical CSS for header + hero.
 */
function bashaer_print_critical_css() {
	$partial = get_theme_file_path( 'template-parts/critical-css.php' );

	if ( is_readable( $partial ) ) {
		require $partial;
	}
}
add_action( 'wp_head', 'bashaer_print_critical_css', 1 );

/**
 * Self-hosted type: Hedvig Letters Serif for display, Geist for text.
 * Both files are latin subsets, so they are preloaded ahead of the stylesheet.
 */
function bashaer_print_fonts() {
	$fonts = array(
		array(
			'family' => 'Hedvig Letters Serif',
			'file'   => 'assets/fonts/hedvig-letters-serif-latin.woff2',
			'weight' => '400',
		),
		array(
			'family' => 'Geist',
			'file'   => 'assets/fonts/geist-latin.woff2',
			'weight' => '400 600',
		),
	);

	$faces = '';

	foreach ( $fonts as $font ) {
		if ( ! is_readable( get_theme_file_path( $font['file'] ) ) ) {
			continue;
		}

		$url = get_theme_file_uri( $font['file'] );

		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $url ) );

		$faces .= sprintf(
			'@font-face{font-family:"%1$s";src:url("%2$s") format("woff2");font-weight:%3$s;font-style:normal;font-display:swap}',
			$font['family'],
			esc_url( $url ),
			$font['weight']
		);
	}

	if ( '' !== $faces ) {
		echo '<style id="bashaer-fonts">' . $faces . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from fixed values and escaped URLs.
	}
}
add_action( 'wp_head', 'bashaer_print_fonts', 1 );

/**
 * Handles that must run before LiteSpeed's combined footer file, which is not
 * deferred and calls jQuery on its first line.
 *
 * @return string[]
 */
function bashaer_blocking_script_handles() {
	return array( 'jquery', 'jquery-core', 'jquery-migrate' );
}

/**
 * Scripts that have to run as the page is parsed.
 *
 * An inline script printed after a tag runs immediately. That file, and every
 * library it depends on, must already have run. Deferring only the file leaves
 * its dependency for later, so the inline call fails.
 *
 * @return string[]
 */
function bashaer_blocking_inline_handles() {
	$handles = bashaer_blocking_script_handles();
	global $wp_scripts;

	if ( ! $wp_scripts instanceof WP_Scripts ) {
		return $handles;
	}

	$blocking = array_fill_keys( $handles, true );
	$stack    = array();

	foreach ( array_keys( $wp_scripts->registered ) as $handle ) {
		if ( ! empty( $wp_scripts->get_data( $handle, 'after' ) ) ) {
			$stack[] = $handle;
		}
	}

	while ( $stack ) {
		$handle = array_pop( $stack );

		if ( isset( $blocking[ $handle ] ) ) {
			continue;
		}

		$blocking[ $handle ] = true;
		$deps                 = isset( $wp_scripts->registered[ $handle ] ) ? (array) $wp_scripts->registered[ $handle ]->deps : array();

		foreach ( $deps as $dep ) {
			if ( ! isset( $blocking[ $dep ] ) ) {
				$stack[] = $dep;
			}
		}
	}

	$handles = array_keys( $blocking );

	return $handles;
}

/**
 * Defer every Bashaer front-end script. The stylesheet stays render-blocking.
 *
 * @param string $tag    Script tag.
 * @param string $handle Handle.
 * @return string
 */
function bashaer_defer_scripts( $tag, $handle ) {
	if ( is_admin() || ! is_string( $tag ) || ! is_string( $handle ) || in_array( $handle, bashaer_blocking_inline_handles(), true ) ) {
		return $tag;
	}

	if ( false !== strpos( $tag, ' defer' ) || false !== strpos( $tag, ' type="module"' ) || false !== strpos( $tag, " type='module'" ) ) {
		return $tag;
	}

	return str_replace( ' src', ' defer src', $tag );
}
add_filter( 'script_loader_tag', 'bashaer_defer_scripts', 10, 2 );

/**
 * Mark registered front-end scripts as deferred so extra/inline data stays valid.
 */
function bashaer_defer_registered_scripts() {
	if ( is_admin() ) {
		return;
	}

	global $wp_scripts;

	if ( ! $wp_scripts instanceof WP_Scripts ) {
		return;
	}

	foreach ( array_keys( $wp_scripts->registered ) as $handle ) {
		if ( ! empty( $wp_scripts->registered[ $handle ]->extra['strategy'] ) || in_array( $handle, bashaer_blocking_inline_handles(), true ) ) {
			continue;
		}

		wp_script_add_data( $handle, 'strategy', 'defer' );
	}
}
add_action( 'wp_enqueue_scripts', 'bashaer_defer_registered_scripts', 999 );

/**
 * Drop jquery-migrate on the storefront. None of our scripts need it.
 *
 * @param WP_Scripts $scripts Script queue.
 */
function bashaer_drop_jquery_migrate( $scripts ) {
	if ( is_admin() || ! $scripts instanceof WP_Scripts || ! isset( $scripts->registered['jquery'] ) ) {
		return;
	}

	$scripts->registered['jquery']->deps = array_diff(
		$scripts->registered['jquery']->deps,
		array( 'jquery-migrate' )
	);
}
add_action( 'wp_default_scripts', 'bashaer_drop_jquery_migrate' );

/**
 * Theme file URL with a filemtime query, so a replaced video or image is fresh.
 *
 * @param string $relative Path relative to the theme root.
 * @return string
 */
function bashaer_static_uri( $relative ) {
	return add_query_arg( 'ver', bashaer_asset_version( $relative ), get_theme_file_uri( $relative ) );
}

/**
 * Poster for a hero clip. WebP when the compressed still exists.
 *
 * @param string $stem File name without an extension, e.g. "shoes-hero".
 * @return string URL, or empty when no still exists.
 */
function bashaer_poster_uri( $stem ) {
	$stem = (string) preg_replace( '/\.(jpe?g|png|webp|mp4)$/i', '', $stem );

	foreach ( array( 'webp', 'jpg' ) as $extension ) {
		$relative = 'assets/videos/posters/' . $stem . '.' . $extension;

		if ( is_readable( get_theme_file_path( $relative ) ) ) {
			return bashaer_static_uri( $relative );
		}
	}

	return '';
}

/**
 * Tell the browser about the first image before it reaches the hero markup.
 */
function bashaer_preload_lcp_image() {
	if ( is_admin() ) {
		return;
	}

	$uri = '';

	if ( is_front_page() ) {
		$uri = bashaer_poster_uri( 'shoes-hero' );
	} elseif ( function_exists( 'bashaer_show_category_hero' ) && bashaer_show_category_hero() && function_exists( 'bashaer_category_hero_file' ) ) {
		$uri = bashaer_poster_uri( bashaer_category_hero_file( get_queried_object() ) );
	}

	if ( '' === $uri ) {
		return;
	}

	echo '<link rel="preload" as="image" href="' . esc_url( $uri ) . '" fetchpriority="high">' . "\n";
}
add_action( 'wp_head', 'bashaer_preload_lcp_image', 2 );

/**
 * Prerender the link under the pointer. Cart, checkout and account stay out.
 */
function bashaer_speculation_rules() {
	if ( is_admin() ) {
		return;
	}

	$exclude = array(
		'/wp-admin/*',
		'/wp-login.php',
		'/*\\?*(^|&)add-to-cart=*',
	);

	if ( function_exists( 'wc_get_page_permalink' ) ) {
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
			$url  = wc_get_page_permalink( $page );
			$path = is_string( $url ) ? wp_parse_url( $url, PHP_URL_PATH ) : '';

			if ( is_string( $path ) && '' !== $path && '/' !== $path ) {
				$exclude[] = untrailingslashit( $path ) . '/*';
			}
		}
	}

	$rules = array(
		'prerender' => array(
			array(
				'where'     => array(
					'and' => array(
						array( 'href_matches' => '/*' ),
						array(
							'not' => array(
								'href_matches' => $exclude,
							),
						),
						array(
							'not' => array(
								'selector_matches' => '.add_to_cart_button, [data-bsh-minicart-open], [download]',
							),
						),
					),
				),
				'eagerness' => 'moderate',
			),
		),
	);

	echo '<script type="speculationrules">' . wp_json_encode( $rules ) . '</script>' . "\n";
}
add_action( 'wp_head', 'bashaer_speculation_rules', 3 );

/**
 * Second photo on a product card. The real address waits until hover.
 *
 * @param string $html Image tag from wp_get_attachment_image().
 * @return string
 */
function bashaer_defer_hover_image( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	$html = str_replace( ' srcset=', ' data-srcset=', $html );
	$html = str_replace( ' src=', ' data-src=', $html );

	if ( false === strpos( $html, 'data-bsh-hover' ) ) {
		$html = str_replace( '<img ', '<img data-bsh-hover ', $html );
	}

	return $html;
}

/**
 * Homepage rows. The id list is reused until a product or its stock changes.
 *
 * @param string $transient Transient name.
 * @param array  $args      wc_get_products() arguments.
 * @return WC_Product[]
 */
function bashaer_cached_products( $transient, $args ) {
	$ids = get_transient( $transient );

	if ( ! is_array( $ids ) ) {
		$products = wc_get_products( $args );
		$ids      = array();

		foreach ( $products as $product ) {
			if ( $product instanceof WC_Product ) {
				$ids[] = $product->get_id();
			}
		}

		set_transient( $transient, $ids, 15 * MINUTE_IN_SECONDS );

		return $products;
	}

	if ( ! $ids ) {
		return array();
	}

	$products = wc_get_products(
		array(
			'include' => $ids,
			'limit'   => count( $ids ),
			'status'  => 'publish',
			'orderby' => 'post__in',
		)
	);

	$order = array_flip( array_map( 'intval', $ids ) );

	usort(
		$products,
		static function ( $a, $b ) use ( $order ) {
			$left  = $a instanceof WC_Product ? ( $order[ $a->get_id() ] ?? 0 ) : 0;
			$right = $b instanceof WC_Product ? ( $order[ $b->get_id() ] ?? 0 ) : 0;

			return $left <=> $right;
		}
	);

	return $products;
}

/**
 * Drop the homepage product lists after a catalogue change.
 */
function bashaer_flush_home_product_cache() {
	delete_transient( 'bashaer_home_new_ids' );
	delete_transient( 'bashaer_home_last_ids' );
}
add_action( 'woocommerce_update_product', 'bashaer_flush_home_product_cache' );
add_action( 'woocommerce_product_set_stock', 'bashaer_flush_home_product_cache' );
add_action( 'woocommerce_product_set_stock_status', 'bashaer_flush_home_product_cache' );

/**
 * Front end does not need the heartbeat or the embed player.
 */
function bashaer_trim_front_scripts() {
	if ( is_admin() ) {
		return;
	}

	wp_deregister_script( 'heartbeat' );
	wp_dequeue_script( 'wp-embed' );
	wp_deregister_script( 'wp-embed' );

	if ( ! is_user_logged_in() ) {
		wp_dequeue_style( 'dashicons' );
	}
}
add_action( 'wp_enqueue_scripts', 'bashaer_trim_front_scripts', 100 );

/**
 * New uploads are stored as WebP at a quality that stays sharp on a product card.
 *
 * @param array $formats Mime type map.
 * @return array
 */
function bashaer_image_output_format( $formats ) {
	if ( ! is_array( $formats ) ) {
		$formats = array();
	}

	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';

	return $formats;
}
add_filter( 'image_editor_output_format', 'bashaer_image_output_format' );

/**
 * @return int
 */
function bashaer_image_quality() {
	return 82;
}
add_filter( 'wp_editor_set_quality', 'bashaer_image_quality' );
add_filter( 'jpeg_quality', 'bashaer_image_quality' );
