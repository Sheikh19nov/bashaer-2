<?php
/**
 * Single daily lot. Not a WooCommerce product.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bashaer_can_view = bashaer_can_view_wholesale();

while ( have_posts() ) :
	the_post();

	$bashaer_id     = get_the_ID();
	$bashaer_images = bashaer_lot_image_ids( $bashaer_id );
	$bashaer_image  = $bashaer_images[0] ?? 0;
	?>

<main id="primary" class="site-main">
	<article <?php post_class( 'bsh-container bsh-lot' ); ?>>
		<header class="bsh-lot-header">
			<h1 class="bsh-lot-title"><?php the_title(); ?></h1>
			<?php
			$bashaer_cats = get_the_term_list( $bashaer_id, \Bashaer\Modules\Cpt_Wholesale_Lot::TAX_CATEGORY, '', ', ' );
			if ( $bashaer_cats ) :
				?>
				<p class="bsh-lot-cats"><?php echo wp_kses_post( $bashaer_cats ); ?></p>
			<?php endif; ?>
		</header>

		<?php if ( $bashaer_image ) : ?>
			<figure class="bsh-lot-thumb">
				<?php
				echo wp_get_attachment_image(
					$bashaer_image,
					$bashaer_can_view ? BASHAER_SIZE_GALLERY : BASHAER_SIZE_CARD,
					false,
					array(
						'class'    => 'bsh-lot-thumb-img',
						'loading'  => 'eager',
						'decoding' => 'async',
						'alt'      => '',
					)
				);
				?>
			</figure>
		<?php endif; ?>

		<?php
		if ( ! $bashaer_can_view ) {
			bashaer_lot_template_part( 'lot-gate' );
		} else {
			$bashaer_status    = bashaer_lot_status( $bashaer_id );
			$bashaer_ref       = (string) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_REF, $bashaer_id );
			$bashaer_price     = bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_PRICE, $bashaer_id );
			$bashaer_unit      = bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_UNIT_PRICE, $bashaer_id );
			$bashaer_qty       = bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_QUANTITY, $bashaer_id );
			$bashaer_sizes     = (string) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_SIZES, $bashaer_id );
			$bashaer_condition = bashaer_lot_condition_label( $bashaer_id );
			$bashaer_notes     = (string) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_NOTES, $bashaer_id );
			$bashaer_video     = bashaer_lot_video_url( $bashaer_id );
			$bashaer_mime      = bashaer_lot_video_mime( $bashaer_id );
			$bashaer_poster    = bashaer_lot_poster_url( $bashaer_id );
			$bashaer_reserve   = bashaer_lot_reserve_url( $bashaer_id );
			$bashaer_archive   = get_post_type_archive_link( \Bashaer\Modules\Cpt_Wholesale_Lot::POST_TYPE );
			$bashaer_sold      = \Bashaer\Modules\Cpt_Wholesale_Lot::STATUS_SOLD_OUT === $bashaer_status;
			$bashaer_reserved  = \Bashaer\Modules\Cpt_Wholesale_Lot::STATUS_RESERVED === $bashaer_status;
			?>

		<p class="bsh-lot-kicker"><?php echo wp_kses_post( bashaer_lot_status_pill( $bashaer_status ) ); ?></p>
		<?php if ( $bashaer_ref ) : ?>
			<p class="bsh-lot-ref"><?php echo esc_html( $bashaer_ref ); ?></p>
		<?php endif; ?>

		<?php if ( $bashaer_video ) : ?>
			<div class="bsh-lot-video-wrap">
				<video
					class="bsh-lot-video"
					controls
					preload="metadata"
					muted
					playsinline
					<?php echo $bashaer_poster ? 'poster="' . esc_url( $bashaer_poster ) . '"' : ''; ?>
				>
					<source src="<?php echo esc_url( $bashaer_video ); ?>" <?php echo $bashaer_mime ? 'type="' . esc_attr( $bashaer_mime ) . '"' : ''; ?> />
				</video>
			</div>
		<?php endif; ?>

		<?php if ( $bashaer_images ) : ?>
			<div class="bsh-lot-strip" role="list">
				<?php foreach ( $bashaer_images as $bashaer_image_id ) : ?>
					<figure class="bsh-lot-strip-item" role="listitem">
						<?php
						echo wp_get_attachment_image(
							$bashaer_image_id,
							BASHAER_SIZE_GALLERY,
							false,
							array(
								'class'    => 'bsh-lot-strip-img',
								'loading'  => 'lazy',
								'decoding' => 'async',
								'alt'      => '',
							)
						);
						?>
					</figure>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<dl class="bsh-lot-facts">
			<?php if ( '' !== $bashaer_price && null !== $bashaer_price ) : ?>
				<div>
					<dt><?php esc_html_e( 'Price', 'bashaer' ); ?></dt>
					<dd><?php echo esc_html( bashaer_lot_format_price( $bashaer_price ) ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $bashaer_unit && null !== $bashaer_unit ) : ?>
				<div>
					<dt><?php esc_html_e( 'Price per pair', 'bashaer' ); ?></dt>
					<dd><?php echo esc_html( bashaer_lot_format_price( $bashaer_unit ) ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $bashaer_qty && null !== $bashaer_qty ) : ?>
				<div>
					<dt><?php esc_html_e( 'Quantity', 'bashaer' ); ?></dt>
					<dd><?php echo esc_html( (string) (int) $bashaer_qty ); ?> <?php esc_html_e( 'pcs', 'bashaer' ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( $bashaer_sizes ) : ?>
				<div>
					<dt><?php esc_html_e( 'Sizes', 'bashaer' ); ?></dt>
					<dd><?php echo esc_html( $bashaer_sizes ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( $bashaer_condition ) : ?>
				<div>
					<dt><?php esc_html_e( 'Condition', 'bashaer' ); ?></dt>
					<dd><?php echo esc_html( $bashaer_condition ); ?></dd>
				</div>
			<?php endif; ?>
		</dl>

		<?php if ( get_the_content() ) : ?>
			<div class="bsh-lot-body">
				<?php the_content(); ?>
			</div>
		<?php endif; ?>

		<?php if ( $bashaer_notes ) : ?>
			<div class="bsh-lot-notes">
				<h2 class="bsh-lot-notes-title"><?php esc_html_e( 'Buyer notes', 'bashaer' ); ?></h2>
				<?php echo wp_kses_post( wpautop( $bashaer_notes ) ); ?>
			</div>
		<?php endif; ?>

		<div class="bsh-lot-cta">
			<?php if ( $bashaer_sold ) : ?>
				<button class="bsh-btn bsh-lot-btn" type="button" disabled><?php esc_html_e( 'Sold out', 'bashaer' ); ?></button>
				<?php if ( $bashaer_archive ) : ?>
					<a class="bsh-lot-archive-link" href="<?php echo esc_url( $bashaer_archive ); ?>"><?php esc_html_e( 'See current lots', 'bashaer' ); ?></a>
				<?php endif; ?>
			<?php elseif ( $bashaer_reserve ) : ?>
				<a
					class="bsh-btn bsh-lot-btn"
					href="<?php echo esc_url( $bashaer_reserve ); ?>"
					rel="noopener"
					target="_blank"
				><?php echo $bashaer_reserved ? esc_html__( 'Reserved — ask about similar lots', 'bashaer' ) : esc_html__( 'Reserve on WhatsApp', 'bashaer' ); ?></a>
			<?php endif; ?>
		</div>
			<?php
		}
		?>
	</article>
</main>

	<?php
endwhile;

get_footer();
