<?php
/**
 * Category hero.
 *
 * One muted clip, looping, on every mapped product category. A poster paints
 * immediately; the file itself is a short clip with no audio.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_file = bashaer_category_hero_file( get_queried_object() );

if ( '' === $bashaer_file ) {
	return;
}

$bashaer_stem       = (string) preg_replace( '/\.mp4$/', '', $bashaer_file );
$bashaer_poster_uri = function_exists( 'bashaer_poster_uri' ) ? bashaer_poster_uri( $bashaer_stem ) : '';
$bashaer_video_rel  = 'assets/videos/' . $bashaer_file;
$bashaer_video_uri  = is_readable( get_theme_file_path( $bashaer_video_rel ) ) && function_exists( 'bashaer_static_uri' )
	? bashaer_static_uri( $bashaer_video_rel )
	: get_theme_file_uri( $bashaer_video_rel );
?>
<section class="bsh-cat-hero">
	<?php if ( '' !== $bashaer_poster_uri ) : ?>
		<img
			class="bsh-cat-hero-video"
			src="<?php echo esc_url( $bashaer_poster_uri ); ?>"
			alt="<?php echo esc_attr( wp_strip_all_tags( get_the_archive_title() ) ); ?>"
			width="1400"
			height="533"
			decoding="async"
			fetchpriority="high"
		/>
	<?php endif; ?>
	<video
		class="bsh-cat-hero-video"
		loop
		muted
		playsinline
		preload="none"
		data-bsh-defer
		data-src="<?php echo esc_url( $bashaer_video_uri ); ?>"
		aria-hidden="true"
	></video>

	<div class="bsh-cat-hero-veil" aria-hidden="true"></div>

	<div class="pointer-events-none absolute inset-0 z-10 flex items-end">
		<div class="bsh-container w-full pb-8">
		<?php if ( apply_filters( 'woocommerce_show_page_title', true ) ) : ?>
			<h1 class="bsh-cat-hero-title woocommerce-products-header__title page-title"><?php woocommerce_page_title(); ?></h1>
		<?php endif; ?>
		</div>
	</div>
</section>
