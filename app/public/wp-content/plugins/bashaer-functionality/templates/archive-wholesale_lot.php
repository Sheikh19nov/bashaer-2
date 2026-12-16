<?php
/**
 * Daily lots archive. Not a WooCommerce product archive.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bashaer_can_view = bashaer_can_view_wholesale();
$bashaer_archive  = get_post_type_archive_link( \Bashaer\Modules\Cpt_Wholesale_Lot::POST_TYPE );
$bashaer_terms    = bashaer_lot_categories();
$bashaer_current  = is_tax( \Bashaer\Modules\Cpt_Wholesale_Lot::TAX_CATEGORY ) ? (int) get_queried_object_id() : 0;
?>

<main id="primary" class="site-main">
	<div class="bsh-container bsh-lots">
		<header class="bsh-lots-header">
			<h1 class="bsh-lots-title">
				<?php
				if ( is_tax() ) {
					single_term_title();
				} else {
					esc_html_e( 'Daily Lots', 'bashaer' );
				}
				?>
			</h1>

			<?php if ( $bashaer_terms ) : ?>
				<nav class="bsh-lot-chips" aria-label="<?php esc_attr_e( 'Lot categories', 'bashaer' ); ?>">
					<a class="bsh-lot-chip<?php echo 0 === $bashaer_current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $bashaer_archive ); ?>">
						<?php esc_html_e( 'All', 'bashaer' ); ?>
					</a>
					<?php foreach ( $bashaer_terms as $bashaer_term ) : ?>
						<a
							class="bsh-lot-chip<?php echo (int) $bashaer_term->term_id === $bashaer_current ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( get_term_link( $bashaer_term ) ); ?>"
						><?php echo esc_html( $bashaer_term->name ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</header>

		<?php
		if ( ! $bashaer_can_view ) {
			bashaer_lot_template_part( 'lot-gate' );
		}
		?>

		<?php if ( have_posts() ) : ?>
			<div class="bsh-lots-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					bashaer_lot_template_part( 'lot-card' );
				endwhile;
				?>
			</div>

			<nav class="bsh-lots-pagination" aria-label="<?php esc_attr_e( 'Lots pagination', 'bashaer' ); ?>">
				<?php
				the_posts_pagination(
					array(
						'mid_size'  => 1,
						'prev_text' => __( 'Previous', 'bashaer' ),
						'next_text' => __( 'Next', 'bashaer' ),
					)
				);
				?>
			</nav>
		<?php else : ?>
			<p class="bsh-lots-empty"><?php esc_html_e( 'No lots are listed right now. Check back later today.', 'bashaer' ); ?></p>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();
