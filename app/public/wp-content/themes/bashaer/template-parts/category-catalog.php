<?php
/**
 * Every product category, with every product in that category.
 *
 * Used on the homepage and on the unfiltered shop page. The homepage passes
 * carousel so each category is its own horizontal row. Category archives keep
 * the normal loop so filters and sorting still apply there.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_groups = function_exists( 'bashaer_get_category_catalog' ) ? bashaer_get_category_catalog() : array();

if ( ! $bashaer_groups ) {
	return;
}

$bashaer_contained = ! isset( $args['contained'] ) || ! empty( $args['contained'] );
$bashaer_title     = ! isset( $args['show_title'] ) || ! empty( $args['show_title'] );
$bashaer_loop      = ! empty( $args['loop_cards'] );
$bashaer_carousel  = ! empty( $args['carousel'] ) && ! $bashaer_loop;
$bashaer_index     = 0;

if ( $bashaer_loop && $bashaer_groups ) {
	$bashaer_furniture = array();
	$bashaer_other     = array();

	foreach ( $bashaer_groups as $bashaer_group ) {
		if ( 'furniture' === ( $bashaer_group['slug'] ?? '' ) ) {
			$bashaer_furniture[] = $bashaer_group;
		} else {
			$bashaer_other[] = $bashaer_group;
		}
	}

	// Priced shoes and the other departments stay ahead of furniture.
	$bashaer_groups = array_merge( $bashaer_other, $bashaer_furniture );
}

/**
 * Print one category's products.
 *
 * @param WC_Product[] $bashaer_products Products in this category.
 * @param bool         $bashaer_loop     Shop loop cards when true, homepage cards otherwise.
 * @param int          $bashaer_index    Running index, so only the first image is eager.
 * @param bool         $bashaer_carousel Horizontal row when true.
 */
$bashaer_render_products = static function ( $bashaer_products, $bashaer_loop, &$bashaer_index, $bashaer_carousel ) {
	if ( ! $bashaer_products ) {
		echo '<p class="bsh-catalog-empty">' . esc_html__( 'Nothing in this category yet.', 'bashaer' ) . '</p>';
		return;
	}

	if ( $bashaer_carousel ) {
		echo '<ul class="bsh-scroller bsh-scroller--in" data-bsh-scroller-track>';

		foreach ( $bashaer_products as $bashaer_product ) {
			if ( ! $bashaer_product instanceof WC_Product ) {
				continue;
			}

			++$bashaer_index;

			echo '<li class="bsh-scroller-item">';
			get_template_part(
				'template-parts/product-card',
				null,
				array(
					'product' => $bashaer_product,
					'eager'   => 1 === $bashaer_index,
				)
			);
			echo '</li>';
		}

		echo '</ul>';
		return;
	}

	if ( $bashaer_loop ) {
		echo '<ul class="products bsh-products bsh-catalog-grid">';

		global $post, $product;

		$bashaer_post_backup    = $post ?? null;
		$bashaer_product_backup = $product ?? null;

		foreach ( $bashaer_products as $bashaer_product ) {
			if ( ! $bashaer_product instanceof WC_Product ) {
				continue;
			}

			++$bashaer_index;
			wc_set_loop_prop( 'loop', $bashaer_index );

			$post    = get_post( $bashaer_product->get_id() );
			$product = $bashaer_product;

			if ( $post instanceof WP_Post ) {
				setup_postdata( $post );
			}

			wc_get_template_part( 'content', 'product' );
		}

		wp_reset_postdata();

		$post    = $bashaer_post_backup;
		$product = $bashaer_product_backup;

		echo '</ul>';
		return;
	}

	echo '<ul class="bsh-catalog-grid">';

	foreach ( $bashaer_products as $bashaer_product ) {
		if ( ! $bashaer_product instanceof WC_Product ) {
			continue;
		}

		++$bashaer_index;

		echo '<li>';
		get_template_part(
			'template-parts/product-card',
			null,
			array(
				'product' => $bashaer_product,
				'eager'   => 1 === $bashaer_index,
			)
		);
		echo '</li>';
	}

	echo '</ul>';
};

/**
 * Previous and next controls for one category row.
 */
$bashaer_scroller_nav = static function () {
	?>
	<div class="bsh-scroller-nav">
		<button type="button" class="bsh-scroller-btn" data-bsh-scroller-prev aria-label="<?php esc_attr_e( 'Previous products', 'bashaer' ); ?>">
			<?php bashaer_icon( 'chevron-left', 'h-5 w-5' ); ?>
		</button>
		<button type="button" class="bsh-scroller-btn" data-bsh-scroller-next aria-label="<?php esc_attr_e( 'Next products', 'bashaer' ); ?>">
			<?php bashaer_icon( 'chevron-right', 'h-5 w-5' ); ?>
		</button>
	</div>
	<?php
};
?>
<section class="bsh-catalog<?php echo $bashaer_contained ? ' bsh-section' : ' bsh-catalog--shop'; ?>">
	<?php if ( $bashaer_contained ) : ?>
		<div class="bsh-container">
	<?php endif; ?>

	<?php if ( $bashaer_title ) : ?>
		<div class="bsh-section-head">
			<h2 class="bsh-section-title">
				<?php esc_html_e( 'Shop by category', 'bashaer' ); ?>
				<?php bashaer_micro_ar( 'shop_by_category' ); ?>
			</h2>
		</div>
	<?php endif; ?>

	<nav class="bsh-cat-nav" aria-label="<?php esc_attr_e( 'Categories', 'bashaer' ); ?>">
		<ul>
			<?php foreach ( $bashaer_groups as $bashaer_group ) : ?>
				<?php if ( (int) $bashaer_group['count'] < 1 ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<li>
					<a href="#bsh-cat-<?php echo esc_attr( $bashaer_group['slug'] ); ?>">
						<?php echo esc_html( $bashaer_group['name'] ); ?>
						<span class="bsh-cat-nav-count"><?php echo esc_html( number_format_i18n( (int) $bashaer_group['count'] ) ); ?></span>
					</a>
				</li>
				<?php foreach ( $bashaer_group['sections'] as $bashaer_section ) : ?>
					<?php if ( empty( $bashaer_section['nested'] ) || empty( $bashaer_section['products'] ) ) : ?>
						<?php continue; ?>
					<?php endif; ?>
					<li>
						<a href="#bsh-cat-<?php echo esc_attr( $bashaer_section['slug'] ); ?>">
							<?php echo esc_html( $bashaer_section['name'] ); ?>
							<span class="bsh-cat-nav-count"><?php echo esc_html( number_format_i18n( count( $bashaer_section['products'] ) ) ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</ul>
	</nav>

	<?php foreach ( $bashaer_groups as $bashaer_group ) : ?>
		<?php
		if ( (int) $bashaer_group['count'] < 1 ) {
			continue;
		}

		$bashaer_has_nested = false;

		foreach ( $bashaer_group['sections'] as $bashaer_section ) {
			if ( ! empty( $bashaer_section['nested'] ) && ! empty( $bashaer_section['products'] ) ) {
				$bashaer_has_nested = true;
				break;
			}
		}
		?>
		<section class="bsh-catalog-group" id="bsh-cat-<?php echo esc_attr( $bashaer_group['slug'] ); ?>">
			<?php if ( ! $bashaer_carousel || $bashaer_has_nested ) : ?>
				<header class="bsh-catalog-head">
					<h3 class="bsh-catalog-title">
						<?php if ( '' !== $bashaer_group['url'] ) : ?>
							<a href="<?php echo esc_url( $bashaer_group['url'] ); ?>"><?php echo esc_html( $bashaer_group['name'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $bashaer_group['name'] ); ?>
						<?php endif; ?>
						<?php
						$bashaer_group_ar = bashaer_category_ar_name( (string) $bashaer_group['slug'] );
						if ( '' !== $bashaer_group_ar ) {
							printf(
								'<span class="bsh-micro-ar" lang="ar" dir="rtl">%s</span>',
								esc_html( $bashaer_group_ar )
							);
						}
						?>
					</h3>
					<p class="bsh-catalog-count">
						<?php
						printf(
							/* translators: %s: number of products in the category. */
							esc_html( _n( '%s product', '%s products', (int) $bashaer_group['count'], 'bashaer' ) ),
							esc_html( number_format_i18n( (int) $bashaer_group['count'] ) )
						);
						?>
					</p>
				</header>
			<?php endif; ?>

			<?php if ( ! $bashaer_group['sections'] ) : ?>
				<p class="bsh-catalog-empty"><?php esc_html_e( 'Nothing in this category yet.', 'bashaer' ); ?></p>
			<?php endif; ?>

			<?php foreach ( $bashaer_group['sections'] as $bashaer_section ) : ?>
				<?php
				if ( ! empty( $bashaer_section['nested'] ) && empty( $bashaer_section['products'] ) ) {
					continue;
				}

				$bashaer_same_as_parent = (int) $bashaer_section['id'] === (int) $bashaer_group['id'];
				$bashaer_row            = $bashaer_carousel && ! empty( $bashaer_section['products'] );
				$bashaer_section_count  = count( $bashaer_section['products'] );
				?>
				<?php if ( $bashaer_row ) : ?>
					<div class="bsh-catalog-row" data-bsh-scroller>
				<?php endif; ?>

				<?php if ( $bashaer_row && $bashaer_same_as_parent && ! $bashaer_has_nested ) : ?>
					<header class="bsh-catalog-head">
						<h3 class="bsh-catalog-title">
							<?php if ( '' !== $bashaer_group['url'] ) : ?>
								<a href="<?php echo esc_url( $bashaer_group['url'] ); ?>"><?php echo esc_html( $bashaer_group['name'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $bashaer_group['name'] ); ?>
							<?php endif; ?>
							<?php
							$bashaer_group_ar = bashaer_category_ar_name( (string) $bashaer_group['slug'] );
							if ( '' !== $bashaer_group_ar ) {
								printf(
									'<span class="bsh-micro-ar" lang="ar" dir="rtl">%s</span>',
									esc_html( $bashaer_group_ar )
								);
							}
							?>
						</h3>
						<div class="bsh-catalog-tools">
							<p class="bsh-catalog-count">
								<?php
								printf(
									/* translators: %s: number of products in the category. */
									esc_html( _n( '%s product', '%s products', $bashaer_section_count, 'bashaer' ) ),
									esc_html( number_format_i18n( $bashaer_section_count ) )
								);
								?>
							</p>
							<?php $bashaer_scroller_nav(); ?>
						</div>
					</header>
				<?php elseif ( $bashaer_row && $bashaer_same_as_parent ) : ?>
					<div class="bsh-catalog-tools bsh-catalog-tools--end">
						<?php $bashaer_scroller_nav(); ?>
					</div>
				<?php elseif ( ! $bashaer_same_as_parent ) : ?>
					<header class="bsh-catalog-sub" id="bsh-cat-<?php echo esc_attr( $bashaer_section['slug'] ); ?>">
						<h4 class="bsh-catalog-sub-title">
							<?php if ( '' !== $bashaer_section['url'] ) : ?>
								<a href="<?php echo esc_url( $bashaer_section['url'] ); ?>"><?php echo esc_html( $bashaer_section['name'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $bashaer_section['name'] ); ?>
							<?php endif; ?>
						</h4>
						<div class="bsh-catalog-tools">
							<p class="bsh-catalog-count">
								<?php
								printf(
									/* translators: %s: number of products in the category. */
									esc_html( _n( '%s product', '%s products', $bashaer_section_count, 'bashaer' ) ),
									esc_html( number_format_i18n( $bashaer_section_count ) )
								);
								?>
							</p>
							<?php
							if ( $bashaer_row ) {
								$bashaer_scroller_nav();
							}
							?>
						</div>
					</header>
				<?php endif; ?>

				<?php $bashaer_render_products( $bashaer_section['products'], $bashaer_loop, $bashaer_index, $bashaer_carousel ); ?>

				<?php if ( $bashaer_row ) : ?>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
		</section>
	<?php endforeach; ?>

	<?php if ( $bashaer_contained ) : ?>
		</div>
	<?php endif; ?>
</section>
