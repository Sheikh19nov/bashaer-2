<?php
/**
 * Trust strip.
 *
 * Each item links to the matching policy page, except WhatsApp, which opens chat.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_items = array(
	array(
		'icon'  => 'cash',
		'title' => __( 'COD nationwide', 'bashaer' ),
		'ar'    => 'cod_short',
		'text'  => __( 'Pay the rider when the pair arrives.', 'bashaer' ),
		'url'   => home_url( '/shipping-delivery/' ),
	),
	array(
		'icon'  => 'exchange',
		'title' => __( 'Easy exchange', 'bashaer' ),
		'ar'    => 'exchange_short',
		'text'  => __( 'Swap a pair within 7 days.', 'bashaer' ),
		'url'   => home_url( '/exchange-returns/' ),
	),
	array(
		'icon'  => 'verified',
		'title' => __( 'Original brands', 'bashaer' ),
		'ar'    => 'original_short',
		'text'  => __( 'Export surplus. Not copies.', 'bashaer' ),
		'url'   => home_url( '/about/' ),
	),
	array(
		'icon'  => 'mail',
		'title' => __( 'Contact', 'bashaer' ),
		'ar'    => 'contact_short',
		'text'  => __( 'Email us about an order or a return.', 'bashaer' ),
		'url'   => home_url( '/contact-us/' ),
	),
);
?>
<section class="bsh-trust" data-bsh-reveal>
	<div class="bsh-container">
		<h2 class="screen-reader-text"><?php esc_html_e( 'Why shop with Bashaer', 'bashaer' ); ?></h2>

		<ul class="bsh-trust-grid">
			<?php foreach ( $bashaer_items as $bashaer_item ) : ?>
				<li>
					<a class="bsh-trust-card" href="<?php echo esc_url( $bashaer_item['url'] ); ?>">
						<span class="bsh-trust-icon"><?php bashaer_icon( $bashaer_item['icon'], 'h-5 w-5' ); ?></span>
						<span class="bsh-trust-title">
							<?php echo esc_html( $bashaer_item['title'] ); ?>
							<?php
							if ( ! empty( $bashaer_item['ar'] ) ) {
								bashaer_micro_ar( $bashaer_item['ar'] );
							}
							?>
						</span>
						<span class="bsh-trust-text"><?php echo esc_html( $bashaer_item['text'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
