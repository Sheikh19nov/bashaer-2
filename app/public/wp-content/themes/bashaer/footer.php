<?php
/**
 * The template for displaying the footer.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_socials = bashaer_social_links();
$bashaer_tagline = (string) get_bloginfo( 'description' );
$bashaer_is_checkout = function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' );
?>

<footer id="colophon" class="bsh-footer">
	<div class="bsh-container">
		<div class="bsh-footer-band">
			<div>
				<p class="bsh-footer-band-title"><?php esc_html_e( 'First to know about new stock', 'bashaer' ); ?></p>
				<p class="bsh-footer-band-text"><?php esc_html_e( 'Fresh pairs land every week and the best sizes go fast. Join the list or follow us on WhatsApp.', 'bashaer' ); ?></p>
			</div>
			<div class="bsh-footer-band-actions">
				<a class="bsh-btn bsh-btn-light" href="<?php echo esc_url( home_url( '/newsletter/' ) ); ?>">
					<?php bashaer_icon( 'mail', 'h-4 w-4' ); ?>
					<?php esc_html_e( 'Join the newsletter', 'bashaer' ); ?>
				</a>
				<a class="bsh-btn bsh-btn-outline-light" href="<?php echo esc_url( bashaer_whatsapp_url() ); ?>" target="_blank" rel="noopener noreferrer">
					<?php bashaer_icon( 'whatsapp', 'h-4 w-4' ); ?>
					<?php esc_html_e( 'WhatsApp', 'bashaer' ); ?>
				</a>
			</div>
		</div>

		<div class="bsh-footer-grid">
			<div class="bsh-footer-brand">
				<a class="bsh-footer-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span>BASHAER</span>
				</a>
				<p class="bsh-footer-tagline">
					<?php
					if ( '' !== $bashaer_tagline ) {
						echo esc_html( $bashaer_tagline );
					} else {
						esc_html_e( 'Original export-surplus shoes and furniture, delivered across Pakistan with cash on delivery.', 'bashaer' );
					}
					?>
					<?php bashaer_micro_ar( 'footer_tagline', 'bsh-micro-ar bsh-micro-ar--on-dark' ); ?>
				</p>

				<ul class="bsh-footer-socials">
					<?php foreach ( $bashaer_socials as $bashaer_key => $bashaer_social ) : ?>
						<li>
							<a
								class="bsh-footer-social"
								href="<?php echo esc_url( $bashaer_social['url'] ); ?>"
								rel="noopener"
								aria-label="<?php echo esc_attr( $bashaer_social['label'] ); ?>"
							>
								<?php bashaer_icon( $bashaer_key, 'h-5 w-5' ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<div>
				<h2 id="bsh-footer-shop-heading" class="bsh-footer-heading">
					<?php esc_html_e( 'Shop', 'bashaer' ); ?>
				</h2>
				<nav aria-labelledby="bsh-footer-shop-heading">
					<?php bashaer_footer_shop_menu(); ?>
				</nav>
			</div>

			<div class="bsh-footer-help">
				<h2 id="bsh-footer-help-heading" class="bsh-footer-heading">
					<?php esc_html_e( 'Help', 'bashaer' ); ?>
				</h2>
				<nav aria-labelledby="bsh-footer-help-heading">
					<?php
					if ( has_nav_menu( 'footer-help' ) ) {
						wp_nav_menu(
							array(
								'theme_location' => 'footer-help',
								'container'      => false,
								'menu_class'     => 'bsh-footer-menu',
								'depth'          => 1,
								'fallback_cb'    => false,
							)
						);
					} else {
						bashaer_footer_link_list(
							array(
								array(
									'url'   => home_url( '/size-guide/' ),
									'label' => __( 'Size guide', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/shipping-delivery/' ),
									'label' => __( 'Shipping and delivery', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/exchange-returns/' ),
									'label' => __( 'Exchange and returns', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/privacy-policy/' ),
									'label' => __( 'Privacy policy', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/faq/' ),
									'label' => __( 'FAQ', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/contact-us/' ),
									'label' => __( 'Contact', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/about/' ),
									'label' => __( 'About', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/review-and-feedback/' ),
									'label' => __( 'Review and feedback', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/blog/' ),
									'label' => __( 'Blog', 'bashaer' ),
								),
								array(
									'url'   => home_url( '/newsletter/' ),
									'label' => __( 'Newsletter', 'bashaer' ),
								),
							)
						);
					}
					?>
				</nav>
			</div>

			<div>
				<h2 class="bsh-footer-heading"><?php esc_html_e( 'Visit or call', 'bashaer' ); ?></h2>

				<address class="bsh-footer-address">
					<?php bashaer_icon( 'pin', 'mt-0.5 h-4 w-4 shrink-0' ); ?>
					<span>
						<?php
						$bashaer_address = bashaer_store_address();
						$bashaer_last    = array_key_last( $bashaer_address );

						foreach ( $bashaer_address as $bashaer_key => $bashaer_line ) {
							echo esc_html( $bashaer_line );

							if ( $bashaer_key !== $bashaer_last ) {
								echo '<br>';
							}
						}
						?>
					</span>
				</address>

				<?php
				$bashaer_email = bashaer_store_email();
				$bashaer_tel   = bashaer_phone_tel();
				?>
				<ul class="bsh-footer-menu mt-3">
					<?php if ( '' !== $bashaer_tel ) : ?>
						<li>
							<a class="bsh-footer-link" href="<?php echo esc_url( 'tel:' . $bashaer_tel ); ?>">
								<?php echo esc_html( bashaer_phone_display() ); ?>
							</a>
						</li>
					<?php endif; ?>

					<?php if ( '' !== $bashaer_email ) : ?>
						<li>
							<a class="bsh-footer-link" href="<?php echo esc_url( 'mailto:' . $bashaer_email ); ?>">
								<?php echo esc_html( $bashaer_email ); ?>
							</a>
						</li>
					<?php endif; ?>

					<li>
						<a class="bsh-footer-link gap-2" href="<?php echo esc_url( bashaer_whatsapp_url() ); ?>" rel="noopener">
							<?php bashaer_icon( 'whatsapp', 'h-4 w-4 shrink-0' ); ?>
							<?php esc_html_e( 'Chat on WhatsApp', 'bashaer' ); ?>
						</a>
					</li>
				</ul>
			</div>
		</div>

		<div class="bsh-footer-bottom">
			<p class="bsh-footer-copy">
				<a href="<?php echo esc_url( home_url( '/site-map/' ) ); ?>"><?php esc_html_e( 'All categories', 'bashaer' ); ?></a>
			</p>
			<p class="bsh-footer-copy">
				<?php
				printf(
					/* translators: 1: current year, 2: site name. */
					esc_html__( '© %1$s %2$s. All rights reserved.', 'bashaer' ),
					esc_html( wp_date( 'Y' ) ),
					esc_html( get_bloginfo( 'name' ) )
				);
				?>
			</p>

			<div class="bsh-footer-marks">
				<span class="screen-reader-text"><?php esc_html_e( 'Accepted payment methods', 'bashaer' ); ?></span>
				<?php foreach ( bashaer_payment_marks() as $bashaer_mark ) : ?>
					<?php bashaer_logo( $bashaer_mark ); ?>
				<?php endforeach; ?>

				<span class="screen-reader-text"><?php esc_html_e( 'Delivery partners', 'bashaer' ); ?></span>
				<?php foreach ( bashaer_courier_marks() as $bashaer_mark ) : ?>
					<?php bashaer_logo( $bashaer_mark ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</footer>

<?php get_template_part( 'template-parts/whatsapp-widget' ); ?>
<?php get_template_part( 'template-parts/mini-cart' ); ?>
<?php get_template_part( 'template-parts/saved-pairs' ); ?>

<?php if ( ! $bashaer_is_checkout ) : ?>
	<?php get_template_part( 'template-parts/bottom-nav' ); ?>
<?php endif; ?>

<button type="button" class="bsh-to-top" data-bsh-to-top>
	<svg class="bsh-to-top-ring" viewBox="0 0 48 48" width="48" height="48" aria-hidden="true" focusable="false">
		<circle cx="24" cy="24" r="22" pathLength="100" />
	</svg>
	<?php bashaer_icon( 'arrow-up', 'h-5 w-5' ); ?>
	<span class="screen-reader-text"><?php esc_html_e( 'Back to top', 'bashaer' ); ?></span>
</button>

<?php wp_footer(); ?>

</body>
</html>
