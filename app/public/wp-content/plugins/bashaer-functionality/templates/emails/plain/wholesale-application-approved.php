<?php
/**
 * Applicant: approved (plain).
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

echo esc_html__( 'Your wholesale account is approved. Set a password, then sign in to view current lots.', 'bashaer' ) . "\n\n";
echo esc_html__( 'Set your password:', 'bashaer' ) . ' ' . esc_url( function_exists( 'wc_lostpassword_url' ) ? wc_lostpassword_url() : wp_lostpassword_url() ) . "\n";
echo esc_html__( 'Current lots:', 'bashaer' ) . ' ' . esc_url( $lots_url ) . "\n";

if ( $additional_content ) {
	echo "\n" . wp_strip_all_tags( wptexturize( $additional_content ) ) . "\n";
}
