<?php
/**
 * Homepage "For the home" band: furniture and household as three tiles.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_rooms = function_exists( 'bashaer_home_rooms' ) ? bashaer_home_rooms() : array();

if ( ! $bashaer_rooms ) {
	return;
}
?>
<section class="bsh-section bsh-rooms" data-bsh-reveal>
	<div class="bsh-container">
		<div class="bsh-section-head">
			<h2 class="bsh-section-title"><?php esc_html_e( 'For the home', 'bashaer' ); ?></h2>
		</div>

		<ul class="bsh-rooms-grid">
			<?php foreach ( $bashaer_rooms as $bashaer_room ) : ?>
				<li>
					<a class="bsh-tile" href="<?php echo esc_url( $bashaer_room['url'] ); ?>" data-bsh-tilt>
						<?php if ( '' !== $bashaer_room['cover'] ) : ?>
							<img
								class="bsh-tile-img"
								src="<?php echo esc_url( bashaer_static_uri( $bashaer_room['cover'] ) ); ?>"
								width="600"
								height="600"
								loading="lazy"
								decoding="async"
								alt="<?php echo esc_attr( $bashaer_room['name'] ); ?>"
							/>
						<?php elseif ( $bashaer_room['image_id'] > 0 ) : ?>
							<?php
							echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes attributes.
								$bashaer_room['image_id'],
								BASHAER_SIZE_CARD,
								false,
								array(
									'class'    => 'bsh-tile-img',
									'sizes'    => '(min-width: 768px) 33vw, 100vw',
									'loading'  => 'lazy',
									'decoding' => 'async',
									'alt'      => $bashaer_room['name'],
								)
							);
							?>
						<?php else : ?>
							<span class="flex h-full w-full items-center justify-center bg-wash" aria-hidden="true"></span>
						<?php endif; ?>

						<span class="bsh-tile-veil"></span>

						<span class="bsh-tile-body">
							<span class="bsh-tile-name"><?php echo esc_html( $bashaer_room['name'] ); ?></span>
							<span class="bsh-tile-count">
								<?php
								printf(
									/* translators: %s: number of products. */
									esc_html( _n( '%s item', '%s items', (int) $bashaer_room['count'], 'bashaer' ) ),
									esc_html( number_format_i18n( (int) $bashaer_room['count'] ) )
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
