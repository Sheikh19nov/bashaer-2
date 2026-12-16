<?php
/**
 * Selection validation and cart-line identity.
 *
 * Run from the plugin root:
 * php tests/swing-chair-validate.php
 *
 * @package Bashaer_Functionality
 */

define( 'ABSPATH', __DIR__ );

require dirname( __DIR__ ) . '/includes/swing-chair/selection.php';

$failed = 0;

/**
 * @param bool   $condition Condition.
 * @param string $message   Failure message.
 */
function bashaer_swing_test( $condition, $message ) {
	global $failed;

	if ( $condition ) {
		echo "ok  {$message}\n";
		return;
	}

	$failed++;
	echo "FAIL {$message}\n";
}

/**
 * Small catalog. Extras are non-zero here so the price sum is proven.
 * The store catalog keeps extras at 0.
 *
 * @return array
 */
function bashaer_swing_test_catalog() {
	return array(
		'palettes' => array(
			'wicker'  => array(
				'allow_custom' => true,
				'custom_name'  => 'Custom',
				'custom_extra' => 500,
				'colors'       => array(
					array( 'id' => 'black', 'name' => 'Black', 'hex' => '#1A1A1A', 'extra' => 0 ),
					array( 'id' => 'brown', 'name' => 'Brown', 'hex' => '#6B4423', 'extra' => 200 ),
				),
			),
			'cushion' => array(
				'allow_custom' => false,
				'colors'       => array(
					array( 'id' => 'cream', 'name' => 'Cream', 'hex' => '#F3E6D0', 'extra' => 0 ),
					array( 'id' => 'navy', 'name' => 'Navy', 'hex' => '#1E3358', 'extra' => 300 ),
				),
			),
			'frame'   => array(
				'allow_custom' => false,
				'colors'       => array(
					array( 'id' => 'black', 'name' => 'Black', 'hex' => '#141414', 'extra' => 0 ),
					array( 'id' => 'white', 'name' => 'White', 'hex' => '#F5F5F2', 'extra' => 0 ),
				),
			),
		),
		'models'   => array(
			array(
				'id'         => 'single-egg',
				'name'       => 'Single-seater egg',
				'size'       => 'Seat about 80 × 70 cm',
				'base_price' => 18900,
			),
			array(
				'id'         => 'double-seater',
				'name'       => 'Double-seater swing',
				'size'       => 'Seat about 120 × 70 cm',
				'base_price' => 32900,
			),
		),
	);
}

$catalog = bashaer_swing_test_catalog();

$valid = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'   => 'single-egg',
		'bashaer_swing_wicker'  => 'brown',
		'bashaer_swing_cushion' => 'cream',
		'bashaer_swing_frame'   => 'black',
	),
	$catalog
);

bashaer_swing_test( ! empty( $valid['ok'] ), 'listed colors are accepted' );
bashaer_swing_test( 19100 === $valid['selection']['price'], 'price is base plus wicker extra' );
bashaer_swing_test( '#6B4423' === $valid['selection']['wicker_hex'], 'wicker hex comes from the catalog' );
bashaer_swing_test( 'Brown' === $valid['selection']['wicker_name'], 'wicker name is stored' );

$same = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'      => 'single-egg',
		'bashaer_swing_wicker'     => 'brown',
		'bashaer_swing_wicker_hex' => '#000000',
		'bashaer_swing_cushion'    => 'cream',
		'bashaer_swing_frame'      => 'black',
	),
	$catalog
);

bashaer_swing_test(
	$valid['selection']['signature'] === $same['selection']['signature'],
	'identical chairs share a cart signature even if a stray hex is posted'
);
bashaer_swing_test(
	bashaer_swing_chair_cart_identity( $valid['selection'] ) === bashaer_swing_chair_cart_identity( $same['selection'] ),
	'identical chairs share cart identity so the lines merge'
);

$other = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'   => 'single-egg',
		'bashaer_swing_wicker'  => 'black',
		'bashaer_swing_cushion' => 'navy',
		'bashaer_swing_frame'   => 'white',
	),
	$catalog
);

bashaer_swing_test(
	$valid['selection']['signature'] !== $other['selection']['signature'],
	'different colors are a separate cart line'
);
bashaer_swing_test( 19200 === $other['selection']['price'], 'cushion extra is added' );

$custom = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'      => 'double-seater',
		'bashaer_swing_wicker'     => 'custom',
		'bashaer_swing_wicker_hex' => '#abc',
		'bashaer_swing_cushion'    => 'cream',
		'bashaer_swing_frame'      => 'white',
	),
	$catalog
);

bashaer_swing_test( empty( $custom['ok'] ) && 'wicker' === $custom['error'], 'custom wicker requires a 6-digit hex' );

$custom_ok = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'      => 'double-seater',
		'bashaer_swing_wicker'     => 'custom',
		'bashaer_swing_wicker_hex' => ' #ab12ef ',
		'bashaer_swing_cushion'    => 'cream',
		'bashaer_swing_frame'      => 'white',
	),
	$catalog
);

bashaer_swing_test( ! empty( $custom_ok['ok'] ), 'custom wicker hex is accepted' );
bashaer_swing_test( '#AB12EF' === $custom_ok['selection']['wicker_hex'], 'custom hex is normalized' );
bashaer_swing_test( 33400 === $custom_ok['selection']['price'], 'custom extra is added to the model base' );

$frame = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'   => 'single-egg',
		'bashaer_swing_wicker'  => 'black',
		'bashaer_swing_cushion' => 'cream',
		'bashaer_swing_frame'   => 'red',
	),
	$catalog
);

bashaer_swing_test( empty( $frame['ok'] ) && 'frame' === $frame['error'], 'frame rejects anything except black or white' );

$cushion = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'   => 'single-egg',
		'bashaer_swing_wicker'  => 'black',
		'bashaer_swing_cushion' => 'custom',
		'bashaer_swing_frame'   => 'black',
	),
	$catalog
);

bashaer_swing_test( empty( $cushion['ok'] ) && 'cushion' === $cushion['error'], 'cushion rejects a custom color' );

$model = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'   => 'not-a-chair',
		'bashaer_swing_wicker'  => 'black',
		'bashaer_swing_cushion' => 'cream',
		'bashaer_swing_frame'   => 'black',
	),
	$catalog
);

bashaer_swing_test( empty( $model['ok'] ) && 'model' === $model['error'], 'unknown model is rejected' );

bashaer_swing_test( '#210ECC' === bashaer_swing_chair_hex( ' #210ecc ' ), 'validation keeps a 6-digit hex and uppercases it' );
bashaer_swing_test( '' === bashaer_swing_chair_hex( '#abc' ), 'validation rejects 3-digit hex' );
bashaer_swing_test( '' === bashaer_swing_chair_hex( '210ECC' ), 'validation rejects a hex with no hash' );
bashaer_swing_test( '' === bashaer_swing_chair_hex( '#210ECCGG' ), 'validation rejects a non-hex string' );

bashaer_swing_test( '#210ECC' === bashaer_swing_chair_parse_hex( '210ecc' ), 'parser accepts 6 digits without a hash' );
bashaer_swing_test( '#AABBCC' === bashaer_swing_chair_parse_hex( '#abc' ), 'parser expands 3-digit hex' );
bashaer_swing_test( '#AABBCC' === bashaer_swing_chair_parse_hex( 'abc' ), 'parser expands 3 digits without a hash' );
bashaer_swing_test( '' === bashaer_swing_chair_parse_hex( 'zz' ), 'parser ignores invalid text' );
bashaer_swing_test( '' === bashaer_swing_chair_parse_hex( '#12' ), 'parser ignores a short hex' );

$red = bashaer_swing_chair_hex_to_hsv( '#FF0000' );
bashaer_swing_test( is_array( $red ) && 0.0 === round( $red['h'], 4 ) && 1.0 === round( $red['s'], 4 ) && 1.0 === round( $red['v'], 4 ), 'red is hue 0, full saturation and value' );
bashaer_swing_test( '#FF0000' === bashaer_swing_chair_hsv_to_hex( 0, 1, 1 ), 'hsv red converts to #FF0000' );
bashaer_swing_test( '#FFFFFF' === bashaer_swing_chair_hsv_to_hex( 0, 0, 1 ), 'hsv white converts to #FFFFFF' );
bashaer_swing_test( '#000000' === bashaer_swing_chair_hsv_to_hex( 200, 1, 0 ), 'hsv black converts to #000000' );

foreach ( array( '#210ECC', '#FF0000', '#00FF00', '#0000FF', '#FFFFFF', '#000000', '#C4A574' ) as $round_hex ) {
	$hsv = bashaer_swing_chair_hex_to_hsv( $round_hex );
	bashaer_swing_test(
		is_array( $hsv ) && $round_hex === bashaer_swing_chair_hsv_to_hex( $hsv['h'], $hsv['s'], $hsv['v'] ),
		$round_hex . ' round-trips through hsv'
	);
}

$cushion_on = $catalog;
$cushion_on['palettes']['cushion']['allowCustomColors'] = true;
$cushion_on['palettes']['cushion']['custom_name']       = 'Custom';
$cushion_on['palettes']['cushion']['custom_extra']      = 0;

$cushion_hex = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'       => 'single-egg',
		'bashaer_swing_wicker'      => 'black',
		'bashaer_swing_cushion'     => 'custom',
		'bashaer_swing_cushion_hex' => '#210ecc',
		'bashaer_swing_frame'       => 'black',
	),
	$cushion_on
);

bashaer_swing_test( ! empty( $cushion_hex['ok'] ), 'cushion accepts a custom hex when allowCustomColors is on' );
bashaer_swing_test( 'Custom' === $cushion_hex['selection']['cushion_name'], 'custom cushion name is Custom' );
bashaer_swing_test( '#210ECC' === $cushion_hex['selection']['cushion_hex'], 'custom cushion hex is stored uppercase' );

$frame_on = $catalog;
$frame_on['palettes']['frame']['allowCustomColors'] = true;

$frame_hex = bashaer_swing_chair_normalize(
	array(
		'bashaer_swing_model'     => 'single-egg',
		'bashaer_swing_wicker'    => 'black',
		'bashaer_swing_cushion'   => 'cream',
		'bashaer_swing_frame'     => 'custom',
		'bashaer_swing_frame_hex' => '#FF0000',
	),
	$frame_on
);

bashaer_swing_test( empty( $frame_hex['ok'] ) && 'frame' === $frame_hex['error'], 'frame rejects a custom hex even if the flag is on' );

if ( $failed > 0 ) {
	echo "\n{$failed} failed\n";
	exit( 1 );
}

echo "\nall passed\n";
exit( 0 );
