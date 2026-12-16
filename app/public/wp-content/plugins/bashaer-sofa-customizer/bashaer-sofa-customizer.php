<?php
/**
 * Plugin Name: Bashaer Sofa Customizer
 * Description: Live upholstery colour customizer for sofa products. Colours are masked onto the fabric; gold legs stay as photographed.
 * Version: 2.0.0
 * Author: Bashaer
 * Text Domain: bashaer
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 *
 * @package Bashaer_Sofa
 */

defined( 'ABSPATH' ) || exit;

define( 'BASHAER_SOFA_FILE', __FILE__ );
define( 'BASHAER_SOFA_DIR', plugin_dir_path( __FILE__ ) );
define( 'BASHAER_SOFA_URL', plugin_dir_url( __FILE__ ) );
define( 'BASHAER_SOFA_VERSION', '2.0.0' );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', BASHAER_SOFA_FILE, true );
		}
	}
);

add_action(
	'send_headers',
	static function () {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( 'studio-2' === get_option( 'bashaer_sofa_purge' ) ) {
			return;
		}

		if ( class_exists( '\LiteSpeed\Purge' ) ) {
			\LiteSpeed\Purge::purge_all();
		}

		do_action( 'litespeed_purge_all' );
		header( 'X-LiteSpeed-Purge: *' );
		update_option( 'bashaer_sofa_purge', 'studio-2', false );
	},
	1
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		require BASHAER_SOFA_DIR . 'includes/config.php';
		require BASHAER_SOFA_DIR . 'includes/products.php';
		require BASHAER_SOFA_DIR . 'includes/render.php';
		require BASHAER_SOFA_DIR . 'includes/cart.php';
		require BASHAER_SOFA_DIR . 'includes/admin.php';
	}
);

/**
 * Multi-zone customizer (v2.1).
 *
 * Swing and egg chairs get independent Metal Frame, Wicker Body and Cushion
 * colours. Sofas and armchairs keep one Upholstery Colour. Asset URLs are
 * added to BSC_CONFIG only when the file is on disk.
 */

/**
 * #RRGGBB or empty. A leading hash is optional. Three-digit hex is rejected.
 *
 * @param mixed $value Raw colour.
 * @return string
 */
function bsc_v2_normalize_hex( $value ) {
	$hex = strtoupper( ltrim( trim( (string) $value ), '#' ) );

	if ( preg_match( '/^[0-9A-F]{6}$/', $hex ) ) {
		return '#' . $hex;
	}

	return '';
}

/**
 * Rec. 709 luminance of an 8-bit hex, 0–255.
 *
 * @param string $hex #RRGGBB.
 * @return float
 */
function bsc_v2_luminance( $hex ) {
	$hex = bsc_v2_normalize_hex( $hex );

	if ( '' === $hex ) {
		return 0.0;
	}

	$red   = hexdec( substr( $hex, 1, 2 ) );
	$green = hexdec( substr( $hex, 3, 2 ) );
	$blue  = hexdec( substr( $hex, 5, 2 ) );

	return ( 0.2126 * $red ) + ( 0.7152 * $green ) + ( 0.0722 * $blue );
}

/**
 * @return array<int, array{name: string, hex: string}>
 */
function bsc_v2_frame_presets() {
	return array(
		array( 'name' => 'Black', 'hex' => '#1A1A1A' ),
		array( 'name' => 'White', 'hex' => '#F5F5F5' ),
	);
}

/**
 * @return array<int, array{name: string, hex: string}>
 */
function bsc_v2_wicker_presets() {
	return array(
		array( 'name' => 'Natural Rattan', 'hex' => '#C8B296' ),
		array( 'name' => 'Espresso Brown', 'hex' => '#4B3628' ),
		array( 'name' => 'Honey Cane', 'hex' => '#B8864B' ),
		array( 'name' => 'Ivory Weave', 'hex' => '#EAE4D7' ),
		array( 'name' => 'Charcoal Weave', 'hex' => '#333538' ),
	);
}

/**
 * @return array<int, array{name: string, hex: string}>
 */
function bsc_v2_cushion_presets() {
	return array(
		array( 'name' => 'Light Grey', 'hex' => '#A9A9AB' ),
		array( 'name' => 'Warm Ivory', 'hex' => '#FAF8F5' ),
		array( 'name' => 'Oatmeal Linen', 'hex' => '#D8CFC0' ),
		array( 'name' => 'Mustard Gold', 'hex' => '#C9A227' ),
		array( 'name' => 'Olive Moss', 'hex' => '#6B7142' ),
		array( 'name' => 'Terracotta', 'hex' => '#B35C44' ),
		array( 'name' => 'Slate Navy', 'hex' => '#2E4057' ),
		array( 'name' => 'Charcoal', 'hex' => '#2E2E30' ),
	);
}

/**
 * Curated upholstery colours for sofas and armchairs.
 *
 * @return array<int, array{name: string, hex: string}>
 */
function bsc_v2_fabric_presets() {
	return array(
		array( 'name' => 'Light Grey', 'hex' => '#A9A9AB' ),
		array( 'name' => 'Warm Ivory', 'hex' => '#FAF8F5' ),
		array( 'name' => 'Oatmeal Linen', 'hex' => '#D8CFC0' ),
		array( 'name' => 'Charcoal', 'hex' => '#3A3A3C' ),
		array( 'name' => 'Ivory', 'hex' => '#F1EBDD' ),
		array( 'name' => 'Sand', 'hex' => '#CDB78F' ),
		array( 'name' => 'Taupe', 'hex' => '#8F8576' ),
		array( 'name' => 'Slate Navy', 'hex' => '#2E4057' ),
		array( 'name' => 'Olive Moss', 'hex' => '#6B7142' ),
		array( 'name' => 'Mustard Gold', 'hex' => '#C9A227' ),
		array( 'name' => 'Terracotta', 'hex' => '#B35C44' ),
		array( 'name' => 'Blush Pink', 'hex' => '#E3B5BF' ),
	);
}

/**
 * Preset name for a hex, or empty when the colour is not in the palette.
 *
 * @param string $zone frame, wicker, cushion or color.
 * @param string $hex  Raw hex.
 * @return string
 */
function bsc_v2_preset_name( $zone, $hex ) {
	$hex = bsc_v2_normalize_hex( $hex );

	if ( '' === $hex ) {
		return '';
	}

	$groups = array(
		'frame'   => bsc_v2_frame_presets(),
		'wicker'  => bsc_v2_wicker_presets(),
		'cushion' => bsc_v2_cushion_presets(),
		'color'   => bsc_v2_fabric_presets(),
	);
	$lists  = array();

	if ( isset( $groups[ $zone ] ) ) {
		$lists[] = $groups[ $zone ];
	}

	foreach ( $groups as $list ) {
		$lists[] = $list;
	}

	foreach ( $lists as $list ) {
		foreach ( $list as $preset ) {
			if ( $preset['hex'] === $hex ) {
				return $preset['name'];
			}
		}
	}

	return '';
}

/**
 * Visible name for a colour. Unknown hexes are Custom.
 *
 * @param string $zone Zone key.
 * @param string $hex  Raw hex.
 * @return string
 */
function bsc_v2_label_for( $zone, $hex ) {
	$name = bsc_v2_preset_name( $zone, $hex );

	if ( '' !== $name ) {
		return $name;
	}

	$custom = function_exists( 'bashaer_sofa_string' ) ? bashaer_sofa_string( 'custom' ) : '';

	return '' !== $custom ? $custom : 'Custom';
}

/**
 * Public URL for one file in assets/sofas/{slug}/, or empty when it is missing.
 *
 * @param string $slug     Product slug.
 * @param string $filename File name.
 * @return string
 */
function bsc_v2_file_url( $slug, $filename ) {
	$slug     = sanitize_title( (string) $slug );
	$filename = basename( (string) $filename );

	if ( '' === $slug || '' === $filename ) {
		return '';
	}

	$path = BASHAER_SOFA_DIR . 'assets/sofas/' . $slug . '/' . $filename;

	if ( ! is_file( $path ) ) {
		return '';
	}

	$mtime = filemtime( $path );

	return add_query_arg(
		'v',
		false === $mtime ? '1' : (string) $mtime,
		BASHAER_SOFA_URL . 'assets/sofas/' . $slug . '/' . $filename
	);
}

/**
 * Swing, hanging or egg chair.
 *
 * A product qualifies when it is in hanging-chairs, swing-chair or
 * swing-chairs, when its slug matches swing / egg-chair / hanging, or when
 * a zone mask already exists in its asset folder.
 *
 * @param mixed $product Product.
 * @return bool
 */
function bsc_v2_is_swing_product( $product = null ) {
	if ( ! $product instanceof WC_Product ) {
		return false;
	}

	if ( $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );
		$product = $parent instanceof WC_Product ? $parent : $product;
	}

	$slug = $product->get_slug();

	if ( preg_match( '/(swing|egg-chair|hanging)/i', $slug ) ) {
		return true;
	}

	if ( taxonomy_exists( 'product_cat' ) ) {
		foreach ( array( 'hanging-chairs', 'swing-chair', 'swing-chairs' ) as $category ) {
			if ( has_term( $category, 'product_cat', $product->get_id() ) ) {
				return true;
			}
		}
	}

	foreach ( array( 'mask-frame.png', 'mask-wicker.png', 'mask-cushion.png', 'mask-body.png' ) as $filename ) {
		if ( '' !== bsc_v2_file_url( $slug, $filename ) ) {
			return true;
		}
	}

	if ( function_exists( 'bashaer_sofa_meta_mask_id' ) ) {
		if ( bashaer_sofa_meta_mask_id( $product->get_id(), 'frame' ) > 0 || bashaer_sofa_meta_mask_id( $product->get_id(), 'cushion' ) > 0 ) {
			return true;
		}
	}

	return false;
}

/**
 * Selected hex for a zone. The query arg wins, then the stored sofa default.
 *
 * @param string          $zone    frame, wicker, cushion or color.
 * @param WC_Product|null $product Product, used for the sofa default.
 * @return string
 */
function bsc_v2_selected_hex( $zone, $product = null ) {
	$defaults = array(
		'frame'   => '#1A1A1A',
		'wicker'  => '#C8B296',
		'cushion' => '#A9A9AB',
		'color'   => '#A9A9AB',
	);
	$zone     = isset( $defaults[ $zone ] ) ? $zone : 'color';
	$fallback = $defaults[ $zone ];

	if ( 'color' === $zone && $product instanceof WC_Product && function_exists( 'bashaer_sofa_product_default_color' ) ) {
		$stored = bashaer_sofa_product_default_color( $product );

		if ( is_array( $stored ) && ! empty( $stored['hex'] ) ) {
			$stored_hex = bsc_v2_normalize_hex( $stored['hex'] );

			if ( '' !== $stored_hex ) {
				$fallback = $stored_hex;
			}
		}
	}

	$key = 'color' === $zone ? 'bsc_color' : 'bsc_' . $zone;
	$raw = isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display preference, revalidated on add to cart.
	$hex = bsc_v2_normalize_hex( $raw );
	$hex = '' !== $hex ? $hex : $fallback;

	if ( 'frame' === $zone ) {
		return bsc_v2_luminance( $hex ) >= 195 ? '#F5F5F5' : '#1A1A1A';
	}

	return $hex;
}

/**
 * Query args that keep the active colours on a product URL.
 *
 * @param WC_Product|null $product Product used to choose swing versus sofa.
 * @return array<string, string>
 */
function bsc_v2_color_query_args( $product = null ) {
	if ( bsc_v2_is_swing_product( $product ) ) {
		return array(
			'bsc_frame'   => ltrim( bsc_v2_selected_hex( 'frame', $product ), '#' ),
			'bsc_wicker'  => ltrim( bsc_v2_selected_hex( 'wicker', $product ), '#' ),
			'bsc_cushion' => ltrim( bsc_v2_selected_hex( 'cushion', $product ), '#' ),
		);
	}

	return array(
		'bsc_color' => ltrim( bsc_v2_selected_hex( 'color', $product ), '#' ),
	);
}

/**
 * Full-size URL for an uploaded per-product mask attachment, or empty.
 *
 * @param WC_Product|null $product Product.
 * @param string          $zone    body, frame, or cushion.
 * @return string
 */
function bsc_v2_meta_mask_url( $product, $zone ) {
	if ( ! $product instanceof WC_Product || ! function_exists( 'bashaer_sofa_meta_mask_id' ) ) {
		return '';
	}

	$id = bashaer_sofa_meta_mask_id( $product->get_id(), $zone );

	if ( $id < 1 ) {
		return '';
	}

	$url = wp_get_attachment_image_url( $id, 'full' );

	return is_string( $url ) ? $url : '';
}

/**
 * Mask and base URLs that exist for a product or slug. Missing files are omitted.
 *
 * @param string          $slug    Product slug.
 * @param WC_Product|null $product Product, used for per-product meta masks.
 * @return array{masks: array<string, string>, bases: array<string, string>}
 */
function bsc_v2_asset_map( $slug, $product = null ) {
	$masks   = array();
	$bases   = array();
	$swing   = $product instanceof WC_Product ? bsc_v2_is_swing_product( $product ) : (bool) preg_match( '/(swing|egg-chair|hanging)/i', (string) $slug );
	$base_id = $product instanceof WC_Product ? (int) get_post_meta( $product->get_id(), '_bsc_base_image_id', true ) : 0;
	$meta_base_url = $base_id ? wp_get_attachment_image_url( $base_id, 'full' ) : '';

	if ( is_string( $meta_base_url ) && '' !== $meta_base_url ) {
		$bases['front'] = $meta_base_url;
	} else {
		$files = array(
			'upholstery'   => array( 'mask-body.png', 'mask-upholstery.png', 'front-mask.png' ),
			'frame'        => array( 'mask-frame.png', 'front-frame-mask.png', 'front-frame-mask-black-frame.png' ),
			'frameWhite'   => array( 'front-frame-mask-white-frame.png' ),
			'wicker'       => array( 'mask-body.png', 'mask-wicker.png', 'front-shell.png', 'front-shell-black-frame.png' ),
			'wickerWhite'  => array( 'front-shell-white-frame.png' ),
			'cushion'      => array( 'mask-cushion.png', 'front-cushion.png', 'front-cushion-black-frame.png' ),
			'cushionWhite' => array( 'front-cushion-white-frame.png' ),
		);

		foreach ( $files as $key => $names ) {
			foreach ( $names as $filename ) {
				$url = bsc_v2_file_url( $slug, $filename );

				if ( '' !== $url ) {
					$masks[ $key ] = $url;
					break;
				}
			}
		}

		foreach ( array(
			'front' => 'front-base.webp',
			'black' => 'front-base-black-frame.webp',
			'white' => 'front-base-white-frame.webp',
		) as $key => $filename ) {
			$url = bsc_v2_file_url( $slug, $filename );

			if ( '' !== $url ) {
				$bases[ $key ] = $url;
			}
		}
	}

	if ( $product instanceof WC_Product ) {
		$meta_body    = bsc_v2_meta_mask_url( $product, 'body' );
		$meta_frame   = bsc_v2_meta_mask_url( $product, 'frame' );
		$meta_cushion = bsc_v2_meta_mask_url( $product, 'cushion' );

		if ( '' !== $meta_body ) {
			$masks['body']       = $meta_body;
			$masks['wicker']     = $meta_body;
			$masks['upholstery'] = $meta_body;
			unset( $masks['wickerWhite'] );
		}

		if ( '' !== $meta_frame ) {
			$masks['frame'] = $meta_frame;
			unset( $masks['frameWhite'] );
		}

		if ( '' !== $meta_cushion ) {
			$masks['cushion'] = $meta_cushion;
			unset( $masks['cushionWhite'] );
		}
	}

	if ( $swing && empty( $masks['wicker'] ) && ! empty( $masks['upholstery'] ) ) {
		$masks['wicker'] = $masks['upholstery'];
	}

	if ( empty( $masks['body'] ) ) {
		if ( $swing && ! empty( $masks['wicker'] ) ) {
			$masks['body'] = $masks['wicker'];
		} elseif ( ! empty( $masks['upholstery'] ) ) {
			$masks['body'] = $masks['upholstery'];
		}
	}

	return array(
		'masks' => $masks,
		'bases' => $bases,
	);
}

/**
 * Product the customizer should configure on this request.
 *
 * @param string $slug Optional slug from the shortcode.
 * @return WC_Product|null
 */
function bsc_v2_resolve_product( $slug = '' ) {
	$slug = sanitize_title( (string) $slug );

	if ( '' !== $slug && function_exists( 'wc_get_product' ) ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );

		if ( $post instanceof WP_Post ) {
			$product = wc_get_product( $post );

			if ( $product instanceof WC_Product ) {
				return $product;
			}
		}
	}

	if ( function_exists( 'bashaer_sofa_queried_product' ) ) {
		$product = bashaer_sofa_queried_product();

		if ( $product instanceof WC_Product ) {
			return $product;
		}
	}

	return null;
}

/**
 * Config object for bsc-customizer-v2.js.
 *
 * @param WC_Product $product Product.
 * @return array<string, mixed>
 */
function bsc_v2_script_config( $product ) {
	$slug   = $product->get_slug();
	$assets = bsc_v2_asset_map( $slug, $product );
	$number = function_exists( 'bashaer_sofa_whatsapp_number' ) ? bashaer_sofa_whatsapp_number() : '923338357036';

	if ( '' === $number ) {
		$number = '923338357036';
	}

	return array(
		'slug'      => $slug,
		'name'      => $product->get_name(),
		'isSwing'   => bsc_v2_is_swing_product( $product ) ? '1' : '0',
		'whatsapp'  => $number,
		'contact'   => home_url( '/contact-us/' ),
		'defaults'  => array(
			'frame'      => '#1A1A1A',
			'frameWhite' => '#F5F5F5',
			'wicker'     => '#C8B296',
			'cushion'    => '#A9A9AB',
			'color'      => '#A9A9AB',
		),
		'masks'     => $assets['masks'],
		'bases'     => $assets['bases'],
	);
}

/**
 * One zone: native colour input, preset chips and a live name.
 *
 * @param string                                $zone    Zone key.
 * @param string                                $label   Visible label.
 * @param string                                $hex     Current #RRGGBB.
 * @param array<int, array{name: string, hex: string}> $presets Presets.
 */
function bsc_v2_render_zone( $zone, $label, $hex, $presets ) {
	$name = bsc_v2_label_for( $zone, $hex );

	echo '<fieldset class="bsc-v2-zone" data-bsc-v2-zone="' . esc_attr( $zone ) . '">';
	echo '<legend class="bsc-v2-legend">' . esc_html( $label ) . ' <span data-bsc-v2-label="' . esc_attr( $zone ) . '">' . esc_html( $name ) . '</span></legend>';
	echo '<div class="bsc-v2-row">';

	if ( 'frame' !== $zone ) {
		echo '<input type="color" class="bsc-v2-picker" data-bsc-v2-picker="' . esc_attr( $zone ) . '" value="' . esc_attr( $hex ) . '" aria-label="' . esc_attr( $label ) . '">';
	} else {
		echo '<input type="hidden" data-bsc-v2-picker="' . esc_attr( $zone ) . '" value="' . esc_attr( $hex ) . '">';
	}

	echo '<div class="bsc-v2-presets" role="group" aria-label="' . esc_attr( $label ) . '">';

	foreach ( $presets as $preset ) {
		$current = $preset['hex'] === $hex;
		echo '<button type="button" class="bsc-v2-preset' . ( $current ? ' is-current' : '' ) . '" data-bsc-v2-preset="' . esc_attr( $zone ) . '" data-hex="' . esc_attr( $preset['hex'] ) . '" data-name="' . esc_attr( $preset['name'] ) . '" aria-label="' . esc_attr( $preset['name'] ) . '" aria-pressed="' . ( $current ? 'true' : 'false' ) . '" style="background-color:' . esc_attr( $preset['hex'] ) . '"></button>';
	}

	echo '</div></div></fieldset>';
}

/**
 * [bsc_swatch_controls] — active zones on a swing or sofa, hidden when no mask is assigned.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function bsc_v2_swatch_controls( $atts ) {
	$atts = shortcode_atts(
		array(
			'slug' => '',
		),
		is_array( $atts ) ? $atts : array(),
		'bsc_swatch_controls'
	);
	$product = bsc_v2_resolve_product( (string) $atts['slug'] );

	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$swing  = bsc_v2_is_swing_product( $product );
	$assets = bsc_v2_asset_map( $product->get_slug(), $product );
	$masks  = isset( $assets['masks'] ) && is_array( $assets['masks'] ) ? $assets['masks'] : array();

	$has_frame   = ! empty( $masks['frame'] ) || ! empty( $masks['frameWhite'] );
	$has_body    = ! empty( $masks['body'] ) || ! empty( $masks['wicker'] ) || ! empty( $masks['wickerWhite'] ) || ! empty( $masks['upholstery'] );
	$has_cushion = ! empty( $masks['cushion'] ) || ! empty( $masks['cushionWhite'] );

	if ( ! $swing && ! $has_body && function_exists( 'bashaer_sofa_resolved_views' ) ) {
		foreach ( bashaer_sofa_resolved_views( $product ) as $view ) {
			if ( ! empty( $view['mask'] ) ) {
				$has_body = true;
				break;
			}
		}
	}

	if ( $swing && ! $has_frame && ! $has_body && ! $has_cushion ) {
		return '';
	}

	if ( ! $swing && ! $has_body ) {
		return '';
	}

	ob_start();
	echo '<div class="bsc-v2" data-bsc-v2 data-bsc-v2-mode="' . ( $swing ? 'swing' : 'sofa' ) . '">';
	echo '<div class="bsc-v2-card">';

	if ( $swing ) {
		if ( $has_frame ) {
			bsc_v2_render_zone( 'frame', __( 'Metal Frame', 'bashaer' ), bsc_v2_selected_hex( 'frame', $product ), bsc_v2_frame_presets() );
		}

		if ( $has_body ) {
			bsc_v2_render_zone( 'wicker', __( 'Wicker Body', 'bashaer' ), bsc_v2_selected_hex( 'wicker', $product ), bsc_v2_wicker_presets() );
		}

		if ( $has_cushion ) {
			bsc_v2_render_zone( 'cushion', __( 'Cushions', 'bashaer' ), bsc_v2_selected_hex( 'cushion', $product ), bsc_v2_cushion_presets() );
		}
	} else {
		bsc_v2_render_zone( 'color', __( 'Upholstery Colour', 'bashaer' ), bsc_v2_selected_hex( 'color', $product ), bsc_v2_fabric_presets() );
	}

	echo '<button type="button" class="bsc-v2-reset" data-bsc-v2-reset>' . esc_html__( 'Reset', 'bashaer' ) . '</button>';
	echo '</div></div>';

	return (string) ob_get_clean();
}
add_shortcode( 'bsc_swatch_controls', 'bsc_v2_swatch_controls' );

/**
 * Replace the single-tint swatch block with the v2.1 controls.
 */
function bsc_v2_swap_controls() {
	if ( ! function_exists( 'bashaer_sofa_viewing' ) || ! bashaer_sofa_viewing() ) {
		return;
	}

	$product = function_exists( 'bashaer_sofa_queried_product' ) ? bashaer_sofa_queried_product() : null;
	$model   = ( $product instanceof WC_Product && function_exists( 'bashaer_sofa_model_for_product' ) ) ? bashaer_sofa_model_for_product( $product ) : null;

	if ( is_array( $model ) && ! empty( $model['sofaId'] ) ) {
		return;
	}

	remove_action( 'woocommerce_single_product_summary', 'bashaer_sofa_render_upholstery', 15 );
	add_action( 'woocommerce_single_product_summary', 'bsc_v2_render_product_controls', 15 );
}
add_action( 'wp', 'bsc_v2_swap_controls', 20 );

/**
 * Product-page controls.
 */
function bsc_v2_render_product_controls() {
	echo bsc_v2_swatch_controls( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the shortcode.
}

/**
 * Slug attribute on the first [bsc_swatch_controls] in the current post.
 *
 * @return string
 */
function bsc_v2_shortcode_slug() {
	if ( ! is_singular() ) {
		return '';
	}

	$post = get_post();

	if ( ! $post instanceof WP_Post || ! has_shortcode( (string) $post->post_content, 'bsc_swatch_controls' ) ) {
		return '';
	}

	$pattern = get_shortcode_regex( array( 'bsc_swatch_controls' ) );

	if ( ! preg_match( '/' . $pattern . '/s', (string) $post->post_content, $matches ) ) {
		return '';
	}

	$atts = shortcode_parse_atts( isset( $matches[3] ) ? $matches[3] : '' );

	if ( ! is_array( $atts ) || empty( $atts['slug'] ) ) {
		return '';
	}

	return sanitize_title( (string) $atts['slug'] );
}

/**
 * Whether this view needs the v2 assets.
 *
 * @return bool
 */
function bsc_v2_should_enqueue() {
	if ( function_exists( 'bashaer_sofa_viewing' ) && bashaer_sofa_viewing() ) {
		$product = function_exists( 'bashaer_sofa_queried_product' ) ? bashaer_sofa_queried_product() : null;
		$model   = ( $product instanceof WC_Product && function_exists( 'bashaer_sofa_model_for_product' ) ) ? bashaer_sofa_model_for_product( $product ) : null;

		if ( is_array( $model ) && ! empty( $model['sofaId'] ) ) {
			return false;
		}

		return true;
	}

	if ( ! is_singular() ) {
		return false;
	}

	$post = get_post();

	return $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'bsc_swatch_controls' );
}

/**
 * Styles, the canvas customizer, and BSC_CONFIG.
 */
function bsc_v2_enqueue() {
	if ( ! bsc_v2_should_enqueue() ) {
		return;
	}

	$slug    = ( function_exists( 'bashaer_sofa_viewing' ) && bashaer_sofa_viewing() ) ? '' : bsc_v2_shortcode_slug();
	$product = bsc_v2_resolve_product( $slug );

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$css = 'assets/css/bsc-customizer-v2.css';
	$js  = 'assets/js/bsc-customizer-v2.js';

	wp_enqueue_style(
		'bsc-customizer-v2',
		BASHAER_SOFA_URL . $css,
		array(),
		filemtime( BASHAER_SOFA_DIR . $css ) . '-' . BASHAER_SOFA_VERSION
	);

	wp_enqueue_script(
		'bsc-customizer-v2',
		BASHAER_SOFA_URL . $js,
		array( 'wp-i18n', 'wp-hooks' ),
		filemtime( BASHAER_SOFA_DIR . $js ) . '-' . BASHAER_SOFA_VERSION,
		array(
			'in_footer' => true,
		)
	);

	wp_localize_script( 'bsc-customizer-v2', 'BSC_CONFIG', bsc_v2_script_config( $product ) );

	wp_dequeue_script( 'bashaer-sofa-customizer' );
	wp_dequeue_script( 'bashaer-material-color' );
}
add_action( 'wp_enqueue_scripts', 'bsc_v2_enqueue', 20 );

/**
 * Keep the customizer, and the scripts it depends on, out of LiteSpeed's defer pass.
 *
 * @param string $tag    Script tag.
 * @param string $handle Handle.
 * @return string
 */
function bsc_v2_script_loader_tag( $tag, $handle ) {
	$handles = array( 'bsc-customizer-v2', 'wp-i18n', 'wp-hooks' );

	if ( ! in_array( $handle, $handles, true ) ) {
		return $tag;
	}

	if ( 'bsc-customizer-v2' !== $handle && ! wp_script_is( 'bsc-customizer-v2', 'enqueued' ) ) {
		return $tag;
	}

	$stripped = preg_replace( '/\s(?:defer|async)(?:=(?:"[^"]*"|\'[^\']*\'))?(?=[\s>\/])/', '', $tag );
	$tag      = is_string( $stripped ) ? $stripped : $tag;

	if ( false !== strpos( $tag, 'data-no-defer' ) ) {
		return $tag;
	}

	return str_replace( '<script ', '<script data-no-defer="1" data-no-optimize="1" ', $tag );
}
add_filter( 'script_loader_tag', 'bsc_v2_script_loader_tag', 20, 2 );

/**
 * Preload the neutral studio base on furniture product pages.
 */
function bsc_v2_preload() {
	if ( ! function_exists( 'bashaer_sofa_viewing' ) || ! bashaer_sofa_viewing() ) {
		return;
	}

	$product = bsc_v2_resolve_product();

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$url = bsc_v2_file_url( $product->get_slug(), 'front-base.webp' );

	if ( '' === $url ) {
		return;
	}

	echo '<link rel="preload" as="image" href="' . esc_url( $url ) . '" crossorigin="anonymous">' . "\n";
}
add_action( 'wp_head', 'bsc_v2_preload', 2 );
