<?php
/**
 * 404 page: product search and the main shoe categories.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bashaer_categories = array();

if ( taxonomy_exists( 'product_cat' ) ) {
		$bashaer_terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => 0,
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

	if ( is_array( $bashaer_terms ) ) {
		$bashaer_categories = $bashaer_terms;
	}
}
?>

<main id="primary" class="site-main">
	<section class="bsh-404">
		<div class="bsh-container">
			<p class="bsh-404-kicker"><?php esc_html_e( '404', 'bashaer' ); ?></p>
			<h1 class="bsh-404-title"><?php esc_html_e( 'That page is not in the shop.', 'bashaer' ); ?></h1>
			<p class="bsh-404-text"><?php esc_html_e( 'Search for a pair, or start from a category.', 'bashaer' ); ?></p>

			<div class="bsh-404-search">
				<?php get_template_part( 'template-parts/search-form-product' ); ?>
			</div>

			<?php if ( $bashaer_categories ) : ?>
				<h2 class="bsh-404-heading"><?php esc_html_e( 'Shop by category', 'bashaer' ); ?></h2>
				<ul class="bsh-404-cats">
					<?php foreach ( $bashaer_categories as $bashaer_category ) : ?>
						<?php
						if ( ! $bashaer_category instanceof WP_Term || bashaer_is_empty_storefront_category( $bashaer_category ) ) {
							continue;
						}

						$bashaer_link = get_term_link( $bashaer_category );

						if ( is_wp_error( $bashaer_link ) ) {
							continue;
						}
						?>
						<li>
							<a href="<?php echo esc_url( $bashaer_link ); ?>">
								<?php echo esc_html( $bashaer_category->name ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<p class="bsh-404-shop">
				<a class="bsh-btn" href="<?php echo esc_url( bashaer_shop_url() ); ?>">
					<?php esc_html_e( 'Browse the store', 'bashaer' ); ?>
				</a>
			</p>
		</div>
	</section>
</main>

<?php
get_footer();
