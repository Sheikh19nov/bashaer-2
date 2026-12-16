<?php
/**
 * Luminance grades for the furniture colour preview.
 *
 * Keep the numbers in step with src/js/material-color.js. The swatch hex is
 * what the customer picks. The render hex is only what is painted on the photo.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preset ids the customizer accepts.
 *
 * @return string[]
 */
function bashaer_material_ids() {
	return array( 'wicker-rattan', 'fabric-linen', 'fabric-velvet', 'fabric-boucle', 'metal-matte', 'metal-gloss' );
}

/**
 * Weights before the selected colour shifts them.
 *
 * @param string $material Preset id.
 * @return array{contrast: float, shadow: float, spec: float, specMode: string, color: float}
 */
function bashaer_material_profile( $material ) {
	$profiles = array(
		'wicker-rattan' => array( 'contrast' => 1.28, 'shadow' => 0.62, 'spec' => 0.18, 'specMode' => 'soft-light', 'color' => 0.9 ),
		'fabric-linen'  => array( 'contrast' => 1.12, 'shadow' => 0.48, 'spec' => 0.14, 'specMode' => 'soft-light', 'color' => 0.92 ),
		'fabric-boucle' => array( 'contrast' => 1.12, 'shadow' => 0.48, 'spec' => 0.14, 'specMode' => 'soft-light', 'color' => 0.92 ),
		'fabric-velvet' => array( 'contrast' => 0.92, 'shadow' => 0.70, 'spec' => 0.32, 'specMode' => 'screen', 'color' => 0.88 ),
		'metal-matte'   => array( 'contrast' => 0.85, 'shadow' => 0.22, 'spec' => 0.08, 'specMode' => 'soft-light', 'color' => 0.7 ),
		'metal-gloss'   => array( 'contrast' => 1.05, 'shadow' => 0.28, 'spec' => 0.42, 'specMode' => 'screen', 'color' => 0.75 ),
	);

	return isset( $profiles[ $material ] ) ? $profiles[ $material ] : $profiles['fabric-linen'];
}

/**
 * @param string $hex #RRGGBB or RRGGBB.
 * @return string
 */
function bashaer_material_hex( $hex ) {
	$hex = strtoupper( ltrim( (string) $hex, '#' ) );

	if ( ! preg_match( '/^[0-9A-F]{6}$/', $hex ) ) {
		return '';
	}

	return '#' . $hex;
}

/**
 * sRGB channel to linear light.
 *
 * @param int $channel 0–255.
 * @return float
 */
function bashaer_material_linear( $channel ) {
	$value = max( 0, min( 255, (int) $channel ) ) / 255;

	if ( $value <= 0.04045 ) {
		return $value / 12.92;
	}

	return pow( ( $value + 0.055 ) / 1.055, 2.4 );
}

/**
 * CIE L* of a display hex.
 *
 * @param string $hex #RRGGBB.
 * @return float
 */
function bashaer_material_lightness( $hex ) {
	$hex = bashaer_material_hex( $hex );

	if ( '' === $hex ) {
		return 50.0;
	}

	$r = hexdec( substr( $hex, 1, 2 ) );
	$g = hexdec( substr( $hex, 3, 2 ) );
	$b = hexdec( substr( $hex, 5, 2 ) );
	$y = ( 0.2126 * bashaer_material_linear( $r ) ) + ( 0.7152 * bashaer_material_linear( $g ) ) + ( 0.0722 * bashaer_material_linear( $b ) );

	if ( $y <= 0.008856 ) {
		return $y * 903.3;
	}

	return ( 116 * pow( $y, 1 / 3 ) ) - 16;
}

/**
 * @param string $from   #RRGGBB.
 * @param string $toward #RRGGBB.
 * @param float  $amount 0–1.
 * @return string
 */
function bashaer_material_mix( $from, $toward, $amount ) {
	$from   = bashaer_material_hex( $from );
	$toward = bashaer_material_hex( $toward );

	if ( '' === $from || '' === $toward ) {
		return $from;
	}

	$mixed = '#';

	for ( $i = 0; $i < 3; $i++ ) {
		$start  = hexdec( substr( $from, 1 + ( $i * 2 ), 2 ) );
		$end    = hexdec( substr( $toward, 1 + ( $i * 2 ), 2 ) );
		$mixed .= strtoupper( str_pad( dechex( (int) round( $start + ( ( $end - $start ) * $amount ) ) ), 2, '0', STR_PAD_LEFT ) );
	}

	return $mixed;
}

/**
 * @param string $material Preset id.
 * @param string $hex      Swatch hex.
 * @param string $render   Optional calibrated render hex.
 * @return array{render: string, contrast: float, bright: float, shadow: float, spec: float, color: float, specMode: string}
 */
function bashaer_material_grade( $material, $hex, $render = '' ) {
	$profile  = bashaer_material_profile( $material );
	$explicit = bashaer_material_hex( $render );
	$swatch   = bashaer_material_hex( $hex );
	$source   = '' !== $explicit ? $explicit : $swatch;

	if ( '' === $explicit && '' !== $source ) {
		$tone = bashaer_material_lightness( $source );

		if ( $tone >= 88 ) {
			$source = bashaer_material_mix( $source, '#E6DFD2', 0.2 );
		} elseif ( $tone <= 16 ) {
			$source = bashaer_material_mix( $source, '#3A3632', 0.26 );
		}
	}

	if ( '' === $source ) {
		$source = '#3A3A3C';
	}

	$amount = bashaer_material_lightness( $source ) / 100;
	$light  = $amount > 0.72;
	$dark   = $amount < 0.28;
	$bright = 0.82 + ( pow( max( 0, $amount ), 0.8 ) * 0.48 );
	$shadow = $profile['shadow'] * ( $dark ? 0.38 : ( $light ? 0.42 : 1 ) );
	$spec   = $profile['spec'] * ( $dark ? 1.6 : ( $light ? 0.55 : 1 ) );
	$color  = $profile['color'] * ( $dark ? 0.84 : ( $light ? 0.9 : 1 ) );

	return array(
		'render'   => $source,
		'contrast' => (float) $profile['contrast'],
		'bright'   => round( $bright, 3 ),
		'shadow'   => round( min( 0.75, max( 0.08, $shadow ) ), 3 ),
		'spec'     => round( min( 0.5, max( 0.04, $spec ) ), 3 ),
		'color'    => round( min( 1, max( 0.55, $color ) ), 3 ),
		'specMode' => $profile['specMode'],
	);
}

/**
 * CSS custom properties for one coloured part.
 *
 * @param string $material Preset id.
 * @param string $hex      Swatch hex.
 * @param string $render   Optional calibrated render hex.
 * @return string
 */
function bashaer_material_style( $material, $hex, $render = '' ) {
	$grade = bashaer_material_grade( $material, $hex, $render );

	return '--mat-render:' . $grade['render']
		. ';--mat-contrast:' . $grade['contrast']
		. ';--mat-bright:' . $grade['bright']
		. ';--mat-shadow:' . $grade['shadow']
		. ';--mat-spec:' . $grade['spec']
		. ';--mat-color:' . $grade['color']
		. ';--mat-spec-mode:' . $grade['specMode'];
}
