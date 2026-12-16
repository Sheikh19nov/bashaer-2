<?php
/**
 * Product category grid.
 *
 * Markup only. Tiles are supplied by the functionality plugin, either through
 * the [bashaer_categories] shortcode or fetched here when the part is included
 * directly. Nothing about any individual category is hardcoded.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_args = wp_parse_args(
	isset( $args ) && is_array( $args ) ? $args : array(),
	array(
		'parent'  => 0,
		'limit'   => 16,
		'columns' => 2,
		'tiles'   => null,
		'title'   => __( 'Shop by category', 'bashaer' ),
	)
);

if ( null === $bashaer_args['tiles'] ) {
	$bashaer_args['tiles'] = function_exists( 'bashaer_get_product_category_tiles' )
		? bashaer_get_product_category_tiles( $bashaer_args )
		: array();
}

if ( empty( $bashaer_args['tiles'] ) ) {
	return;
}

/*
 * Column classes are spelled out so Tailwind can find them in this file. The
 * columns attribute sets the count at 360px and md/lg step up from there.
 */
$bashaer_column_classes = array(
	1 => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
	2 => 'grid-cols-2 md:grid-cols-3 lg:grid-cols-4',
	3 => 'grid-cols-3 md:grid-cols-4 lg:grid-cols-6',
	4 => 'grid-cols-4 md:grid-cols-5 lg:grid-cols-8',
);

$bashaer_columns = (int) $bashaer_args['columns'];
$bashaer_grid    = $bashaer_column_classes[ $bashaer_columns ] ?? $bashaer_column_classes[2];

// Three across leaves an orphan row when there are four or eight tiles.
if ( 2 === $bashaer_columns && 0 === count( $bashaer_args['tiles'] ) % 4 ) {
	$bashaer_grid = 'grid-cols-2 md:grid-cols-4';
}
?>
<section class="bsh-section" data-bsh-reveal>
	<div class="bsh-container">
		<?php if ( '' !== $bashaer_args['title'] ) : ?>
			<div class="bsh-section-head">
				<h2 class="bsh-section-title">
					<?php echo esc_html( $bashaer_args['title'] ); ?>
					<?php
					if ( __( 'Shop by category', 'bashaer' ) === $bashaer_args['title'] ) {
						bashaer_micro_ar( 'shop_by_category' );
					}
					?>
				</h2>
			</div>
		<?php endif; ?>

		<ul class="grid gap-3 md:gap-5 <?php echo esc_attr( $bashaer_grid ); ?>">
			<?php foreach ( $bashaer_args['tiles'] as $bashaer_index => $bashaer_tile ) : ?>
				<?php
				$bashaer_cover_slug = ! empty( $bashaer_tile['slug'] ) ? (string) $bashaer_tile['slug'] : '';

				if ( '' === $bashaer_cover_slug ) {
					$bashaer_cover_path = wp_parse_url( (string) $bashaer_tile['url'], PHP_URL_PATH );

					if ( is_string( $bashaer_cover_path ) && preg_match( '/([a-z0-9-]+)\/?$/', $bashaer_cover_path, $bashaer_cover_match ) ) {
						$bashaer_cover_slug = $bashaer_cover_match[1];
					}
				}

				$bashaer_cover_600  = '' !== $bashaer_cover_slug ? get_theme_file_path( 'assets/images/categories/' . $bashaer_cover_slug . '-600.jpg' ) : '';
				$bashaer_cover_1200 = '' !== $bashaer_cover_slug ? get_theme_file_path( 'assets/images/categories/' . $bashaer_cover_slug . '-1200.jpg' ) : '';
				$bashaer_has_cover  = is_string( $bashaer_cover_600 ) && is_readable( $bashaer_cover_600 );
				$bashaer_tile_eager = ! is_front_page() && 0 === (int) $bashaer_index;
				?>
				<li>
					<a class="bsh-tile" href="<?php echo esc_url( $bashaer_tile['url'] ); ?>">
						<?php
						if ( $bashaer_has_cover ) {
							$bashaer_jpg_src    = function_exists( 'bashaer_static_uri' )
								? bashaer_static_uri( 'assets/images/categories/' . $bashaer_cover_slug . '-600.jpg' )
								: get_theme_file_uri( 'assets/images/categories/' . $bashaer_cover_slug . '-600.jpg' );
							$bashaer_jpg_srcset = $bashaer_jpg_src . ' 600w';

							if ( is_readable( $bashaer_cover_1200 ) ) {
								$bashaer_jpg_1200    = function_exists( 'bashaer_static_uri' )
									? bashaer_static_uri( 'assets/images/categories/' . $bashaer_cover_slug . '-1200.jpg' )
									: get_theme_file_uri( 'assets/images/categories/' . $bashaer_cover_slug . '-1200.jpg' );
								$bashaer_jpg_srcset .= ', ' . $bashaer_jpg_1200 . ' 1200w';
							}

							$bashaer_webp_600 = get_theme_file_path( 'assets/images/categories/' . $bashaer_cover_slug . '-600.webp' );
							$bashaer_webp_set = '';

							if ( is_readable( $bashaer_webp_600 ) && function_exists( 'bashaer_static_uri' ) ) {
								$bashaer_webp_set = bashaer_static_uri( 'assets/images/categories/' . $bashaer_cover_slug . '-600.webp' ) . ' 600w';
								$bashaer_webp_1200 = get_theme_file_path( 'assets/images/categories/' . $bashaer_cover_slug . '-1200.webp' );

								if ( is_readable( $bashaer_webp_1200 ) ) {
									$bashaer_webp_set .= ', ' . bashaer_static_uri( 'assets/images/categories/' . $bashaer_cover_slug . '-1200.webp' ) . ' 1200w';
								}
							}
							?>
							<picture>
								<?php if ( '' !== $bashaer_webp_set ) : ?>
									<source
										type="image/webp"
										srcset="<?php echo esc_attr( $bashaer_webp_set ); ?>"
										sizes="(min-width: 1024px) 300px, 50vw"
									/>
								<?php endif; ?>
								<img
									src="<?php echo esc_url( $bashaer_jpg_src ); ?>"
									srcset="<?php echo esc_attr( $bashaer_jpg_srcset ); ?>"
									sizes="(min-width: 1024px) 300px, 50vw"
									class="bsh-tile-img"
									width="600"
									height="600"
									loading="<?php echo esc_attr( $bashaer_tile_eager ? 'eager' : 'lazy' ); ?>"
									decoding="async"
									<?php echo $bashaer_tile_eager ? 'fetchpriority="high"' : ''; ?>
									alt="<?php echo esc_attr( $bashaer_tile['name'] ); ?>"
								/>
							</picture>
							<?php
						} elseif ( $bashaer_tile['image_id'] > 0 ) {
							$bashaer_tile_attr = array(
								'class'    => 'bsh-tile-img',
								'sizes'    => '(min-width: 1024px) 300px, 50vw',
								'loading'  => $bashaer_tile_eager ? 'eager' : 'lazy',
								'decoding' => 'async',
								'alt'      => $bashaer_tile['name'],
							);

							if ( $bashaer_tile_eager ) {
								$bashaer_tile_attr['fetchpriority'] = 'high';
							}

							echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes attributes.
								$bashaer_tile['image_id'],
								BASHAER_SIZE_CARD,
								false,
								$bashaer_tile_attr
							);
						} else {
							?>
							<span class="flex h-full w-full items-center justify-center bg-wash" aria-hidden="true"></span>
							<?php
						}
						?>

						<span class="bsh-tile-veil"></span>

						<span class="bsh-tile-body">
							<span class="bsh-tile-name"><?php echo esc_html( $bashaer_tile['name'] ); ?></span>
							<span class="bsh-tile-count">
								<?php
								printf(
									/* translators: %s: number of products in the category. */
									esc_html( _n( '%s item', '%s items', $bashaer_tile['count'], 'bashaer' ) ),
									esc_html( number_format_i18n( $bashaer_tile['count'] ) )
								);
								?>
							</span>
						</span>

						<span class="bsh-tile-arrow" aria-hidden="true"><?php bashaer_icon( 'arrow', 'h-4 w-4' ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
