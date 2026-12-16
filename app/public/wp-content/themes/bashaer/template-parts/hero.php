<?php
/**
 * Homepage hero.
 *
 * Footwear first. The opening still and clip are the shoes hero so the
 * landing view matches the inventory. Bags and furniture stay off this
 * carousel while shoes are the core offer.
 *
 * Headline and button still come from the Customizer under Homepage > Hero.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_hero_videos = array(
	array(
		'id'     => 'wrapper-shoes',
		'file'   => 'shoes-hero.mp4',
		'poster' => 'shoes-hero',
		'label'  => __( 'Shoes', 'bashaer' ),
		'ar'     => bashaer_ar( 'shoes' ),
		'active' => true,
	),
);

$bashaer_headline    = (string) bashaer_home_mod( 'bashaer_hero_headline' );
$bashaer_button_text = (string) bashaer_home_mod( 'bashaer_hero_button_label' );
$bashaer_button_url  = (string) bashaer_home_mod( 'bashaer_hero_button_url' );

if ( '' === $bashaer_button_url ) {
	$bashaer_button_url = function_exists( 'bashaer_product_cat_url' )
		? bashaer_product_cat_url( 'shoes' )
		: bashaer_shop_url();
}
?>
<section class="bsh-hero-wrap">
	<div class="bsh-hero" data-bsh-hero>
		<?php foreach ( $bashaer_hero_videos as $bashaer_video ) : ?>
			<?php
			$bashaer_poster_uri = function_exists( 'bashaer_poster_uri' ) ? bashaer_poster_uri( $bashaer_video['poster'] ) : '';
			$bashaer_video_rel  = 'assets/videos/' . $bashaer_video['file'];
			$bashaer_video_uri  = is_readable( get_theme_file_path( $bashaer_video_rel ) ) && function_exists( 'bashaer_static_uri' )
				? bashaer_static_uri( $bashaer_video_rel )
				: '';
			?>
			<div
				id="<?php echo esc_attr( $bashaer_video['id'] ); ?>"
				class="bsh-hero-layer<?php echo $bashaer_video['active'] ? ' is-active' : ''; ?>"
				aria-hidden="<?php echo $bashaer_video['active'] ? 'false' : 'true'; ?>"
			>
				<?php if ( '' !== $bashaer_poster_uri ) : ?>
					<img
						class="bsh-hero-poster"
						<?php if ( $bashaer_video['active'] ) : ?>
							src="<?php echo esc_url( $bashaer_poster_uri ); ?>"
							fetchpriority="high"
						<?php else : ?>
							data-src="<?php echo esc_url( $bashaer_poster_uri ); ?>"
							hidden
						<?php endif; ?>
						alt="<?php echo esc_attr( sprintf( /* translators: %s: department name, such as Shoes. */ __( '%s at Bashaer', 'bashaer' ), $bashaer_video['label'] ) ); ?>"
						width="1400"
						height="788"
						decoding="async"
					/>
				<?php endif; ?>
				<?php if ( '' !== $bashaer_video_uri ) : ?>
					<video
						class="bsh-hero-video"
						loop
						muted
						playsinline
						preload="none"
						data-src="<?php echo esc_url( $bashaer_video_uri ); ?>"
					></video>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<div class="bsh-hero-veil"></div>

		<div class="bsh-hero-content">
			<div class="bsh-container w-full">
				<?php if ( '' !== $bashaer_headline ) : ?>
					<h1 class="bsh-hero-headline animate-fade-up"><?php echo esc_html( $bashaer_headline ); ?></h1>
				<?php endif; ?>

				<p class="bsh-hero-subline animate-fade-up [animation-delay:80ms]"><?php esc_html_e( 'Original brands, with cash on delivery across Pakistan.', 'bashaer' ); ?></p>

				<?php if ( '' !== bashaer_ar( 'hero_sub' ) ) : ?>
					<p class="bsh-hero-subline bsh-hero-subline--ar animate-fade-up [animation-delay:120ms]" lang="ar" dir="rtl"><?php echo esc_html( bashaer_ar( 'hero_sub' ) ); ?></p>
				<?php endif; ?>

				<div class="bsh-hero-actions animate-fade-up [animation-delay:160ms]">
					<?php if ( '' !== $bashaer_button_text ) : ?>
						<a class="bsh-btn" href="<?php echo esc_url( $bashaer_button_url ); ?>">
							<?php echo esc_html( $bashaer_button_text ); ?>
							<?php bashaer_icon( 'arrow', 'h-4 w-4' ); ?>
						</a>
					<?php endif; ?>
				</div>

				<?php if ( count( $bashaer_hero_videos ) > 1 ) : ?>
					<div class="bsh-hero-controls">
						<div class="bsh-hero-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Shop by category', 'bashaer' ); ?>">
							<?php foreach ( $bashaer_hero_videos as $bashaer_video ) : ?>
								<button
									type="button"
									class="bsh-hero-tab<?php echo $bashaer_video['active'] ? ' is-active' : ''; ?>"
									role="tab"
									data-hero-target="<?php echo esc_attr( $bashaer_video['id'] ); ?>"
									aria-controls="<?php echo esc_attr( $bashaer_video['id'] ); ?>"
									aria-selected="<?php echo $bashaer_video['active'] ? 'true' : 'false'; ?>"
								>
									<span class="bsh-hero-tab-label"><?php echo esc_html( $bashaer_video['label'] ); ?></span>
									<?php if ( ! empty( $bashaer_video['ar'] ) ) : ?>
										<span class="bsh-hero-tab-ar" lang="ar" dir="rtl"><?php echo esc_html( $bashaer_video['ar'] ); ?></span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
