<?php
/**
 * Swing chair models and color palettes.
 *
 * Edit this file to add a model or a swatch. The customizer reads it through
 * bashaer_swing_chair_catalog(). Component markup does not list colors.
 *
 * Layer paths are relative to the theme root unless they are full URLs.
 * extra is an optional PKR amount added to the model base price. Leave 0
 * when the color does not change the price.
 *
 * allowCustomColors stays off. Frame, wicker and cushion are fixed swatches.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * One swatch.
 *
 * @param string $id     Stable id stored on the cart line.
 * @param string $name   Label shown beside the palette.
 * @param string $hex    Swatch #RRGGBB. This is what the cart and the URL store.
 * @param int    $extra  Extra PKR. Default 0.
 * @param string $render Optional render #RRGGBB. Leave empty to derive one from the swatch.
 * @return array
 */
function bashaer_swing_chair_color( $id, $name, $hex, $extra = 0, $render = '' ) {
	$color = array(
		'id'    => $id,
		'name'  => $name,
		'hex'   => $hex,
		'extra' => (int) $extra,
	);

	$render = strtoupper( ltrim( (string) $render, '#' ) );

	if ( preg_match( '/^[0-9A-F]{6}$/', $render ) ) {
		$color['render'] = '#' . $render;
	}

	return $color;
}

/**
 * Built-in catalog.
 *
 * @return array
 */
function bashaer_swing_chair_default_catalog() {
	$layers = static function ( $id ) {
		$dir  = 'assets/swing-chairs/' . $id . '/';
		$file = static function ( $name ) use ( $dir ) {
			$relative = $dir . $name;
			$absolute = function_exists( 'get_theme_file_path' ) ? get_theme_file_path( $relative ) : '';

			return ( $absolute && is_readable( $absolute ) ) ? $relative : '';
		};
		$mask = static function ( $name ) use ( $id ) {
			$relative = 'assets/swing-chairs/' . $id . '/' . $name;
			$absolute = BASHAER_FUNCTIONALITY_PATH . $relative;

			return is_readable( $absolute ) ? BASHAER_FUNCTIONALITY_URL . $relative : '';
		};

		return array(
			'base_black'          => $file( 'base-black.webp' ),
			'base_white'          => $file( 'base-white.webp' ),
			'wicker_mask'         => $mask( 'wicker-mask-v4.webp' ),
			'wicker_shade'        => $file( 'base-black.webp' ),
			'wicker_mask_white'   => $mask( 'wicker-mask-white-v4.webp' ),
			'wicker_shade_white'  => $file( 'base-white.webp' ),
			'cushion_mask'        => $mask( 'cushion-mask-v4.webp' ),
			'cushion_shade'       => $file( 'base-black.webp' ),
			'cushion_mask_white'  => $mask( 'cushion-mask-white-v4.webp' ),
			'cushion_shade_white' => $file( 'base-white.webp' ),
		);
	};

	return array(
		'category_slugs' => array( 'swing-chair', 'swing-chairs' ),
		'palettes'       => array(
			'frame'   => array(
				'label'             => __( 'Frame & Rod Color', 'bashaer' ),
				'cart_label'        => __( 'Frame Color', 'bashaer' ),
				'material'          => 'metal-matte',
				'allowCustomColors' => false,
				'colors'            => array(
					bashaer_swing_chair_color( 'black', __( 'Black', 'bashaer' ), '#111111' ),
					bashaer_swing_chair_color( 'white', __( 'White', 'bashaer' ), '#F8F8F8' ),
				),
			),
			'wicker'  => array(
				'label'             => __( 'Basket finish', 'bashaer' ),
				'cart_label'        => __( 'Basket finish', 'bashaer' ),
				'material'          => 'wicker-rattan',
				'allowCustomColors' => false,
				'colors'            => array(
					bashaer_swing_chair_color( 'natural', __( 'Natural Rattan', 'bashaer' ), '#C6A57A' ),
					bashaer_swing_chair_color( 'black', __( 'Black', 'bashaer' ), '#1A1A1A', 0, '#34302C' ),
					bashaer_swing_chair_color( 'white', __( 'White', 'bashaer' ), '#F5F5F5', 0, '#E4DED4' ),
				),
			),
			'cushion' => array(
				'label'             => __( 'Cushion Color', 'bashaer' ),
				'cart_label'        => __( 'Cushion Color', 'bashaer' ),
				'material'          => 'fabric-linen',
				'allowCustomColors' => false,
				'colors'            => array(
					bashaer_swing_chair_color( 'red', __( 'Red', 'bashaer' ), '#9E2A2B' ),
					bashaer_swing_chair_color( 'grey', __( 'Grey', 'bashaer' ), '#7A7D80' ),
					bashaer_swing_chair_color( 'blue', __( 'Blue', 'bashaer' ), '#2B4C7E' ),
					bashaer_swing_chair_color( 'cream', __( 'Cream', 'bashaer' ), '#F3EDE0', 0, '#E6D5BE' ),
				),
			),
		),
		'models'         => array(
			array(
				'id'         => 'ball',
				'name'       => __( 'Pod swing', 'bashaer' ),
				'size'       => __( 'Seat about 80 × 70 cm, with stand', 'bashaer' ),
				'base_price' => 18900,
				'match'      => array( 'pod', 'ball' ),
				'defaults'   => array(
					'frame'   => 'white',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'ball' ),
			),
			array(
				'id'         => 'double',
				'name'       => __( 'Double-seater swing', 'bashaer' ),
				'size'       => __( 'Seat about 120 × 70 cm, two persons', 'bashaer' ),
				'base_price' => 32900,
				'match'      => array( 'double', 'two person', 'for two' ),
				'defaults'   => array(
					'frame'   => 'black',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'double' ),
			),
			array(
				'id'         => 'egg',
				'name'       => __( 'Egg chair', 'bashaer' ),
				'size'       => __( 'Seat about 80 × 70 cm, with stand', 'bashaer' ),
				'base_price' => 26900,
				'match'      => array( 'white egg', 'egg' ),
				'defaults'   => array(
					'frame'   => 'black',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'egg' ),
			),
			array(
				'id'         => 'teardrop',
				'name'       => __( 'Teardrop swing', 'bashaer' ),
				'size'       => __( 'Seat about 80 × 70 cm, with stand', 'bashaer' ),
				'base_price' => 26900,
				'match'      => array( 'teardrop' ),
				'defaults'   => array(
					'frame'   => 'black',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'teardrop' ),
			),
			array(
				'id'         => 'oval',
				'name'       => __( 'Oval swing', 'bashaer' ),
				'size'       => __( 'Seat about 90 × 70 cm, with stand', 'bashaer' ),
				'base_price' => 26900,
				'match'      => array( 'oval' ),
				'defaults'   => array(
					'frame'   => 'black',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'oval' ),
			),
			array(
				'id'         => 'hoop',
				'name'       => __( 'Hoop swing', 'bashaer' ),
				'size'       => __( 'Seat about 120 × 70 cm, with stand', 'bashaer' ),
				'base_price' => 32900,
				'match'      => array( 'hoop' ),
				'defaults'   => array(
					'frame'   => 'black',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'hoop' ),
			),
			array(
				'id'         => 'macrame-boho',
				'name'       => __( 'Macrame boho swing', 'bashaer' ),
				'size'       => __( 'Hanging seat with canopy', 'bashaer' ),
				'base_price' => 18900,
				'match'      => array( 'boho', 'canopy' ),
				'defaults'   => array(
					'frame'   => 'black',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'macrame-boho' ),
			),
			array(
				'id'         => 'macrame-hammock',
				'name'       => __( 'Macrame hammock', 'bashaer' ),
				'size'       => __( 'Hanging seat', 'bashaer' ),
				'base_price' => 18900,
				'match'      => array( 'hammock' ),
				'defaults'   => array(
					'frame'   => 'black',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'macrame-hammock' ),
			),
			array(
				'id'         => 'rattan-egg',
				'name'       => __( 'Rattan egg swing', 'bashaer' ),
				'size'       => __( 'Seat about 80 × 70 cm, with stand', 'bashaer' ),
				'base_price' => 26900,
				'match'      => array( 'rattan egg', 'rattan-egg' ),
				'defaults'   => array(
					'frame'   => 'black',
					'wicker'  => 'natural',
					'cushion' => 'cream',
				),
				'layers'     => $layers( 'rattan-egg' ),
			),
		),
	);
}

/**
 * Catalog after bashaer/swing_chair_catalog.
 *
 * @return array
 */
function bashaer_swing_chair_catalog() {
	$catalog = apply_filters( 'bashaer/swing_chair_catalog', bashaer_swing_chair_default_catalog() );

	return is_array( $catalog ) ? $catalog : bashaer_swing_chair_default_catalog();
}
