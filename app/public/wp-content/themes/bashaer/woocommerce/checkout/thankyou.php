<?php
/**
 * Thankyou page.
 *
 * A mobile-first receipt. Bank rows, the order summary and the line items
 * stay in WooCommerce's own hooks so payment instructions keep working.
 *
 * @package Bashaer
 * @see     https://woocommerce.com/document/template-structure/
 * @version 8.1.0
 *
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;

$bashaer_confirmed = $order && ! $order->has_status( 'failed' );

/**
 * Readable shop number, e.g. +92 333 8357036.
 *
 * @return string
 */
$bashaer_phone_pretty = static function () {
	$digits = preg_replace( '/\D/', '', bashaer_whatsapp_number() );

	if ( ! is_string( $digits ) || '' === $digits ) {
		return '';
	}

	if ( str_starts_with( $digits, '92' ) && strlen( $digits ) >= 12 ) {
		return '+92 ' . substr( $digits, 2, 3 ) . ' ' . substr( $digits, 5 );
	}

	return bashaer_phone_display();
};
?>

<div class="woocommerce-order bsh-receipt">

	<?php if ( $bashaer_confirmed ) : ?>
		<header class="bsh-receipt-hero">
			<a class="bsh-receipt-mark" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span>BASHAER</span>
				<span class="bsh-receipt-mark-ar" lang="en"><?php echo esc_html( 'Bashaer' ); ?></span>
			</a>
			<h1 class="bsh-receipt-title"><?php esc_html_e( 'Order Confirmed!', 'bashaer' ); ?></h1>
			<p class="bsh-receipt-lead">
				<?php
				$bashaer_phone = $bashaer_phone_pretty();
				$bashaer_wa    = bashaer_whatsapp_url(
					sprintf(
						/* translators: %s: order number. */
						__( 'Hi, I have a question about order %s', 'bashaer' ),
						$order->get_order_number()
					)
				);

				if ( '' !== $bashaer_phone ) {
					echo wp_kses_post(
						sprintf(
							/* translators: %s: WhatsApp phone link. */
							__( 'Thank you for shopping with Bashaer.pk! Your order has been placed successfully. For any changes or queries regarding your order, reach out to us on WhatsApp at %s.', 'bashaer' ),
							'<a href="' . esc_url( $bashaer_wa ) . '">' . esc_html( $bashaer_phone ) . '</a>'
						)
					);
				} else {
					esc_html_e( 'Thank you for shopping with Bashaer.pk! Your order has been placed successfully.', 'bashaer' );
				}
				?>
			</p>
		</header>
	<?php endif; ?>

	<div class="bsh-receipt-card">

		<?php if ( $order ) : ?>

			<?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

			<?php if ( $order->has_status( 'failed' ) ) : ?>

				<p class="woocommerce-notice woocommerce-notice--error woocommerce-thankyou-order-failed"><?php esc_html_e( 'Unfortunately your order cannot be processed as the originating bank/merchant has declined your transaction. Please attempt your purchase again.', 'woocommerce' ); ?></p>

				<p class="woocommerce-notice woocommerce-notice--error woocommerce-thankyou-order-failed-actions">
					<a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="button pay"><?php esc_html_e( 'Pay', 'woocommerce' ); ?></a>
					<?php if ( is_user_logged_in() ) : ?>
						<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="button pay"><?php esc_html_e( 'My account', 'woocommerce' ); ?></a>
					<?php endif; ?>
				</p>

			<?php else : ?>

				<?php wc_get_template( 'checkout/order-received.php', array( 'order' => $order ) ); ?>

				<ul class="woocommerce-order-overview woocommerce-thankyou-order-details order_details">

					<li class="woocommerce-order-overview__order order">
						<?php esc_html_e( 'Order number:', 'woocommerce' ); ?>
						<strong><?php echo $order->get_order_number(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong>
					</li>

					<li class="woocommerce-order-overview__date date">
						<?php esc_html_e( 'Date:', 'woocommerce' ); ?>
						<strong><?php echo wc_format_datetime( $order->get_date_created() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong>
					</li>

					<?php if ( is_user_logged_in() && $order->get_user_id() === get_current_user_id() && $order->get_billing_email() ) : ?>
						<li class="woocommerce-order-overview__email email">
							<?php esc_html_e( 'Email:', 'woocommerce' ); ?>
							<strong><?php echo $order->get_billing_email(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong>
						</li>
					<?php endif; ?>

					<li class="woocommerce-order-overview__total total">
						<?php esc_html_e( 'Total:', 'woocommerce' ); ?>
						<strong><?php echo $order->get_formatted_order_total(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong>
					</li>

					<?php if ( $order->get_payment_method_title() ) : ?>
						<li class="woocommerce-order-overview__payment-method method">
							<?php esc_html_e( 'Payment method:', 'woocommerce' ); ?>
							<strong><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></strong>
						</li>
					<?php endif; ?>

				</ul>

			<?php endif; ?>

			<?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
			<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>

		<?php else : ?>

			<?php wc_get_template( 'checkout/order-received.php', array( 'order' => false ) ); ?>

		<?php endif; ?>

		<?php if ( $bashaer_confirmed ) : ?>
			<div class="bsh-receipt-actions">
				<a class="bsh-btn" href="<?php echo esc_url( function_exists( 'bashaer_shop_url' ) ? bashaer_shop_url() : home_url( '/' ) ); ?>">
					<?php esc_html_e( 'Continue shopping', 'bashaer' ); ?>
				</a>
				<a class="bsh-btn bsh-btn-ghost" href="<?php echo esc_url( bashaer_whatsapp_url( sprintf( __( 'Hi, I have a question about order %s', 'bashaer' ), $order->get_order_number() ) ) ); ?>">
					<?php esc_html_e( 'WhatsApp us', 'bashaer' ); ?>
				</a>
			</div>
		<?php endif; ?>

	</div>
</div>
