<?php
/**
 * Slide-out cart. Contents are fetched after add-to-cart so cached HTML stays empty.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_add = class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '';
$bashaer_remove = class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'remove_from_cart' ) : '';
?>
<dialog
	id="bsh-minicart"
	class="bsh-minicart"
	aria-labelledby="bsh-minicart-title"
	data-bsh-minicart
	data-cart-url="<?php echo esc_url( rest_url( 'bashaer/v1/mini-cart' ) ); ?>"
	data-add-url="<?php echo esc_url( $bashaer_add ); ?>"
	data-remove-url="<?php echo esc_url( $bashaer_remove ); ?>"
	data-shop-url="<?php echo esc_url( bashaer_shop_url() ); ?>"
>
	<div class="bsh-minicart-bar">
		<h2 id="bsh-minicart-title" class="bsh-minicart-title"><?php esc_html_e( 'Your cart', 'bashaer' ); ?></h2>
		<button type="button" class="bsh-icon-btn -mr-2" data-bsh-minicart-close>
			<?php bashaer_icon( 'close', 'h-6 w-6', __( 'Close cart', 'bashaer' ) ); ?>
		</button>
	</div>

	<div class="bsh-minicart-body" data-bsh-minicart-body>
		<p class="bsh-minicart-empty"><?php esc_html_e( 'Your cart is empty.', 'bashaer' ); ?></p>
	</div>

	<div class="bsh-minicart-foot">
		<p class="bsh-minicart-perks">
			<?php bashaer_icon( 'truck', 'h-4 w-4' ); ?>
			<?php esc_html_e( 'Cash on delivery, with a 7-day exchange', 'bashaer' ); ?>
		</p>
		<p class="bsh-minicart-sub">
			<span><?php esc_html_e( 'Subtotal', 'bashaer' ); ?></span>
			<strong data-bsh-minicart-subtotal></strong>
		</p>
		<a class="bsh-btn w-full" data-bsh-minicart-checkout href="<?php echo esc_url( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : bashaer_cart_url() ); ?>">
			<?php esc_html_e( 'Checkout', 'bashaer' ); ?>
		</a>
		<a class="bsh-minicart-view" data-bsh-minicart-cart href="<?php echo esc_url( bashaer_cart_url() ); ?>">
			<?php esc_html_e( 'View cart', 'bashaer' ); ?>
		</a>
		<p class="bsh-minicart-status" role="status" data-bsh-minicart-status></p>
	</div>
</dialog>
