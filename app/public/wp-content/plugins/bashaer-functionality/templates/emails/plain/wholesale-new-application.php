<?php
/**
 * Admin: new wholesale application (plain).
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

echo esc_html__( 'A new wholesale application is waiting for review.', 'bashaer' ) . "\n\n";

$labels = \Bashaer\Modules\Wholesale_Registration::business_field_labels();

foreach ( $labels as $key => $label ) {
	if ( 'user_email' === $key ) {
		$value = isset( $fields['user_email'] ) ? $fields['user_email'] : '';
	} elseif ( 'bashaer_business_type' === $key ) {
		$value = isset( $fields['bashaer_business_type_label'] ) ? $fields['bashaer_business_type_label'] : '';
	} elseif ( 'bashaer_monthly_volume' === $key ) {
		$value = isset( $fields['bashaer_monthly_volume_label'] ) ? $fields['bashaer_monthly_volume_label'] : '';
	} else {
		$value = isset( $fields[ $key ] ) ? $fields[ $key ] : '';
	}

	echo esc_html( $label ) . ': ' . esc_html( $value ) . "\n";
}

echo "\n" . esc_html__( 'Approve this application:', 'bashaer' ) . ' ' . esc_url( $approve_url ) . "\n";

if ( $additional_content ) {
	echo "\n" . wp_strip_all_tags( wptexturize( $additional_content ) ) . "\n";
}
