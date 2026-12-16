<?php
/**
 * Single Product Image
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/product-image.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.1.0
 */

use Automattic\WooCommerce\Enums\ProductType;
use Automattic\WooCommerce\Internal\ProductGallery\ProductMediaGallery;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_gallery_image_html' ) ) {
	return;
}

global $product;

$columns           = apply_filters( 'woocommerce_product_thumbnails_columns', 4 );
$post_thumbnail_id = $product->get_image_id();
$media_items       = ProductMediaGallery::get_product_media_gallery_items_for_display( $product );
$first_media_item  = $media_items[0] ?? array();
$first_media_id    = isset( $first_media_item['id'] ) ? absint( $first_media_item['id'] ) : $post_thumbnail_id;
$has_media         = ! empty( $first_media_item ) && 'placeholder' !== ( $first_media_item['source_type'] ?? '' );
$is_video          = $has_media && 'video' === ( $first_media_item['media_type'] ?? '' );
$slide_count       = max( 1, count( $media_items ) );
$wrapper_classes   = apply_filters(
	'woocommerce_single_product_image_gallery_classes',
	array(
		'woocommerce-product-gallery',
		'woocommerce-product-gallery--' . ( $has_media ? 'with-images' : 'without-images' ),
		'woocommerce-product-gallery--columns-' . absint( $columns ),
		'images',
		'bsh-gallery',
	)
);
?>
<div class="<?php echo esc_attr( implode( ' ', array_map( 'sanitize_html_class', $wrapper_classes ) ) ); ?>" data-columns="<?php echo esc_attr( $columns ); ?>" data-bsh-gallery>
	<div class="woocommerce-product-gallery__wrapper bsh-gallery-track" data-bsh-gallery-track>
		<?php
		if ( $is_video ) {
			$html = '<div class="woocommerce-product-gallery__image bsh-gallery-slide">' . ProductMediaGallery::get_gallery_video_html( $first_media_item, true ) . '</div>';
		} elseif ( $has_media && $first_media_id ) {
			$html = bashaer_gallery_slide_html( $first_media_id, true, 0 );
		} else {
			$wrapper_classname = $product->is_type( ProductType::VARIABLE ) && ! empty( $product->get_visible_children() ) && '' !== $product->get_price() ?
				'woocommerce-product-gallery__image woocommerce-product-gallery__image--placeholder bsh-gallery-slide' :
				'woocommerce-product-gallery__image--placeholder bsh-gallery-slide';
			$html              = sprintf( '<div class="%s">', esc_attr( $wrapper_classname ) );
			$html             .= sprintf( '<img src="%s" alt="%s" width="1200" height="1200" class="wp-post-image bsh-gallery-img" />', esc_url( wc_placeholder_img_src( BASHAER_SIZE_GALLERY ) ), esc_html__( 'Awaiting product image', 'woocommerce' ) );
			$html             .= '</div>';
		}

		if ( $is_video ) {
			/**
			 * Filter product video thumbnail HTML string.
			 *
			 * @since 11.0.0
			 * @internal For exclusive usage of WooCommerce core, backwards compatibility not guaranteed.
			 *
			 * @param string $html          Product video thumbnail HTML string.
			 * @param int    $attachment_id Video attachment ID.
			 * @param array  $media_item    Product media gallery item.
			 */
			echo apply_filters( 'woocommerce_single_product_video_thumbnail_html', $html, $first_media_id, $first_media_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			/**
			 * Filter product image thumbnail HTML string.
			 *
			 * @since 1.6.4
			 *
			 * @param string $html          Product image thumbnail HTML string.
			 * @param int    $attachment_id Attachment ID.
			 */
			echo apply_filters( 'woocommerce_single_product_image_thumbnail_html', $html, $first_media_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		do_action( 'woocommerce_product_thumbnails' );
		?>
	</div>
	<?php if ( $slide_count > 1 ) : ?>
		<div class="bsh-gallery-dots" data-bsh-gallery-dots role="tablist" aria-label="<?php esc_attr_e( 'Product images', 'bashaer' ); ?>">
			<?php
			for ( $bashaer_i = 0; $bashaer_i < $slide_count; $bashaer_i++ ) {
				printf(
					'<button type="button" class="bsh-gallery-dot%1$s" data-bsh-gallery-dot="%2$d" role="tab" aria-label="%3$s" aria-selected="%4$s"></button>',
					0 === $bashaer_i ? ' is-active' : '',
					$bashaer_i, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Integer.
					esc_attr(
						sprintf(
							/* translators: 1: slide number, 2: total slides. */
							__( 'Image %1$d of %2$d', 'bashaer' ),
							$bashaer_i + 1,
							$slide_count
						)
					),
					0 === $bashaer_i ? 'true' : 'false'
				);
			}
			?>
		</div>
	<?php endif; ?>
	<?php if ( $slide_count > 1 ) : ?>
		<div class="bsh-gallery-thumbs" data-bsh-gallery-thumbs>
			<?php
			foreach ( $media_items as $bashaer_i => $bashaer_item ) {
				$bashaer_thumb_id = isset( $bashaer_item['id'] ) ? absint( $bashaer_item['id'] ) : 0;

				if ( ! $bashaer_thumb_id || ( isset( $bashaer_item['media_type'] ) && 'video' === $bashaer_item['media_type'] ) ) {
					continue;
				}

				echo '<button type="button" class="bsh-gallery-thumb' . ( 0 === $bashaer_i ? ' is-active' : '' ) . '" data-bsh-gallery-dot="' . esc_attr( (string) $bashaer_i ) . '" aria-label="' . esc_attr(
					sprintf(
						/* translators: 1: slide number, 2: total slides. */
						__( 'Show image %1$d of %2$d', 'bashaer' ),
						(int) $bashaer_i + 1,
						$slide_count
					)
				) . '">';
				echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes attributes.
					$bashaer_thumb_id,
					'thumbnail',
					false,
					array(
						'alt'      => $product->get_name(),
						'loading'  => $bashaer_i > 3 ? 'lazy' : 'eager',
						'decoding' => 'async',
					)
				);
				echo '</button>';
			}
			?>
		</div>
	<?php endif; ?>
	<dialog class="bsh-lightbox" data-bsh-lightbox>
		<button type="button" class="bsh-lightbox-close" data-bsh-lightbox-close aria-label="<?php esc_attr_e( 'Close image', 'bashaer' ); ?>">&times;</button>
		<img alt="<?php echo esc_attr( $product->get_name() ); ?>" />
	</dialog>
</div>
