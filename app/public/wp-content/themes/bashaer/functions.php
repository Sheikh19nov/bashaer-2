<?php
/**
 * Bashaer theme functions and definitions.
 *
 * Front end only. All business logic lives in the bashaer-functionality plugin.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'BASHAER_VERSION' ) ) {
	define( 'BASHAER_VERSION', '1.0.0' );
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 */
function bashaer_setup() {
	load_theme_textdomain( 'bashaer', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'customize-selective-refresh-widgets' );

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1200,
			'gallery_thumbnail_image_width' => 300,
		)
	);

	register_nav_menus(
		array(
			'primary'     => esc_html__( 'Primary', 'bashaer' ),
			'drawer'      => esc_html__( 'Mobile drawer', 'bashaer' ),
			'footer-shop' => esc_html__( 'Footer: Shop', 'bashaer' ),
			'footer-help' => esc_html__( 'Footer: Help', 'bashaer' ),
		)
	);
}
add_action( 'after_setup_theme', 'bashaer_setup' );

/**
 * The snap gallery replaces FlexSlider, zoom and PhotoSwipe.
 */
function bashaer_disable_wc_gallery_features() {
	remove_theme_support( 'wc-product-gallery-zoom' );
	remove_theme_support( 'wc-product-gallery-lightbox' );
	remove_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'bashaer_disable_wc_gallery_features', 20 );
add_filter( 'woocommerce_single_product_flexslider_enabled', '__return_false' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function bashaer_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'bashaer_content_width', 1280 );
}
add_action( 'after_setup_theme', 'bashaer_content_width', 0 );

/**
 * Cache-busting version string for a theme asset.
 *
 * Falls back to the theme version when the file is missing, so a failed build
 * never emits an empty version query string.
 *
 * @param string $relative_path Path relative to the theme root.
 * @return string
 */
function bashaer_asset_version( $relative_path ) {
	$absolute_path = get_theme_file_path( $relative_path );

	if ( file_exists( $absolute_path ) ) {
		return (string) filemtime( $absolute_path );
	}

	return BASHAER_VERSION;
}

/**
 * Enqueue front-end styles and scripts.
 *
 * style.css is deliberately not enqueued. It exists only to carry the theme
 * header; all styling comes from the compiled Tailwind bundle.
 */
function bashaer_enqueue_assets() {
	// Printed after WooCommerce's own sheets so the theme can restyle
	// cart, checkout and account without losing their layout rules.
	// The homepage is drawn entirely by the theme, so those sheets stay off it.
	$style_deps = array();

	$bashaer_front_only = is_front_page() && ! ( function_exists( 'is_shop' ) && is_shop() );

	if ( ! $bashaer_front_only ) {
		foreach ( array( 'woocommerce-layout', 'woocommerce-general', 'woocommerce-smallscreen' ) as $handle ) {
			if ( wp_style_is( $handle, 'registered' ) ) {
				$style_deps[] = $handle;
			}
		}
	}

	wp_enqueue_style(
		'bashaer-app',
		get_theme_file_uri( 'assets/css/app.css' ),
		$style_deps,
		bashaer_asset_version( 'assets/css/app.css' )
	);

	$scripts = array(
		'bashaer-ui'     => 'src/js/ui.js',
		'bashaer-nav'    => 'src/js/nav.js',
		'bashaer-search' => 'src/js/search-suggest.js',
		'bashaer-cookie' => 'src/js/cookie-banner.js',
		'bashaer-chat'   => 'src/js/chat-send.js',
	);

	if ( is_front_page() ) {
		$scripts['bashaer-hero'] = 'src/js/hero-switcher.js';
	}

	// The cart bubble has nothing to talk to without WooCommerce.
	if ( class_exists( 'WooCommerce' ) ) {
		$scripts['bashaer-cart-count'] = 'src/js/cart-count.js';
		$scripts['bashaer-mini-cart']  = 'src/js/mini-cart.js';
		$scripts['bashaer-saved']      = 'src/js/saved.js';
	}

	foreach ( $scripts as $handle => $relative_path ) {
		wp_enqueue_script(
			$handle,
			get_theme_file_uri( $relative_path ),
			array(),
			bashaer_asset_version( $relative_path ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	// Products render reviews through WooCommerce, not the theme comment template.
	$is_product = function_exists( 'is_product' ) && is_product();

	if ( is_singular() && ! $is_product && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'bashaer_enqueue_assets', 20 );

/**
 * WooCommerce layout, general and smallscreen stylesheets stay enqueued.
 * Cart, checkout and account need them; the theme bundle restyles those
 * pages and keeps the shop and product pages on the existing layout.
 */

/**
 * Remove block editor CSS from the front end. The storefront ships no blocks.
 *
 * Runs late so it wins against anything that enqueues on the default priority.
 */
function bashaer_dequeue_block_styles() {
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'wc-blocks-style' );
	wp_dequeue_style( 'woocommerce-inline' );

	if ( is_front_page() && ! ( function_exists( 'is_shop' ) && is_shop() ) ) {
		wp_dequeue_style( 'woocommerce-layout' );
		wp_dequeue_style( 'woocommerce-general' );
		wp_dequeue_style( 'woocommerce-smallscreen' );
	}
}
add_action( 'wp_enqueue_scripts', 'bashaer_dequeue_block_styles', 100 );

/**
 * Strip emoji scripts and oEmbed discovery links from the document head.
 */
function bashaer_remove_head_bloat() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
}
add_action( 'init', 'bashaer_remove_head_bloat' );

/**
 * Stop the editor from loading the emoji plugin.
 *
 * @param array $plugins TinyMCE plugins.
 * @return array
 */
function bashaer_remove_emoji_tinymce( $plugins ) {
	return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : array();
}
add_filter( 'tiny_mce_plugins', 'bashaer_remove_emoji_tinymce' );
add_filter( 'emoji_svg_url', '__return_false' );

/**
 * Inline SVG icons and logos.
 */
require get_template_directory() . '/inc/icons.php';

/**
 * URL and contact detail helpers.
 */
require get_template_directory() . '/inc/helpers.php';

/**
 * Customizer controls for the homepage sections.
 */
require get_template_directory() . '/inc/customizer.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Script scope, image sizes, resource hints, defer, critical CSS.
 */
require get_template_directory() . '/inc/performance.php';

/**
 * Titles, descriptions, hreflang and the category index.
 */
require get_template_directory() . '/inc/seo.php';

/**
 * Load Jetpack compatibility file.
 */
if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}

/**
 * Load WooCommerce compatibility file.
 */
if ( class_exists( 'WooCommerce' ) ) {
	require get_template_directory() . '/inc/woocommerce.php';
	require get_template_directory() . '/inc/material-color.php';
	require get_template_directory() . '/inc/swing-chair.php';
	require get_template_directory() . '/inc/home-departments.php';
}
