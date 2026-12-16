<?php
/**
 * Pure checks for a swing-chair customizer selection.
 *
 * No WordPress calls. Cart code translates the error codes and stores the
 * returned selection on the line item. Two selections with a different
 * signature must stay separate cart lines.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keep an id to letters, numbers, hyphen and underscore.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function bashaer_swing_chair_slug( $value ) {
	$slug = strtolower( trim( (string) $value ) );
	$slug = preg_replace( '/[^a-z0-9_-]/', '', $slug );

	return is_string( $slug ) ? substr( $slug, 0, 40 ) : '';
}

/**
 * #RRGGBB or empty. Three-digit hex and a missing hash are rejected.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function bashaer_swing_chair_hex( $value ) {
	$hex = strtoupper( trim( (string) $value ) );

	if ( preg_match( '/^#[0-9A-F]{6}$/', $hex ) ) {
		return $hex;
	}

	return '';
}

/**
 * Turn a typed color into #RRGGBB.
 *
 * Accepts 3-digit and 6-digit hex, with or without a leading hash.
 * Invalid text returns an empty string.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function bashaer_swing_chair_parse_hex( $value ) {
	$raw = strtoupper( trim( (string) $value ) );
	$raw = ltrim( $raw, '#' );

	if ( preg_match( '/^[0-9A-F]{3}$/', $raw ) ) {
		$raw = $raw[0] . $raw[0] . $raw[1] . $raw[1] . $raw[2] . $raw[2];
	}

	if ( ! preg_match( '/^[0-9A-F]{6}$/', $raw ) ) {
		return '';
	}

	return '#' . $raw;
}

/**
 * Whether a palette may take a color that is not one of its swatches.
 *
 * allowCustomColors is the config flag. allow_custom is the same switch.
 *
 * @param array $palette Palette.
 * @return bool
 */
function bashaer_swing_chair_allows_custom( $palette ) {
	if ( ! is_array( $palette ) ) {
		return false;
	}

	return ! empty( $palette['allowCustomColors'] ) || ! empty( $palette['allow_custom'] );
}

/**
 * #RRGGBB to hue (0–360), saturation (0–1) and value (0–1).
 *
 * @param mixed $hex Hex color.
 * @return array{h: float, s: float, v: float}|null
 */
function bashaer_swing_chair_hex_to_hsv( $hex ) {
	$hex = bashaer_swing_chair_parse_hex( $hex );

	if ( '' === $hex ) {
		return null;
	}

	$r   = hexdec( substr( $hex, 1, 2 ) ) / 255;
	$g   = hexdec( substr( $hex, 3, 2 ) ) / 255;
	$b   = hexdec( substr( $hex, 5, 2 ) ) / 255;
	$max = max( $r, $g, $b );
	$min = min( $r, $g, $b );
	$d   = $max - $min;
	$h   = 0.0;
	$s   = $max <= 0 ? 0.0 : $d / $max;

	if ( $d > 0 ) {
		if ( $r >= $g && $r >= $b ) {
			$h = fmod( ( $g - $b ) / $d, 6 );
		} elseif ( $g >= $r && $g >= $b ) {
			$h = ( ( $b - $r ) / $d ) + 2;
		} else {
			$h = ( ( $r - $g ) / $d ) + 4;
		}

		$h *= 60;

		if ( $h < 0 ) {
			$h += 360;
		}
	}

	return array(
		'h' => $h,
		's' => $s,
		'v' => $max,
	);
}

/**
 * HSV to #RRGGBB.
 *
 * @param float $h Hue, degrees.
 * @param float $s Saturation, 0–1.
 * @param float $v Value, 0–1.
 * @return string
 */
function bashaer_swing_chair_hsv_to_hex( $h, $s, $v ) {
	$h = fmod( (float) $h, 360 );

	if ( $h < 0 ) {
		$h += 360;
	}

	$s  = max( 0, min( 1, (float) $s ) );
	$v  = max( 0, min( 1, (float) $v ) );
	$c  = $v * $s;
	$x  = $c * ( 1 - abs( fmod( $h / 60, 2 ) - 1 ) );
	$m  = $v - $c;
	$rp = 0.0;
	$gp = 0.0;
	$bp = 0.0;

	if ( $h < 60 ) {
		$rp = $c;
		$gp = $x;
	} elseif ( $h < 120 ) {
		$rp = $x;
		$gp = $c;
	} elseif ( $h < 180 ) {
		$gp = $c;
		$bp = $x;
	} elseif ( $h < 240 ) {
		$gp = $x;
		$bp = $c;
	} elseif ( $h < 300 ) {
		$rp = $x;
		$bp = $c;
	} else {
		$rp = $c;
		$bp = $x;
	}

	return sprintf(
		'#%02X%02X%02X',
		(int) round( ( $rp + $m ) * 255 ),
		(int) round( ( $gp + $m ) * 255 ),
		(int) round( ( $bp + $m ) * 255 )
	);
}

/**
 * Palette entry by id.
 *
 * @param array  $palette Palette with a colors list.
 * @param string $id      Color id.
 * @return array|null
 */
function bashaer_swing_chair_find_color( $palette, $id ) {
	if ( ! isset( $palette['colors'] ) || ! is_array( $palette['colors'] ) ) {
		return null;
	}

	foreach ( $palette['colors'] as $color ) {
		if ( is_array( $color ) && isset( $color['id'] ) && (string) $color['id'] === $id ) {
			return $color;
		}
	}

	return null;
}

/**
 * Model row by id.
 *
 * @param array  $catalog Catalog.
 * @param string $id      Model id.
 * @return array|null
 */
function bashaer_swing_chair_find_model( $catalog, $id ) {
	if ( ! isset( $catalog['models'] ) || ! is_array( $catalog['models'] ) ) {
		return null;
	}

	foreach ( $catalog['models'] as $model ) {
		if ( is_array( $model ) && isset( $model['id'] ) && (string) $model['id'] === $id ) {
			return $model;
		}
	}

	return null;
}

/**
 * Resolve one palette choice.
 *
 * Custom hex is accepted only when that palette sets allow_custom.
 * The posted hex is ignored for a listed swatch; the catalog hex wins.
 *
 * @param array  $palette Palette.
 * @param string $id      Posted id, or "custom".
 * @param string $hex     Posted hex, used for custom only.
 * @return array|null Color fields, or null when the choice is not allowed.
 */
function bashaer_swing_chair_resolve_color( $palette, $id, $hex ) {
	if ( 'custom' === $id ) {
		if ( ! bashaer_swing_chair_allows_custom( $palette ) ) {
			return null;
		}

		$custom_hex = bashaer_swing_chair_hex( $hex );

		if ( '' === $custom_hex ) {
			return null;
		}

		$name = isset( $palette['custom_name'] ) ? (string) $palette['custom_name'] : 'Custom';

		return array(
			'id'    => 'custom',
			'name'  => '' !== $name ? $name : 'Custom',
			'hex'   => $custom_hex,
			'extra' => isset( $palette['custom_extra'] ) ? (int) $palette['custom_extra'] : 0,
		);
	}

	$color = bashaer_swing_chair_find_color( $palette, $id );

	if ( ! is_array( $color ) ) {
		return null;
	}

	$catalog_hex = bashaer_swing_chair_hex( isset( $color['hex'] ) ? $color['hex'] : '' );

	if ( '' === $catalog_hex ) {
		return null;
	}

	return array(
		'id'    => (string) $color['id'],
		'name'  => isset( $color['name'] ) ? (string) $color['name'] : (string) $color['id'],
		'hex'   => $catalog_hex,
		'extra' => isset( $color['extra'] ) ? (int) $color['extra'] : 0,
	);
}

/**
 * Validate a posted selection against the catalog.
 *
 * Error codes: model, wicker, cushion, frame, catalog.
 *
 * @param array $input   Posted fields. Keys match the form control names.
 * @param array $catalog Catalog from bashaer_swing_chair_catalog().
 * @return array{ok: bool, error: string, selection: array}
 */
function bashaer_swing_chair_normalize( $input, $catalog ) {
	$fail = static function ( $code ) {
		return array(
			'ok'        => false,
			'error'     => (string) $code,
			'selection' => array(),
		);
	};

	if ( ! is_array( $input ) || ! is_array( $catalog ) || empty( $catalog['palettes'] ) || ! is_array( $catalog['palettes'] ) ) {
		return $fail( 'catalog' );
	}

	$palettes = $catalog['palettes'];

	foreach ( array( 'wicker', 'cushion', 'frame' ) as $part ) {
		if ( empty( $palettes[ $part ] ) || ! is_array( $palettes[ $part ] ) ) {
			return $fail( 'catalog' );
		}
	}

	$model_id = bashaer_swing_chair_slug( isset( $input['bashaer_swing_model'] ) ? $input['bashaer_swing_model'] : '' );
	$model    = bashaer_swing_chair_find_model( $catalog, $model_id );

	if ( ! is_array( $model ) ) {
		return $fail( 'model' );
	}

	$wicker = bashaer_swing_chair_resolve_color(
		$palettes['wicker'],
		bashaer_swing_chair_slug( isset( $input['bashaer_swing_wicker'] ) ? $input['bashaer_swing_wicker'] : '' ),
		isset( $input['bashaer_swing_wicker_hex'] ) ? (string) $input['bashaer_swing_wicker_hex'] : ''
	);

	if ( ! is_array( $wicker ) ) {
		return $fail( 'wicker' );
	}

	$cushion = bashaer_swing_chair_resolve_color(
		$palettes['cushion'],
		bashaer_swing_chair_slug( isset( $input['bashaer_swing_cushion'] ) ? $input['bashaer_swing_cushion'] : '' ),
		isset( $input['bashaer_swing_cushion_hex'] ) ? (string) $input['bashaer_swing_cushion_hex'] : ''
	);

	if ( ! is_array( $cushion ) ) {
		return $fail( 'cushion' );
	}

	$frame_palette = $palettes['frame'];
	$frame_palette['allow_custom']       = false;
	$frame_palette['allowCustomColors']  = false;

	$frame = bashaer_swing_chair_resolve_color(
		$frame_palette,
		bashaer_swing_chair_slug( isset( $input['bashaer_swing_frame'] ) ? $input['bashaer_swing_frame'] : '' ),
		isset( $input['bashaer_swing_frame_hex'] ) ? (string) $input['bashaer_swing_frame_hex'] : ''
	);

	if ( ! is_array( $frame ) ) {
		return $fail( 'frame' );
	}

	$price = (int) ( isset( $model['base_price'] ) ? $model['base_price'] : 0 );
	$price += (int) $wicker['extra'] + (int) $cushion['extra'] + (int) $frame['extra'];

	if ( $price < 0 ) {
		$price = 0;
	}

	$selection = array(
		'model'        => (string) $model['id'],
		'model_name'   => isset( $model['name'] ) ? (string) $model['name'] : (string) $model['id'],
		'size'         => isset( $model['size'] ) ? (string) $model['size'] : '',
		'wicker_id'    => (string) $wicker['id'],
		'wicker_name'  => (string) $wicker['name'],
		'wicker_hex'   => (string) $wicker['hex'],
		'cushion_id'   => (string) $cushion['id'],
		'cushion_name' => (string) $cushion['name'],
		'cushion_hex'  => (string) $cushion['hex'],
		'frame'        => (string) $frame['id'],
		'frame_name'   => (string) $frame['name'],
		'frame_hex'    => (string) $frame['hex'],
		'price'        => $price,
	);

	$selection['signature'] = bashaer_swing_chair_signature( $selection );

	return array(
		'ok'        => true,
		'error'     => '',
		'selection' => $selection,
	);
}

/**
 * Identity of a customized line.
 *
 * Same signature merges in the cart. A different color, model or frame
 * produces a different signature and a separate line.
 *
 * @param array $selection Normalized selection.
 * @return string
 */
function bashaer_swing_chair_signature( $selection ) {
	$parts = array(
		isset( $selection['model'] ) ? (string) $selection['model'] : '',
		isset( $selection['wicker_id'] ) ? (string) $selection['wicker_id'] : '',
		isset( $selection['wicker_hex'] ) ? strtolower( (string) $selection['wicker_hex'] ) : '',
		isset( $selection['cushion_id'] ) ? (string) $selection['cushion_id'] : '',
		isset( $selection['cushion_hex'] ) ? strtolower( (string) $selection['cushion_hex'] ) : '',
		isset( $selection['frame'] ) ? (string) $selection['frame'] : '',
	);

	return implode( '|', $parts );
}

/**
 * Fields WooCommerce hashes into the cart line id.
 *
 * Display names stay out of this list so a translated label cannot split
 * two otherwise identical chairs. The price is included so a later catalog
 * edit does not merge a line that was priced differently.
 *
 * @param array $selection Normalized selection.
 * @return array<string, int|string>
 */
function bashaer_swing_chair_cart_identity( $selection ) {
	return array(
		'model'       => isset( $selection['model'] ) ? (string) $selection['model'] : '',
		'wicker_id'   => isset( $selection['wicker_id'] ) ? (string) $selection['wicker_id'] : '',
		'wicker_hex'  => isset( $selection['wicker_hex'] ) ? (string) $selection['wicker_hex'] : '',
		'cushion_id'  => isset( $selection['cushion_id'] ) ? (string) $selection['cushion_id'] : '',
		'cushion_hex' => isset( $selection['cushion_hex'] ) ? (string) $selection['cushion_hex'] : '',
		'frame'       => isset( $selection['frame'] ) ? (string) $selection['frame'] : '',
		'price'       => isset( $selection['price'] ) ? (int) $selection['price'] : 0,
	);
}
