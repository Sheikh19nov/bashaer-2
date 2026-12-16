<?php
/**
 * Floating WhatsApp click-to-chat.
 *
 * On a product page the message already contains that product's title.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

if ( is_admin() || ! apply_filters( 'bashaer/whatsapp_enabled', true ) ) {
	return;
}

$bashaer_wa = bashaer_whatsapp_url();
?>
<a
	class="bsh-wa"
	href="<?php echo esc_url( $bashaer_wa ); ?>"
	target="_blank"
	rel="noopener noreferrer"
	aria-label="<?php esc_attr_e( 'Chat on WhatsApp', 'bashaer' ); ?>"
>
	<?php bashaer_icon( 'whatsapp', 'h-7 w-7' ); ?>
	<span class="screen-reader-text"><?php esc_html_e( 'Chat on WhatsApp', 'bashaer' ); ?></span>
</a>
