<?php
/**
 * My Account > Wholesale. Approved buyers only.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

if ( ! bashaer_can_view_wholesale() ) {
	return;
}

$user_id     = get_current_user_id();
$keys        = \Bashaer\Modules\Wholesale_Registration::business_meta_keys();
$labels      = array(
	'bashaer_business_name'    => __( 'Business name', 'bashaer' ),
	'bashaer_contact_person'   => __( 'Contact person', 'bashaer' ),
	'bashaer_phone'            => __( 'Phone', 'bashaer' ),
	'bashaer_city'             => __( 'City', 'bashaer' ),
	'bashaer_business_type'    => __( 'Business type', 'bashaer' ),
	'bashaer_ntn_cnic'         => __( 'NTN / CNIC', 'bashaer' ),
	'bashaer_monthly_volume'   => __( 'Monthly volume', 'bashaer' ),
);
$types       = \Bashaer\Modules\Wholesale_Registration::business_types();
$volumes     = \Bashaer\Modules\Wholesale_Registration::volume_choices();
$approved_at = (int) get_user_meta( $user_id, \Bashaer\Modules\Wholesale_Access::APPROVED_AT_META, true );
$lots_url    = \Bashaer\Modules\Wholesale_Registration::lots_url();
?>

<h2><?php esc_html_e( 'Wholesale', 'bashaer' ); ?></h2>

<dl class="bsh-wh-account">
	<?php foreach ( $keys as $key ) : ?>
		<?php
		if ( ! isset( $labels[ $key ] ) ) {
			continue;
		}

		$value = (string) get_user_meta( $user_id, $key, true );

		if ( 'bashaer_business_type' === $key && isset( $types[ $value ] ) ) {
			$value = $types[ $value ];
		}

		if ( 'bashaer_monthly_volume' === $key && isset( $volumes[ $value ] ) ) {
			$value = $volumes[ $value ];
		}

		if ( '' === $value ) {
			continue;
		}
		?>
		<div>
			<dt><?php echo esc_html( $labels[ $key ] ); ?></dt>
			<dd><?php echo esc_html( $value ); ?></dd>
		</div>
	<?php endforeach; ?>

	<?php if ( $approved_at > 0 ) : ?>
		<div>
			<dt><?php esc_html_e( 'Approved', 'bashaer' ); ?></dt>
			<dd><?php echo esc_html( wp_date( 'd M Y', $approved_at ) ); ?></dd>
		</div>
	<?php endif; ?>
</dl>

<p>
	<a class="bsh-btn" href="<?php echo esc_url( $lots_url ); ?>"><?php esc_html_e( 'Current lots', 'bashaer' ); ?></a>
</p>
