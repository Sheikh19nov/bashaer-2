<?php
/**
 * New lot (plain).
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

echo esc_html__( 'A new daily lot is up:', 'bashaer' ) . "\n\n";
echo esc_html( $lot ? $lot->post_title : '' ) . "\n";

if ( $lot_ref ) {
	echo esc_html( $lot_ref ) . "\n";
}

if ( '' !== $lot_price && null !== $lot_price ) {
	echo esc_html( function_exists( 'bashaer_lot_format_price' ) ? bashaer_lot_format_price( $lot_price ) : (string) $lot_price ) . "\n";
}

if ( '' !== $lot_quantity && null !== $lot_quantity ) {
	echo esc_html( (string) (int) $lot_quantity ) . ' ' . esc_html__( 'pcs', 'bashaer' ) . "\n";
}

echo "\n" . esc_html__( 'View this lot:', 'bashaer' ) . ' ' . esc_url( $lot_url ) . "\n";

if ( $additional_content ) {
	echo "\n" . wp_strip_all_tags( wptexturize( $additional_content ) ) . "\n";
}

echo "\n" . esc_html__( 'Unsubscribe:', 'bashaer' ) . ' ' . esc_url( $unsubscribe_url ) . "\n";
