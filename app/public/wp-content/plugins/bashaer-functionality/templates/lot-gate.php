<?php
/**
 * Gate panel for visitors who fail bashaer_can_view_wholesale().
 *
 * Never prints price, quantity, video, notes or a WhatsApp reserve link.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_register = \Bashaer\Modules\Wholesale_Registration::register_url();
$bashaer_redirect = \Bashaer\Modules\Wholesale_Access::current_url();
?>

<section class="bsh-lot-gate" aria-label="<?php esc_attr_e( 'Wholesale access', 'bashaer' ); ?>">
	<h2 class="bsh-lot-gate-title"><?php esc_html_e( 'Log in to view wholesale pricing', 'bashaer' ); ?></h2>

	<?php if ( ! is_user_logged_in() ) : ?>
		<?php
		wp_login_form(
			array(
				'redirect'       => $bashaer_redirect,
				'form_id'        => 'bashaer-lot-login',
				'id_username'    => 'bashaer_lot_log',
				'id_password'    => 'bashaer_lot_pwd',
				'id_remember'    => 'bashaer_lot_remember',
				'id_submit'      => 'bashaer_lot_submit',
				'label_username' => __( 'Username or email', 'bashaer' ),
				'label_password' => __( 'Password', 'bashaer' ),
				'label_remember' => __( 'Remember me', 'bashaer' ),
				'label_log_in'   => __( 'Log in', 'bashaer' ),
				'remember'       => true,
			)
		);
		?>
	<?php endif; ?>

	<p class="bsh-lot-gate-apply">
		<a href="<?php echo esc_url( $bashaer_register ); ?>"><?php esc_html_e( 'Apply for wholesale', 'bashaer' ); ?></a>
	</p>
</section>
