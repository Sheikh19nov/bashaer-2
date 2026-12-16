<?php
/**
 * Editorial band: image left, copy right.
 *
 * Content comes from the Customizer under Homepage > Editorial band.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_image_id  = (int) bashaer_home_mod( 'bashaer_editorial_image' );
$bashaer_heading   = (string) bashaer_home_mod( 'bashaer_editorial_heading' );
$bashaer_copy      = (string) bashaer_home_mod( 'bashaer_editorial_copy' );
$bashaer_link_text = (string) bashaer_home_mod( 'bashaer_editorial_link_label' );
$bashaer_link_url  = (string) bashaer_home_mod( 'bashaer_editorial_link_url' );

if ( '' === $bashaer_link_url ) {
	$bashaer_link_url = home_url( '/about/' );
}

// The saved attachment can be deleted from the library; treat that as no image.
$bashaer_image = $bashaer_image_id > 0 ? wp_get_attachment_image(
	$bashaer_image_id,
	BASHAER_SIZE_GALLERY,
	false,
	array(
		'class'    => 'h-full w-full object-cover',
		'sizes'    => '(min-width: 768px) 50vw, 100vw',
		'loading'  => 'lazy',
		'decoding' => 'async',
		'alt'      => '',
	)
) : '';

if ( '' === $bashaer_image && '' === $bashaer_heading && '' === $bashaer_copy ) {
	return;
}
?>
<section class="bsh-section" data-bsh-reveal>
	<div class="bsh-container bsh-editorial<?php echo '' === $bashaer_image ? ' is-text-only' : ''; ?>">
		<?php if ( '' !== $bashaer_image ) : ?>
			<div class="bsh-editorial-media">
				<?php echo $bashaer_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes attributes. ?>
			</div>
		<?php endif; ?>

		<div class="bsh-editorial-body">
			<?php if ( '' !== $bashaer_heading ) : ?>
				<h2 class="bsh-editorial-title"><?php echo esc_html( $bashaer_heading ); ?></h2>
			<?php endif; ?>

			<?php if ( '' !== $bashaer_copy ) : ?>
				<p class="bsh-editorial-copy">
					<?php echo esc_html( $bashaer_copy ); ?>
				</p>
			<?php endif; ?>

			<?php if ( '' !== $bashaer_link_text && '' !== $bashaer_link_url ) : ?>
				<a class="bsh-btn-ghost mt-6" href="<?php echo esc_url( $bashaer_link_url ); ?>">
					<?php echo esc_html( $bashaer_link_text ); ?>
					<?php bashaer_icon( 'arrow', 'h-4 w-4' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</section>
