<?php
/**
 * Swing chair model and color controls.
 *
 * Radios submit with the add-to-cart form. The preview script only updates
 * the picture and the price; the server checks the posted values again.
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

$bashaer_chosen = isset( $bashaer_swing['chosen'] ) && is_array( $bashaer_swing['chosen'] ) ? $bashaer_swing['chosen'] : array();
$bashaer_price  = (int) $bashaer_model['basePrice'];
$bashaer_frame   = isset( $bashaer_chosen['frame'] ) ? $bashaer_chosen['frame'] : array( 'id' => '', 'name' => '', 'hex' => '', 'extra' => 0 );
$bashaer_wicker  = isset( $bashaer_chosen['wicker'] ) ? $bashaer_chosen['wicker'] : array( 'id' => '', 'name' => '', 'hex' => '', 'extra' => 0 );
$bashaer_cushion = isset( $bashaer_chosen['cushion'] ) ? $bashaer_chosen['cushion'] : array( 'id' => '', 'name' => '', 'hex' => '', 'extra' => 0 );
$bashaer_price  += (int) $bashaer_wicker['extra'] + (int) $bashaer_cushion['extra'] + (int) $bashaer_frame['extra'];
?>
<div class="bsh-swing-controls" id="bsh-swing-controls" data-bsh-swing-controls>
	<fieldset class="bsh-swing-group">
		<legend class="bsh-swing-legend"><?php esc_html_e( 'Model', 'bashaer' ); ?></legend>
		<div class="bsh-swing-models" role="radiogroup" aria-label="<?php esc_attr_e( 'Model', 'bashaer' ); ?>">
			<?php foreach ( $bashaer_swing['models'] as $bashaer_option ) : ?>
				<?php
				$bashaer_checked      = $bashaer_option['id'] === $bashaer_model['id'];
				$bashaer_card_layers  = isset( $bashaer_option['layers'] ) && is_array( $bashaer_option['layers'] ) ? $bashaer_option['layers'] : array();
				$bashaer_card_frame   = isset( $bashaer_option['defaults']['frame'] ) ? (string) $bashaer_option['defaults']['frame'] : 'black';
				$bashaer_thumb        = 'white' === $bashaer_card_frame
					? (string) ( $bashaer_card_layers['baseWhite'] ?? '' )
					: (string) ( $bashaer_card_layers['baseBlack'] ?? '' );

				if ( '' === $bashaer_thumb ) {
					$bashaer_thumb = (string) ( $bashaer_card_layers['baseBlack'] ?? $bashaer_card_layers['baseWhite'] ?? '' );
				}
				?>
				<label class="bsh-swing-model">
					<input
						type="radio"
						name="bashaer_swing_model"
						value="<?php echo esc_attr( $bashaer_option['id'] ); ?>"
						<?php checked( $bashaer_checked ); ?>
					>
					<span class="bsh-swing-thumb">
						<?php if ( '' !== $bashaer_thumb ) : ?>
							<img
								src="<?php echo esc_url( $bashaer_thumb ); ?>"
								alt="<?php echo esc_attr( $bashaer_option['name'] ); ?>"
								width="320"
								height="320"
								loading="lazy"
								decoding="async"
							>
						<?php endif; ?>
					</span>
					<span class="bsh-swing-model-name"><?php echo esc_html( $bashaer_option['name'] ); ?></span>
					<span class="bsh-swing-model-size"><?php echo esc_html( $bashaer_option['size'] ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<p class="bsh-swing-price">
		<span class="screen-reader-text"><?php esc_html_e( 'Price', 'bashaer' ); ?></span>
		<span data-bsh-swing-price><?php echo wp_kses_post( wc_price( $bashaer_price ) ); ?></span>
	</p>

	<?php
	$bashaer_groups = array(
		'frame'   => $bashaer_frame,
		'wicker'  => $bashaer_wicker,
		'cushion' => $bashaer_cushion,
	);

	foreach ( $bashaer_groups as $bashaer_part => $bashaer_selected ) :
		$bashaer_palette = $bashaer_swing['palettes'][ $bashaer_part ];
		$bashaer_label   = 'bsh-swing-' . $bashaer_part . '-label';
		?>
		<fieldset class="bsh-swing-group">
			<legend class="bsh-swing-legend" id="<?php echo esc_attr( $bashaer_label ); ?>">
				<?php echo esc_html( $bashaer_palette['label'] ); ?>
				<span data-bsh-swing-name="<?php echo esc_attr( $bashaer_part ); ?>"><?php echo esc_html( $bashaer_selected['name'] ); ?></span>
			</legend>
			<div class="bsh-swing-swatches" role="radiogroup" aria-labelledby="<?php echo esc_attr( $bashaer_label ); ?>">
				<?php foreach ( $bashaer_palette['colors'] as $bashaer_color ) : ?>
					<label class="bsh-swing-swatch">
						<input
							type="radio"
							name="bashaer_swing_<?php echo esc_attr( $bashaer_part ); ?>"
							value="<?php echo esc_attr( $bashaer_color['id'] ); ?>"
							aria-label="<?php echo esc_attr( $bashaer_color['name'] ); ?>"
							<?php checked( $bashaer_color['id'], $bashaer_selected['id'] ); ?>
						>
						<span class="bsh-swing-chip" style="background-color: <?php echo esc_attr( $bashaer_color['hex'] ); ?>"></span>
					</label>
				<?php endforeach; ?>

				<?php if ( 'frame' !== $bashaer_part && ! empty( $bashaer_palette['allowCustom'] ) ) : ?>
					<label class="bsh-swing-swatch bsh-swing-swatch-custom">
						<input
							type="radio"
							name="bashaer_swing_<?php echo esc_attr( $bashaer_part ); ?>"
							value="custom"
							data-bsh-picker-open="<?php echo esc_attr( $bashaer_part ); ?>"
							aria-label="<?php echo esc_attr( $bashaer_palette['customName'] ); ?>"
						>
						<span class="bsh-swing-chip bsh-swing-chip-custom" aria-hidden="true"></span>
					</label>
					<input
						type="hidden"
						name="bashaer_swing_<?php echo esc_attr( $bashaer_part ); ?>_hex"
						value="<?php echo esc_attr( $bashaer_selected['hex'] ); ?>"
						data-bsh-swing-hex="<?php echo esc_attr( $bashaer_part ); ?>"
					>
				<?php endif; ?>
			</div>
		</fieldset>
	<?php endforeach; ?>

	<div class="bsh-picker" data-bsh-picker hidden>
		<button type="button" class="bsh-picker-backdrop" data-bsh-picker-close>
			<span class="screen-reader-text"><?php esc_html_e( 'Close color picker', 'bashaer' ); ?></span>
		</button>
		<div class="bsh-picker-card" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Custom color', 'bashaer' ); ?>">
			<div
				class="bsh-picker-area"
				data-bsh-picker-area
				role="slider"
				tabindex="0"
				aria-label="<?php esc_attr_e( 'Saturation and brightness', 'bashaer' ); ?>"
				aria-valuemin="0"
				aria-valuemax="100"
				aria-valuenow="100"
				aria-valuetext="<?php esc_attr_e( 'Saturation 100%, brightness 100%', 'bashaer' ); ?>"
			>
				<span class="bsh-picker-handle" data-bsh-picker-handle></span>
			</div>
			<div
				class="bsh-picker-hue"
				data-bsh-picker-hue
				role="slider"
				tabindex="0"
				aria-label="<?php esc_attr_e( 'Hue', 'bashaer' ); ?>"
				aria-valuemin="0"
				aria-valuemax="360"
				aria-valuenow="0"
				aria-valuetext="<?php esc_attr_e( 'Hue 0 degrees', 'bashaer' ); ?>"
			>
				<span class="bsh-picker-hue-thumb" data-bsh-picker-hue-thumb></span>
			</div>
			<label class="bsh-picker-hex">
				<span class="screen-reader-text"><?php esc_html_e( 'Hex color', 'bashaer' ); ?></span>
				<input type="text" data-bsh-picker-input spellcheck="false" autocapitalize="characters" autocomplete="off" maxlength="9" inputmode="text" value="#000000">
				<span class="bsh-picker-hex-swatch" data-bsh-picker-swatch></span>
			</label>
		</div>
	</div>

	<button type="button" class="bsh-swing-reset" data-bsh-swing-reset>
		<?php esc_html_e( 'Reset to default', 'bashaer' ); ?>
	</button>
</div>
