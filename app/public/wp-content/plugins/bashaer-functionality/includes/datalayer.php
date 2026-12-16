<?php
/**
 * Google Tag Manager dataLayer: purchase fires once per order.
 *
 * The payload is localised onto an enqueued script. The order meta flag
 * survives a thank-you refresh so the event cannot double-count.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta key set after a purchase event has been queued for this order.
 */
const BASHAER_PURCHASE_PUSHED_META = '_bashaer_purchase_pushed';

/**
 * Queue the purchase dataLayer event on the order-received screen.
 *
 * @param int $order_id Order ID.
 */
function bashaer_datalayer_purchase( $order_id ) {
	$order = wc_get_order( $order_id );

	if ( ! $order instanceof WC_Order ) {
		return;
	}

	if ( $order->get_meta( BASHAER_PURCHASE_PUSHED_META, true, 'edit' ) ) {
		return;
	}

	$items = array();

	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}

		$product = $item->get_product();
		$sku     = $product instanceof WC_Product ? $product->get_sku() : '';

		$items[] = array(
			'item_id'   => $sku ? $sku : (string) $item->get_product_id(),
			'item_name' => $item->get_name(),
			'price'     => (float) $order->get_item_total( $item, false, true ),
			'quantity'  => (int) $item->get_quantity(),
		);
	}

	$payload = array(
		'event'     => 'purchase',
		'ecommerce' => array(
			'transaction_id' => (string) $order->get_order_number(),
			'value'          => (float) $order->get_total(),
			'currency'       => $order->get_currency(),
			'items'          => $items,
		),
	);

	$relative = 'assets/js/datalayer-purchase.js';
	$path     = BASHAER_FUNCTIONALITY_PATH . $relative;
	$version  = file_exists( $path ) ? (string) filemtime( $path ) : BASHAER_FUNCTIONALITY_VERSION;

	wp_enqueue_script(
		'bashaer-datalayer-purchase',
		plugins_url( $relative, BASHAER_FUNCTIONALITY_FILE ),
		array(),
		$version,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_localize_script( 'bashaer-datalayer-purchase', 'bashaerPurchase', $payload );

	$order->update_meta_data( BASHAER_PURCHASE_PUSHED_META, (string) time() );
	$order->save();
}
add_action( 'woocommerce_thankyou', 'bashaer_datalayer_purchase', 20 );
