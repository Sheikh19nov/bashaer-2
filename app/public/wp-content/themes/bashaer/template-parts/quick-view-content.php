<?php
/**
 * Quick view body: gallery, title, price, excerpt, stock, add to cart, details.
 *
 * Rendered by the plugin REST route. Global $product is set by the caller.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product instanceof WC_Product ) {
	return;
}

$bashaer_image_ids = array_values(
	array_filter(
		array_map( 'absint', array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) )
	)
);
$bashaer_title_id = 'bsh-qv-title-' . $product->get_id();
?>
<div class="bsh-qv-content" data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>">
	<?php if ( ! empty( $bashaer_image_ids ) ) : ?>
		<div class="bsh-qv-gallery">
			<?php
			foreach ( $bashaer_image_ids as $bashaer_index => $bashaer_image_id ) {
				echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes attributes.
					$bashaer_image_id,
					BASHAER_SIZE_GALLERY,
					false,
					array(
						'class'    => 'bsh-qv-image',
						'loading'  => $bashaer_index > 0 ? 'lazy' : 'eager',
						'decoding' => 'async',
						'alt'      => 0 === $bashaer_index ? $product->get_name() : '',
					)
				);
			}
			?>
		</div>
	<?php endif; ?>

	<div class="bsh-qv-summary">
		<h2 id="<?php echo esc_attr( $bashaer_title_id ); ?>" class="bsh-qv-title" data-bsh-qv-title>
			<?php echo esc_html( $product->get_name() ); ?>
		</h2>

		<?php if ( $product->get_price_html() ) : ?>
			<p class="bsh-qv-price price"><?php echo wp_kses_post( $product->get_price_html() ); ?></p>
		<?php endif; ?>

		<?php
		$bashaer_excerpt = $product->get_short_description();

		if ( is_string( $bashaer_excerpt ) && '' !== trim( $bashaer_excerpt ) ) :
			?>
			<div class="bsh-qv-excerpt">
				<?php echo wp_kses_post( wc_format_content( $bashaer_excerpt ) ); ?>
			</div>
		<?php endif; ?>

		<div class="bsh-qv-stock">
			<?php echo wc_get_stock_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes. ?>
		</div>

		<div class="bsh-qv-cart">
			<?php if ( function_exists( 'bashaer_swing_product_is_customizable' ) && bashaer_swing_product_is_customizable( $product ) ) : ?>
				<a class="bsh-btn" href="<?php echo esc_url( $product->get_permalink() . '#bsh-swing' ); ?>">
					<?php esc_html_e( 'Customize', 'bashaer' ); ?>
				</a>
			<?php elseif ( function_exists( 'bashaer_sofa_is_product' ) && bashaer_sofa_is_product( $product ) ) : ?>
				<a class="bsh-btn" href="<?php echo esc_url( bashaer_sofa_product_color_url( $product ) ); ?>">
					<?php esc_html_e( 'Customize', 'bashaer' ); ?>
				</a>
			<?php else : ?>
				<?php woocommerce_template_single_add_to_cart(); ?>
			<?php endif; ?>
		</div>

		<a class="bsh-qv-details" href="<?php echo esc_url( $product->get_permalink() ); ?>">
			<?php esc_html_e( 'View full details', 'bashaer' ); ?>
		</a>
	</div>
</div>
