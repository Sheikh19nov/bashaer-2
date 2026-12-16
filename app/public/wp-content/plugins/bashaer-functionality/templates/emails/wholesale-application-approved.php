<?php
/**
 * Applicant: approved (HTML).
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
<p><?php esc_html_e( 'Your wholesale account is approved. Set a password from the link below, then sign in to view current lots.', 'bashaer' ); ?></p>
<p>
	<a href="<?php echo esc_url( function_exists( 'wc_lostpassword_url' ) ? wc_lostpassword_url() : wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Set your password', 'bashaer' ); ?></a>
	<br />
	<a href="<?php echo esc_url( $lots_url ); ?>"><?php esc_html_e( 'Current lots', 'bashaer' ); ?></a>
</p>
<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
