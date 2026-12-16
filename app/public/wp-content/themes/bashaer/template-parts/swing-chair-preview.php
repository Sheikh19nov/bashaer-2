<?php
/**
 * Live swing-chair preview.
 *
 * One square stack: the black or white frame photo, then a four-layer
 * wicker pass and the same for the cushion. The frame stays a photograph.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product instanceof WC_Product || ! function_exists( 'bashaer_swing_view_data' ) ) {
	return;
}

$bashaer_swing = bashaer_swing_view_data( $product );
$bashaer_model = null;

foreach ( $bashaer_swing['models'] as $bashaer_candidate ) {
	if ( $bashaer_candidate['id'] === $bashaer_swing['defaultModel'] ) {
		$bashaer_model = $bashaer_candidate;
		break;
	}
}

if ( ! is_array( $bashaer_model ) && ! empty( $bashaer_swing['models'] ) ) {
	$bashaer_model = $bashaer_swing['models'][0];
}

if ( ! is_array( $bashaer_model ) ) {
	return;
}

$bashaer_layers = $bashaer_model['layers'];
$bashaer_chosen = isset( $bashaer_swing['chosen'] ) && is_array( $bashaer_swing['chosen'] ) ? $bashaer_swing['chosen'] : array();
$bashaer_frame  = isset( $bashaer_chosen['frame']['id'] ) ? (string) $bashaer_chosen['frame']['id'] : 'black';
$bashaer_wicker  = isset( $bashaer_chosen['wicker'] ) && is_array( $bashaer_chosen['wicker'] ) ? $bashaer_chosen['wicker'] : array();
$bashaer_cushion = isset( $bashaer_chosen['cushion'] ) && is_array( $bashaer_chosen['cushion'] ) ? $bashaer_chosen['cushion'] : array();
$bashaer_silhouette   = 'white' === $bashaer_frame ? $bashaer_layers['baseWhite'] : $bashaer_layers['baseBlack'];
$bashaer_wicker_mask   = 'white' === $bashaer_frame ? $bashaer_layers['wickerMaskWhite'] : $bashaer_layers['wickerMask'];
$bashaer_wicker_shade  = 'white' === $bashaer_frame && ! empty( $bashaer_layers['wickerShadeWhite'] ) ? $bashaer_layers['wickerShadeWhite'] : $bashaer_layers['wickerShade'];
$bashaer_cushion_mask  = 'white' === $bashaer_frame ? $bashaer_layers['cushionMaskWhite'] : $bashaer_layers['cushionMask'];
$bashaer_cushion_shade = 'white' === $bashaer_frame && ! empty( $bashaer_layers['cushionShadeWhite'] ) ? $bashaer_layers['cushionShadeWhite'] : $bashaer_layers['cushionShade'];
?>
<div class="bsh-swing-preview" data-bsh-swing-preview>
	<script type="application/json" id="bsh-swing-data"><?php echo wp_json_encode( $bashaer_swing, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>

	<div
		class="bsh-swing-stage"
		data-bsh-swing-stage
		role="img"
		aria-label="<?php echo esc_attr( $bashaer_model['name'] ); ?>"
		style="<?php echo esc_attr( '--bsh-silhouette:url(\'' . esc_url( $bashaer_silhouette ) . '\')' ); ?>"
	>
		<div class="bsh-swing-shadow" aria-hidden="true"></div>
		<img
			class="bsh-swing-layer bsh-swing-base<?php echo 'white' === $bashaer_frame ? '' : ' is-on'; ?>"
			data-layer="base"
			data-material="metal-matte"
			data-frame="black"
			alt="<?php echo esc_attr( $bashaer_model['name'] ); ?>"
			width="1600"
			height="1600"
			decoding="async"
			<?php echo 'white' === $bashaer_frame ? '' : 'src="' . esc_url( $bashaer_layers['baseBlack'] ) . '"'; ?>
		>
		<img
			class="bsh-swing-layer bsh-swing-base<?php echo 'white' === $bashaer_frame ? ' is-on' : ''; ?>"
			data-layer="base"
			data-material="metal-matte"
			data-frame="white"
			alt="<?php echo esc_attr( $bashaer_model['name'] ); ?>"
			width="1600"
			height="1600"
			decoding="async"
			<?php echo 'white' === $bashaer_frame ? 'src="' . esc_url( $bashaer_layers['baseWhite'] ) . '"' : ''; ?>
		>
		<?php
		$bashaer_parts = array(
			'wicker'  => array(
				'color' => $bashaer_wicker,
				'mask'  => $bashaer_wicker_mask,
				'shade' => $bashaer_wicker_shade,
			),
			'cushion' => array(
				'color' => $bashaer_cushion,
				'mask'  => $bashaer_cushion_mask,
				'shade' => $bashaer_cushion_shade,
			),
		);

		foreach ( $bashaer_parts as $bashaer_part => $bashaer_part_data ) {
			$bashaer_part_material = isset( $bashaer_swing['palettes'][ $bashaer_part ]['material'] ) ? (string) $bashaer_swing['palettes'][ $bashaer_part ]['material'] : ( 'wicker' === $bashaer_part ? 'wicker-rattan' : 'fabric-linen' );
			$bashaer_part_hex      = isset( $bashaer_part_data['color']['hex'] ) ? (string) $bashaer_part_data['color']['hex'] : '';
			$bashaer_part_render   = isset( $bashaer_part_data['color']['render'] ) ? (string) $bashaer_part_data['color']['render'] : '';
			$bashaer_part_style    = function_exists( 'bashaer_material_style' ) ? bashaer_material_style( $bashaer_part_material, $bashaer_part_hex, $bashaer_part_render ) : '';
			$bashaer_part_style .= ';--bsh-mask:url(\'' . esc_url( $bashaer_part_data['mask'] ) . '\');--bsh-shade:url(\'' . esc_url( $bashaer_part_data['shade'] ) . '\')';
			?>
		<div
			class="bsh-swing-part"
			data-part="<?php echo esc_attr( $bashaer_part ); ?>"
			data-material="<?php echo esc_attr( $bashaer_part_material ); ?>"
			style="<?php echo esc_attr( $bashaer_part_style ); ?>"
			<?php echo empty( $bashaer_part_data['mask'] ) ? 'hidden' : ''; ?>
		>
			<span class="bsh-mat-texture" aria-hidden="true"></span>
			<span class="bsh-mat-color" aria-hidden="true"></span>
			<span class="bsh-mat-shadow" aria-hidden="true"></span>
			<span class="bsh-mat-spec" aria-hidden="true"></span>
		</div>
			<?php
		}
		?>
		<div class="bsh-swing-dim" aria-hidden="true"></div>
		<div class="bsh-swing-glow" aria-hidden="true"></div>
	</div>

	<p class="bsh-swing-note"><?php esc_html_e( 'Colours on screen may vary slightly from the actual product.', 'bashaer' ); ?></p>
</div>
