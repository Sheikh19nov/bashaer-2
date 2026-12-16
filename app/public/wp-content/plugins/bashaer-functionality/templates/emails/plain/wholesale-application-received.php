<?php
/**
 * Applicant: application received (plain).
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

echo esc_html__( 'Application received. We review applications within one business day and will email you.', 'bashaer' ) . "\n";

if ( $additional_content ) {
	echo "\n" . wp_strip_all_tags( wptexturize( $additional_content ) ) . "\n";
}
