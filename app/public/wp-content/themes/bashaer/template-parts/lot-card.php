<?php
/**
 * Daily lot card for the archive grid.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_id       = get_the_ID();
$bashaer_can_view = bashaer_can_view_wholesale();
$bashaer_images   = bashaer_lot_image_ids( $bashaer_id );
$bashaer_image    = $bashaer_images[0] ?? 0;
$bashaer_terms    = get_the_terms( $bashaer_id, \Bashaer\Modules\Cpt_Wholesale_Lot::TAX_CATEGORY );
$bashaer_cats     = ( $bashaer_terms && ! is_wp_error( $bashaer_terms ) )
	? implode( ', ', wp_list_pluck( $bashaer_terms, 'name' ) )
	: '';
global $wp_query;
$bashaer_eager    = $wp_query instanceof WP_Query && 0 === (int) $wp_query->current_post;
?>

<article class="bsh-lot-card<?php echo ( $bashaer_can_view && \Bashaer\Modules\Cpt_Wholesale_Lot::STATUS_SOLD_OUT === bashaer_lot_status( $bashaer_id ) ) ? ' is-sold-out' : ''; ?>">
	<a class="bsh-lot-card-link" href="<?php the_permalink(); ?>">
		<span class="bsh-lot-card-media">
			<?php
			if ( $bashaer_image ) {
				echo wp_get_attachment_image(
					$bashaer_image,
					defined( 'BASHAER_SIZE_CARD' ) ? BASHAER_SIZE_CARD : 'bashaer_card',
					false,
					array(
						'class'    => 'bsh-lot-card-img',
						'loading'  => $bashaer_eager ? 'eager' : 'lazy',
						'decoding' => $bashaer_eager ? 'sync' : 'async',
						'alt'      => '',
					)
				);
			}
			?>
			<?php if ( $bashaer_can_view ) : ?>
				<span class="bsh-lot-card-pill"><?php echo wp_kses_post( bashaer_lot_status_pill( bashaer_lot_status( $bashaer_id ) ) ); ?></span>
			<?php endif; ?>
		</span>
		<span class="bsh-lot-card-body">
			<span class="bsh-lot-card-title"><?php the_title(); ?></span>
			<?php if ( $bashaer_cats ) : ?>
				<span class="bsh-lot-card-cats"><?php echo esc_html( $bashaer_cats ); ?></span>
			<?php endif; ?>
			<?php
			if ( $bashaer_can_view ) {
				$bashaer_ref   = (string) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_REF, $bashaer_id );
				$bashaer_price = bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_PRICE, $bashaer_id );
				$bashaer_qty   = bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_QUANTITY, $bashaer_id );
				if ( $bashaer_ref ) {
					echo '<span class="bsh-lot-card-ref">' . esc_html( $bashaer_ref ) . '</span>';
				}
				if ( '' !== $bashaer_price && null !== $bashaer_price ) {
					echo '<span class="bsh-lot-card-price">' . esc_html( bashaer_lot_format_price( $bashaer_price ) ) . '</span>';
				}
				if ( '' !== $bashaer_qty && null !== $bashaer_qty ) {
					echo '<span class="bsh-lot-card-qty">' . esc_html( (string) (int) $bashaer_qty ) . ' ' . esc_html__( 'pcs', 'bashaer' ) . '</span>';
				}
			}
			?>
		</span>
	</a>
</article>
