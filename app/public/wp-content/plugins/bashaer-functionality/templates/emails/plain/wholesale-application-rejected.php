<?php
/**
 * Applicant: not approved (plain).
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

$name = ! empty( $fields['bashaer_contact_person'] ) ? $fields['bashaer_contact_person'] : '';

printf(
	/* translators: %s: contact person. */
	esc_html__( 'Hi %s,', 'bashaer' ) . "\n\n",
	esc_html( $name )
);

echo esc_html__( 'Thank you for your interest in a wholesale account. We are not able to approve this application.', 'bashaer' ) . "\n\n";
echo esc_html__( 'If you have a question, contact us on WhatsApp:', 'bashaer' ) . ' ' . esc_url( $contact_url ) . "\n";

if ( $additional_content ) {
	echo "\n" . wp_strip_all_tags( wptexturize( $additional_content ) ) . "\n";
}
