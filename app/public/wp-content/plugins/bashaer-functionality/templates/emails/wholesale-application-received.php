<?php
/**
 * Applicant: application received (HTML).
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
<p><?php esc_html_e( 'Application received. We review applications within one business day and will email you.', 'bashaer' ); ?></p>
<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
