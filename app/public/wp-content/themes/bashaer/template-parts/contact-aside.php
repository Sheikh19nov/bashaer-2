<?php
/**
 * Phone, WhatsApp, address and hours beside a contact form.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_tel   = function_exists( 'bashaer_phone_tel' ) ? bashaer_phone_tel() : '';
$bashaer_local = function_exists( 'bashaer_phone_display' ) ? bashaer_phone_display() : '';
$bashaer_email = function_exists( 'bashaer_store_email' ) ? bashaer_store_email() : '';
?>
<aside class="bsh-contact-aside">
	<h2 class="bsh-section-title"><?php esc_html_e( 'Talk to us', 'bashaer' ); ?></h2>

	<?php if ( '' !== $bashaer_tel && '' !== $bashaer_local ) : ?>
		<p>
			<a href="<?php echo esc_url( 'tel:' . $bashaer_tel ); ?>"><?php echo esc_html( $bashaer_local ); ?></a>
		</p>
	<?php endif; ?>

	<?php if ( '' !== $bashaer_email ) : ?>
		<p>
			<a href="<?php echo esc_url( 'mailto:' . $bashaer_email ); ?>"><?php echo esc_html( $bashaer_email ); ?></a>
		</p>
	<?php endif; ?>

	<?php if ( function_exists( 'bashaer_whatsapp_url' ) ) : ?>
		<p>
			<a href="<?php echo esc_url( bashaer_whatsapp_url( __( 'Hi, I have a question about an order.', 'bashaer' ) ) ); ?>" rel="noopener noreferrer">
				<?php esc_html_e( 'Message us on WhatsApp', 'bashaer' ); ?>
			</a>
		</p>
	<?php endif; ?>

	<address class="not-italic">
		<?php
		if ( function_exists( 'bashaer_store_address' ) ) {
			foreach ( bashaer_store_address() as $bashaer_line ) {
				echo '<span class="block">' . esc_html( $bashaer_line ) . '</span>';
			}
		}
		?>
	</address>

	<p><?php esc_html_e( 'Open daily, 11:00–20:00 PKT.', 'bashaer' ); ?></p>

	<iframe
		class="bsh-contact-map"
		title="<?php esc_attr_e( 'Bashaer on Tariq Road, Karachi', 'bashaer' ); ?>"
		src="https://www.openstreetmap.org/export/embed.html?bbox=67.045%2C24.868%2C67.072%2C24.888&amp;layer=mapnik&amp;marker=24.877%2C67.058"
		loading="lazy"
	></iframe>
</aside>
