<?php
/**
 * Homepage help band: size or stock questions go straight to WhatsApp.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="bsh-section" data-bsh-reveal>
	<div class="bsh-container">
		<div class="bsh-cta">
			<div class="bsh-cta-copy">
				<h2 class="bsh-cta-title">
					<?php esc_html_e( 'Looking for a size or a model we have not listed?', 'bashaer' ); ?>
					<?php bashaer_micro_ar( 'cta_title', 'bsh-micro-ar bsh-micro-ar--on-dark bsh-micro-ar--title' ); ?>
				</h2>
				<p class="bsh-cta-text"><?php esc_html_e( 'New stock lands every week. Send us a photo or a size on WhatsApp and we will check the warehouse for you.', 'bashaer' ); ?></p>
			</div>

			<div class="bsh-cta-actions">
				<a class="bsh-btn bsh-btn-light" href="<?php echo esc_url( bashaer_whatsapp_url() ); ?>" target="_blank" rel="noopener noreferrer">
					<?php bashaer_icon( 'whatsapp', 'h-5 w-5' ); ?>
					<?php esc_html_e( 'Chat on WhatsApp', 'bashaer' ); ?>
				</a>
				<a class="bsh-btn bsh-btn-outline-light" href="<?php echo esc_url( bashaer_shop_url() ); ?>">
					<?php esc_html_e( 'Browse everything', 'bashaer' ); ?>
				</a>
			</div>
		</div>
	</div>
</section>
