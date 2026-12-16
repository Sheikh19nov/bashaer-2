<?php
/**
 * Buy it now submit button.
 *
 * Lives in the same form as Add to cart so a chosen variation is posted with
 * it. Add-to-cart is duplicated on the formaction for simple products, whose
 * Add to cart control is the only field named add-to-cart and would otherwise
 * be omitted when this button is the one that submits.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product instanceof WC_Product ) {
	return;
}

$bashaer_action = apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() );
$bashaer_action = add_query_arg(
	array(
		'add-to-cart'     => $product->get_id(),
		'bashaer_buy_now' => '1',
	),
	$bashaer_action
);
?>
<button
	type="submit"
	name="bashaer_buy_now"
	value="1"
	formaction="<?php echo esc_url( $bashaer_action ); ?>"
	class="single_add_to_cart_button bsh-buy-now"
>
	<?php esc_html_e( 'Buy it now', 'bashaer' ); ?>
</button>
