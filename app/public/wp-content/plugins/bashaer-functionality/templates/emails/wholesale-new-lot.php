<?php
/**
 * New lot (HTML).
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

$name = ! empty( $fields['bashaer_contact_person'] ) ? $fields['bashaer_contact_person'] : '';
?>
<p>
	<?php
	printf(
		/* translators: %s: contact person. */
		esc_html__( 'Hi %s,', 'bashaer' ),
		esc_html( $name )
	);
	?>
</p>
<p><?php esc_html_e( 'A new daily lot is up:', 'bashaer' ); ?></p>
<p>
	<strong><?php echo esc_html( $lot ? $lot->post_title : '' ); ?></strong><br />
	<?php if ( $lot_ref ) : ?>
		<?php echo esc_html( $lot_ref ); ?><br />
	<?php endif; ?>
	<?php if ( '' !== $lot_price && null !== $lot_price ) : ?>
		<?php echo esc_html( function_exists( 'bashaer_lot_format_price' ) ? bashaer_lot_format_price( $lot_price ) : $lot_price ); ?><br />
	<?php endif; ?>
	<?php if ( '' !== $lot_quantity && null !== $lot_quantity ) : ?>
		<?php echo esc_html( (string) (int) $lot_quantity ); ?> <?php esc_html_e( 'pcs', 'bashaer' ); ?>
	<?php endif; ?>
</p>
<p>
	<a href="<?php echo esc_url( $lot_url ); ?>"><?php esc_html_e( 'View this lot', 'bashaer' ); ?></a>
</p>
<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}
?>
<p>
	<a href="<?php echo esc_url( $unsubscribe_url ); ?>"><?php esc_html_e( 'Unsubscribe from new-lot emails', 'bashaer' ); ?></a>
</p>
<?php
do_action( 'woocommerce_email_footer', $email );
