<?php
/**
 * Swing chair customizer markup.
 *
 * Models, prices and the allowed colors live in the bashaer-functionality
 * plugin. This file only prints the preview and the controls.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme file URL, or the URL as given when a layer path is already absolute.
 *
 * @param string $path Theme-relative path or URL.
 * @return string
 */
function bashaer_swing_layer_url( $path ) {
	$path = (string) $path;

	if ( '' === $path ) {
		return '';
	}

	if ( preg_match( '#^https?://#i', $path ) ) {
		$bashaer_url_path = wp_parse_url( $path, PHP_URL_PATH );

		if ( is_string( $bashaer_url_path ) ) {
			$bashaer_file = ABSPATH . ltrim( $bashaer_url_path, '/' );

			if ( is_readable( $bashaer_file ) ) {
				return add_query_arg( 'v', (string) filemtime( $bashaer_file ), $path );
			}
		}

		return $path;
	}

	$bashaer_relative = ltrim( $path, '/' );
	$bashaer_uri      = get_theme_file_uri( $bashaer_relative );
	$bashaer_file     = get_theme_file_path( $bashaer_relative );

	// The photo URL includes the file time so a replaced backdrop is not
	// served from the browser cache of the previous file.
	if ( is_string( $bashaer_file ) && is_readable( $bashaer_file ) ) {
		$bashaer_uri = add_query_arg( 'v', (string) filemtime( $bashaer_file ), $bashaer_uri );
	}

	return $bashaer_uri;
}

/**
 * Currency pieces the preview script uses to reprint the price.
 *
 * @return array{symbol: string, thousand: string, decimal: string, decimals: int}
 */
function bashaer_swing_currency_config() {
	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : 'Rs';
	$symbol = trim( html_entity_decode( wp_strip_all_tags( (string) $symbol ), ENT_QUOTES, 'UTF-8' ) );

	return array(
		'symbol'    => '' !== $symbol ? $symbol : 'Rs',
		'thousand'  => function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',',
		'decimal'   => function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.',
		'decimals'  => function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 0,
	);
}

/**
 * Catalog shaped for the preview script. Layer paths are public URLs.
 *
 * @param WC_Product $product Product.
 * @return array<string, mixed>
 */
function bashaer_swing_view_data( $product ) {
	$catalog = function_exists( 'bashaer_swing_chair_catalog' ) ? bashaer_swing_chair_catalog() : array();
	$models  = array();

	foreach ( isset( $catalog['models'] ) && is_array( $catalog['models'] ) ? $catalog['models'] : array() as $model ) {
		if ( ! is_array( $model ) || empty( $model['id'] ) ) {
			continue;
		}

		$layers = isset( $model['layers'] ) && is_array( $model['layers'] ) ? $model['layers'] : array();
		$models[] = array(
			'id'        => (string) $model['id'],
			'name'      => isset( $model['name'] ) ? (string) $model['name'] : (string) $model['id'],
			'size'      => isset( $model['size'] ) ? (string) $model['size'] : '',
			'basePrice' => isset( $model['base_price'] ) ? (int) $model['base_price'] : 0,
			'defaults'  => isset( $model['defaults'] ) && is_array( $model['defaults'] ) ? $model['defaults'] : array(),
			'layers'    => array(
				'baseBlack'         => bashaer_swing_layer_url( isset( $layers['base_black'] ) ? $layers['base_black'] : '' ),
				'baseWhite'         => bashaer_swing_layer_url( isset( $layers['base_white'] ) ? $layers['base_white'] : '' ),
				'wickerMask'        => bashaer_swing_layer_url( isset( $layers['wicker_mask'] ) ? $layers['wicker_mask'] : '' ),
				'wickerShade'       => bashaer_swing_layer_url( isset( $layers['wicker_shade'] ) ? $layers['wicker_shade'] : '' ),
				'wickerMaskWhite'   => bashaer_swing_layer_url( isset( $layers['wicker_mask_white'] ) ? $layers['wicker_mask_white'] : '' ),
				'wickerShadeWhite'  => bashaer_swing_layer_url( isset( $layers['wicker_shade_white'] ) ? $layers['wicker_shade_white'] : '' ),
				'cushionMask'       => bashaer_swing_layer_url( isset( $layers['cushion_mask'] ) ? $layers['cushion_mask'] : '' ),
				'cushionShade'      => bashaer_swing_layer_url( isset( $layers['cushion_shade'] ) ? $layers['cushion_shade'] : '' ),
				'cushionMaskWhite'  => bashaer_swing_layer_url( isset( $layers['cushion_mask_white'] ) ? $layers['cushion_mask_white'] : '' ),
				'cushionShadeWhite' => bashaer_swing_layer_url( isset( $layers['cushion_shade_white'] ) ? $layers['cushion_shade_white'] : '' ),
			),
		);
	}

	$palettes = array();

	foreach ( array( 'frame', 'wicker', 'cushion' ) as $part ) {
		$palette = isset( $catalog['palettes'][ $part ] ) && is_array( $catalog['palettes'][ $part ] ) ? $catalog['palettes'][ $part ] : array();
		$colors  = array();

		foreach ( isset( $palette['colors'] ) && is_array( $palette['colors'] ) ? $palette['colors'] : array() as $color ) {
			if ( ! is_array( $color ) || empty( $color['id'] ) ) {
				continue;
			}

			$row = array(
				'id'    => (string) $color['id'],
				'name'  => isset( $color['name'] ) ? (string) $color['name'] : (string) $color['id'],
				'hex'   => isset( $color['hex'] ) ? (string) $color['hex'] : '',
				'extra' => isset( $color['extra'] ) ? (int) $color['extra'] : 0,
			);

			if ( ! empty( $color['render'] ) ) {
				$row['render'] = (string) $color['render'];
			}

			$colors[] = $row;
		}

		$defaults = array(
			'frame'   => 'metal-matte',
			'wicker'  => 'wicker-rattan',
			'cushion' => 'fabric-linen',
		);

		$palettes[ $part ] = array(
			'material'    => isset( $palette['material'] ) ? (string) $palette['material'] : $defaults[ $part ],
			'label'       => isset( $palette['label'] ) ? (string) $palette['label'] : $part,
			'allowCustom' => function_exists( 'bashaer_swing_chair_allows_custom' )
				? bashaer_swing_chair_allows_custom( $palette )
				: ( ! empty( $palette['allowCustomColors'] ) || ! empty( $palette['allow_custom'] ) ),
			'customName'  => isset( $palette['custom_name'] ) ? (string) $palette['custom_name'] : __( 'Custom', 'bashaer' ),
			'customExtra' => isset( $palette['custom_extra'] ) ? (int) $palette['custom_extra'] : 0,
			'colors'      => $colors,
		);
	}

	$label = $product instanceof WC_Product ? $product->get_name() . ' ' . $product->get_slug() : '';
	$default_model = function_exists( 'bashaer_swing_default_model_id' ) ? bashaer_swing_default_model_id( $label ) : '';
	$active_model  = null;

	foreach ( $models as $model ) {
		if ( $model['id'] === $default_model ) {
			$active_model = $model;
			break;
		}
	}

	if ( ! is_array( $active_model ) && ! empty( $models ) ) {
		$active_model = $models[0];
	}

	$chosen = array(
		'model' => is_array( $active_model ) ? $active_model['id'] : '',
	);

	foreach ( array( 'frame', 'wicker', 'cushion' ) as $part ) {
		$prefer = is_array( $active_model ) && isset( $active_model['defaults'][ $part ] ) ? (string) $active_model['defaults'][ $part ] : '';
		$colors = isset( $palettes[ $part ]['colors'] ) ? $palettes[ $part ]['colors'] : array();
		$chosen[ $part ] = bashaer_swing_color_from_request( $part, $colors, $prefer );
	}

	return array(
		'models'       => $models,
		'palettes'     => $palettes,
		'chosen'       => $chosen,
		'currency'     => bashaer_swing_currency_config(),
		'defaultModel' => $default_model,
		'i18n'         => array(
			/* translators: 1: model name, 2: wicker color, 3: cushion color, 4: frame color. */
			'preview' => __( 'Preview: %1$s, %2$s wicker, %3$s cushion, %4$s frame', 'bashaer' ),
		),
	);
}

/**
 * Swatch from bsc_frame, bsc_wicker or bsc_cushion, otherwise the model default.
 *
 * A query value may be the swatch id or a 6-digit hex, with or without #.
 *
 * @param string               $part        frame, wicker or cushion.
 * @param array<int, array>    $colors      Palette rows.
 * @param string               $fallback_id Default swatch id.
 * @return array{id: string, name: string, hex: string, extra: int}
 */
function bashaer_swing_color_from_request( $part, $colors, $fallback_id ) {
	$raw   = isset( $_GET[ 'bsc_' . $part ] ) ? sanitize_text_field( wp_unslash( $_GET[ 'bsc_' . $part ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display preference, revalidated on add to cart.
	$token = strtolower( ltrim( trim( $raw ), '#' ) );
	$fallback = null;
	$match    = null;

	foreach ( $colors as $color ) {
		if ( ! is_array( $color ) ) {
			continue;
		}

		if ( (string) $color['id'] === (string) $fallback_id ) {
			$fallback = $color;
		}

		$id  = strtolower( (string) $color['id'] );
		$hex = strtolower( ltrim( (string) ( isset( $color['hex'] ) ? $color['hex'] : '' ), '#' ) );

		if ( '' !== $token && ( $token === $id || $token === $hex ) ) {
			$match = $color;
		}
	}

	if ( is_array( $match ) ) {
		return $match;
	}

	if ( is_array( $fallback ) ) {
		return $fallback;
	}

	return isset( $colors[0] ) && is_array( $colors[0] )
		? $colors[0]
		: array(
			'id'    => '',
			'name'  => '',
			'hex'   => '#000000',
			'extra' => 0,
		);
}

/**
 * Product URL that opens the customizer on this chair's colours.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_swing_customize_url( $product ) {
	$data   = bashaer_swing_view_data( $product );
	$chosen = isset( $data['chosen'] ) && is_array( $data['chosen'] ) ? $data['chosen'] : array();
	$args   = array();

	foreach ( array( 'frame', 'wicker', 'cushion' ) as $part ) {
		if ( ! empty( $chosen[ $part ]['id'] ) ) {
			$args[ 'bsc_' . $part ] = (string) $chosen[ $part ]['id'];
		}
	}

	return add_query_arg( $args, $product->get_permalink() ) . '#bsh-swing';
}

/**
 * Brightness gain that lands a swatch on the light shade photo.
 *
 * Keep the 0.58 midpoint in step with shadeGain() in swing-chair.js.
 *
 * @param string $hex #RRGGBB.
 * @return string
 */
function bashaer_swing_shade_gain( $hex ) {
	$hex = ltrim( strtoupper( (string) $hex ), '#' );

	if ( ! preg_match( '/^[0-9A-F]{6}$/', $hex ) ) {
		return '1';
	}

	$r    = hexdec( substr( $hex, 0, 2 ) ) / 255;
	$g    = hexdec( substr( $hex, 2, 2 ) ) / 255;
	$b    = hexdec( substr( $hex, 4, 2 ) ) / 255;
	$gain = ( ( max( $r, $g, $b ) + min( $r, $g, $b ) ) / 2 ) / 0.58;
	$gain = max( 0.18, min( 1.12, $gain ) );

	return (string) round( $gain, 3 );
}

/**
 * Whether the current single product should render the customizer.
 *
 * @return bool
 */
function bashaer_swing_on_product() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'bashaer_swing_product_is_customizable' ) ) {
		return false;
	}

	$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;

	return bashaer_swing_product_is_customizable( $product );
}

/**
 * Mark the product so the catalog price can be hidden in favour of the live one.
 *
 * @param string[]   $classes Classes.
 * @param WC_Product $product Product.
 * @return string[]
 */
function bashaer_swing_product_class( $classes, $product ) {
	if ( function_exists( 'bashaer_swing_product_is_customizable' ) && bashaer_swing_product_is_customizable( $product ) ) {
		$classes[] = 'bsh-has-swing';
	}

	return $classes;
}
add_filter( 'woocommerce_post_class', 'bashaer_swing_product_class', 10, 2 );

/**
 * Customize link on category cards. Other products keep Add to cart.
 *
 * @param string     $link    Button HTML.
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_swing_loop_cta( $link, $product ) {
	if ( ! $product instanceof WC_Product || ! function_exists( 'bashaer_swing_product_is_customizable' ) || ! bashaer_swing_product_is_customizable( $product ) ) {
		return $link;
	}

	return sprintf(
		'<a href="%1$s" class="button bsh-swing-cta">%2$s</a>',
		esc_url( bashaer_swing_customize_url( $product ) ),
		esc_html__( 'Customize', 'bashaer' )
	);
}
add_filter( 'woocommerce_loop_add_to_cart_link', 'bashaer_swing_loop_cta', 10, 2 );
add_filter( 'woocommerce_loop_add_to_cart_link', 'bashaer_sofa_loop_cta', 11, 2 );

/**
 * Customize link for a sofa. An empty price makes WooCommerce print Read more.
 *
 * @param string     $link    Button HTML.
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_sofa_loop_cta( $link, $product ) {
	if ( ! function_exists( 'bashaer_sofa_is_product' ) || ! bashaer_sofa_is_product( $product ) ) {
		return $link;
	}

	$url = function_exists( 'bashaer_sofa_product_color_url' ) ? bashaer_sofa_product_color_url( $product ) : $product->get_permalink();

	return sprintf(
		'<a href="%1$s" class="button bsh-swing-cta">%2$s</a>',
		esc_url( $url ),
		esc_html__( 'Customize', 'bashaer' )
	);
}

/**
 * Color controls inside the add-to-cart form.
 */
function bashaer_swing_render_controls() {
	if ( ! bashaer_swing_on_product() ) {
		return;
	}

	get_template_part( 'template-parts/swing-chair', 'controls' );
}
add_action( 'woocommerce_before_add_to_cart_button', 'bashaer_swing_render_controls', 4 );

/**
 * Same controls when WooCommerce skips the add-to-cart form.
 *
 * An empty price makes the product unpurchasable, so the form hooks never run.
 */
function bashaer_swing_render_controls_fallback() {
	if ( ! bashaer_swing_on_product() ) {
		return;
	}

	$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;

	if ( $product instanceof WC_Product && $product->is_purchasable() ) {
		return;
	}

	get_template_part( 'template-parts/swing-chair', 'controls' );
}
add_action( 'woocommerce_single_product_summary', 'bashaer_swing_render_controls_fallback', 25 );

/**
 * Preview script. The catalog JSON is printed with the preview.
 */
function bashaer_swing_enqueue() {
	if ( ! bashaer_swing_on_product() ) {
		return;
	}

	wp_enqueue_script(
		'bashaer-swing-picker',
		get_theme_file_uri( 'src/js/swing-color-picker.js' ),
		array(),
		bashaer_asset_version( 'src/js/swing-color-picker.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_enqueue_script(
		'bashaer-material-color',
		get_theme_file_uri( 'src/js/material-color.js' ),
		array(),
		bashaer_asset_version( 'src/js/material-color.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_enqueue_script(
		'bashaer-swing-chair',
		get_theme_file_uri( 'src/js/swing-chair.js' ),
		array( 'bashaer-swing-picker', 'bashaer-material-color' ),
		bashaer_asset_version( 'src/js/swing-chair.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'bashaer_swing_enqueue', 20 );
