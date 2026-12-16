<?php
/**
 * Product card.
 *
 * The save button is a sibling of the card link, never inside it, so the
 * link and the button stay separate controls.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_product = $args['product'] ?? null;
$bashaer_eager   = ! empty( $args['eager'] );

if ( ! $bashaer_product instanceof WC_Product ) {
	return;
}

$bashaer_image_id = (int) $bashaer_product->get_image_id();
$bashaer_gallery  = $bashaer_product->get_gallery_image_ids();
$bashaer_hover_id = isset( $bashaer_gallery[0] ) ? (int) $bashaer_gallery[0] : 0;
$bashaer_room_id  = function_exists( 'bashaer_furniture_room_image_id' ) ? bashaer_furniture_room_image_id( $bashaer_product ) : 0;

if ( $bashaer_image_id < 1 && $bashaer_room_id > 0 ) {
	$bashaer_image_id = $bashaer_room_id;
} elseif ( $bashaer_room_id > 0 && $bashaer_room_id !== $bashaer_image_id ) {
	$bashaer_hover_id = $bashaer_room_id;
}
$bashaer_image_attr = array(
	'class'    => 'h-full w-full object-cover',
	'sizes'    => '(min-width: 1024px) 300px, 45vw',
	'loading'  => $bashaer_eager ? 'eager' : 'lazy',
	'decoding' => 'async',
	'alt'      => $bashaer_product->get_name(),
);

if ( $bashaer_eager ) {
	$bashaer_image_attr['fetchpriority'] = 'high';
}
?>
<div class="bsh-card-wrap">
	<a class="bsh-card" href="<?php echo esc_url( function_exists( 'bashaer_sofa_product_color_url' ) ? bashaer_sofa_product_color_url( $bashaer_product ) : $bashaer_product->get_permalink() ); ?>">
		<span class="bsh-card-media">
			<?php
			if ( $bashaer_image_id > 0 ) {
				echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes attributes.
					$bashaer_image_id,
					BASHAER_SIZE_CARD,
					false,
					$bashaer_image_attr
				);
			} else {
				echo wc_placeholder_img( BASHAER_SIZE_CARD, $bashaer_image_attr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes attributes.
			}

			/*
			 * Second photo. Hidden below md, and lazy, so a phone never requests
			 * an image it cannot reveal.
			 */
			if ( $bashaer_hover_id > 0 ) {
				echo bashaer_defer_hover_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes attributes; helper only rewrites src.
					wp_get_attachment_image(
						$bashaer_hover_id,
						BASHAER_SIZE_CARD,
						false,
						array(
							'class'       => 'bsh-card-img-alt h-full w-full object-cover',
							'sizes'       => '(min-width: 1024px) 300px, 45vw',
							'alt'         => $bashaer_product->get_name(),
							'aria-hidden' => 'true',
						)
					)
				);
			}

			$bashaer_previous_product = $GLOBALS['product'] ?? null;
			$GLOBALS['product']       = $bashaer_product;
			woocommerce_show_product_loop_sale_flash();
			$GLOBALS['product'] = $bashaer_previous_product;
			?>
		</span>

		<?php
		if ( function_exists( 'bashaer_product_card_size_badge' ) ) {
			bashaer_product_card_size_badge( $bashaer_product );
		}
		?>

		<span class="bsh-card-name"><?php echo esc_html( $bashaer_product->get_name() ); ?></span>

		<?php $bashaer_price = $bashaer_product->get_price_html(); ?>
		<?php if ( $bashaer_price ) : ?>
			<span class="bsh-card-price"><?php echo wp_kses_post( $bashaer_price ); ?></span>
		<?php endif; ?>
	</a>

	<?php
	if ( function_exists( 'bashaer_wishlist_button' ) ) {
		bashaer_wishlist_button( $bashaer_product );
	}
	?>
</div>
