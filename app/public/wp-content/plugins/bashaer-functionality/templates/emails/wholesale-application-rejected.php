<?php
/**
 * Applicant: not approved (HTML).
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
<p><?php esc_html_e( 'Thank you for your interest in a wholesale account. We are not able to approve this application.', 'bashaer' ); ?></p>
<p>
	<?php
	echo wp_kses(
		sprintf(
			/* translators: %s: WhatsApp URL. */
			__( 'If you have a question, contact us on <a href="%s">WhatsApp</a>.', 'bashaer' ),
			esc_url( $contact_url )
		),
		array( 'a' => array( 'href' => true ) )
	);
	?>
</p>
<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
