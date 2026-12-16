<?php
/**
 * Admin: new wholesale application (HTML).
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * @var WP_User|null $user
 * @var array        $fields
 * @var string       $email_heading
 * @var string       $additional_content
 * @var string       $approve_url
 * @var WC_Email     $email
 */

do_action( 'woocommerce_email_header', $email_heading, $email );

$labels = \Bashaer\Modules\Wholesale_Registration::business_field_labels();
?>
<p><?php esc_html_e( 'A new wholesale application is waiting for review.', 'bashaer' ); ?></p>

<table cellspacing="0" cellpadding="6" border="1" style="width:100%;border-collapse:collapse;">
	<?php foreach ( $labels as $key => $label ) : ?>
		<?php
		if ( 'user_email' === $key ) {
			$value = isset( $fields['user_email'] ) ? $fields['user_email'] : '';
		} elseif ( 'bashaer_business_type' === $key ) {
			$value = isset( $fields['bashaer_business_type_label'] ) ? $fields['bashaer_business_type_label'] : '';
		} elseif ( 'bashaer_monthly_volume' === $key ) {
			$value = isset( $fields['bashaer_monthly_volume_label'] ) ? $fields['bashaer_monthly_volume_label'] : '';
		} else {
			$value = isset( $fields[ $key ] ) ? $fields[ $key ] : '';
		}
		?>
		<tr>
			<th scope="row" style="text-align:left;"><?php echo esc_html( $label ); ?></th>
			<td><?php echo esc_html( $value ); ?></td>
		</tr>
	<?php endforeach; ?>
</table>

<p>
	<a href="<?php echo esc_url( $approve_url ); ?>">
		<?php esc_html_e( 'Approve this application', 'bashaer' ); ?>
	</a>
</p>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
