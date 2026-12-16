<?php
/**
 * Swing chair cart lines, price and order meta.
 *
 * Selections are validated here. Checkout fields are unchanged. Order item
 * meta uses the existing WooCommerce line-item storage, including HPOS.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Category slugs that turn the customizer on.
 *
 * @return string[]
 */
function bashaer_swing_category_slugs() {
	$catalog = bashaer_swing_chair_catalog();
	$slugs   = isset( $catalog['category_slugs'] ) && is_array( $catalog['category_slugs'] ) ? $catalog['category_slugs'] : array();
	$slugs   = apply_filters( 'bashaer/swing_chair_category_slugs', $slugs );

	if ( ! is_array( $slugs ) ) {
		return array();
	}

	$clean = array();

	foreach ( $slugs as $slug ) {
		$slug = sanitize_title( (string) $slug );

		if ( '' !== $slug ) {
			$clean[] = $slug;
		}
	}

	return array_values( array_unique( $clean ) );
}

/**
 * Whether this product should show the customizer and require a selection.
 *
 * @param mixed $product Product.
 * @return bool
 */
function bashaer_swing_product_is_customizable( $product ) {
	if ( ! $product instanceof WC_Product || ! taxonomy_exists( 'product_cat' ) ) {
		return false;
	}

	$id    = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
	$slugs = bashaer_swing_category_slugs();

	if ( ! $slugs ) {
		return false;
	}

	if ( has_term( $slugs, 'product_cat', $id ) ) {
		return true;
	}

	$terms = get_the_terms( $id, 'product_cat' );

	if ( ! is_array( $terms ) ) {
		return false;
	}

	foreach ( $terms as $term ) {
		if ( ! $term instanceof WP_Term ) {
			continue;
		}

		foreach ( get_ancestors( $term->term_id, 'product_cat' ) as $ancestor_id ) {
			$ancestor = get_term( (int) $ancestor_id, 'product_cat' );

			if ( $ancestor instanceof WP_Term && in_array( $ancestor->slug, $slugs, true ) ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Model to preselect from the product name.
 *
 * The longest matching phrase wins, so "double with stand" beats "double".
 *
 * @param string $label Product name and slug.
 * @return string
 */
function bashaer_swing_default_model_id( $label ) {
	$catalog = bashaer_swing_chair_catalog();
	$models  = isset( $catalog['models'] ) && is_array( $catalog['models'] ) ? $catalog['models'] : array();
	$hay     = strtolower( (string) $label );
	$best_id = '';
	$best    = 0;

	foreach ( $models as $model ) {
		if ( ! is_array( $model ) || empty( $model['id'] ) || empty( $model['match'] ) || ! is_array( $model['match'] ) ) {
			continue;
		}

		foreach ( $model['match'] as $needle ) {
			$needle = strtolower( trim( (string) $needle ) );

			if ( '' === $needle || ! str_contains( $hay, $needle ) ) {
				continue;
			}

			$length = strlen( $needle );

			if ( $length > $best ) {
				$best    = $length;
				$best_id = (string) $model['id'];
			}
		}
	}

	if ( '' !== $best_id ) {
		return $best_id;
	}

	return isset( $models[0]['id'] ) ? (string) $models[0]['id'] : '';
}

/**
 * Lowest configured price, used for the "From" catalog price.
 *
 * @return int
 */
function bashaer_swing_starting_price() {
	$catalog = bashaer_swing_chair_catalog();
	$models  = isset( $catalog['models'] ) && is_array( $catalog['models'] ) ? $catalog['models'] : array();
	$min     = null;

	foreach ( $models as $model ) {
		if ( ! is_array( $model ) ) {
			continue;
		}

		$price = isset( $model['base_price'] ) ? (int) $model['base_price'] : 0;

		if ( null === $min || $price < $min ) {
			$min = $price;
		}
	}

	return null === $min ? 0 : $min;
}

/**
 * Shopper-facing message for a normalize() error code.
 *
 * @param string $code Error code.
 * @return string
 */
function bashaer_swing_chair_error_message( $code ) {
	switch ( $code ) {
		case 'model':
			return __( 'Choose a swing chair model.', 'bashaer' );
		case 'wicker':
			return __( 'Choose a basket finish from the list.', 'bashaer' );
		case 'cushion':
			return __( 'Choose a cushion color from the list.', 'bashaer' );
		case 'frame':
			return __( 'The frame is only available in black or white.', 'bashaer' );
		default:
			return __( 'Choose a model and colors before adding this chair to the cart.', 'bashaer' );
	}
}

/**
 * Posted customizer fields. Empty when the form did not include them.
 *
 * @return array<string, string>
 */
function bashaer_swing_chair_request_input() {
	$keys  = array(
		'bashaer_swing_model',
		'bashaer_swing_wicker',
		'bashaer_swing_wicker_hex',
		'bashaer_swing_cushion',
		'bashaer_swing_cushion_hex',
		'bashaer_swing_frame',
	);
	$input = array();

	foreach ( $keys as $key ) {
		if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the add-to-cart nonce before this runs.
			continue;
		}

		$value = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( is_string( $value ) ) {
			$input[ $key ] = $value;
		}
	}

	return $input;
}

/**
 * Reject a swing chair that does not carry an allowed selection.
 *
 * Other products are ignored, so a normal add to cart is unchanged.
 *
 * @param bool  $passed     Whether WooCommerce already accepted the add.
 * @param int   $product_id Product id.
 * @param mixed $quantity   Quantity.
 * @return bool
 */
function bashaer_swing_validate_add_to_cart( $passed, $product_id, $quantity ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( ! $passed ) {
		return $passed;
	}

	$product = wc_get_product( (int) $product_id );

	if ( ! bashaer_swing_product_is_customizable( $product ) ) {
		return $passed;
	}

	$result = bashaer_swing_chair_normalize( bashaer_swing_chair_request_input(), bashaer_swing_chair_catalog() );

	if ( empty( $result['ok'] ) ) {
		wc_add_notice( bashaer_swing_chair_error_message( isset( $result['error'] ) ? (string) $result['error'] : '' ), 'error' );
		return false;
	}

	return $passed;
}
add_filter( 'woocommerce_add_to_cart_validation', 'bashaer_swing_validate_add_to_cart', 20, 3 );

/**
 * Store the selection on the cart line.
 *
 * WooCommerce hashes this array into the line id, so two chairs that differ
 * only by color stay on separate lines, and two identical chairs merge.
 *
 * @param array $cart_item_data Cart item data.
 * @param int   $product_id     Product id.
 * @return array
 */
function bashaer_swing_add_cart_item_data( $cart_item_data, $product_id ) {
	$product = wc_get_product( (int) $product_id );

	if ( ! bashaer_swing_product_is_customizable( $product ) ) {
		return $cart_item_data;
	}

	$result = bashaer_swing_chair_normalize( bashaer_swing_chair_request_input(), bashaer_swing_chair_catalog() );

	if ( empty( $result['ok'] ) || empty( $result['selection'] ) ) {
		return $cart_item_data;
	}

	$cart_item_data['bashaer_swing'] = $result['selection'];

	return $cart_item_data;
}
add_filter( 'woocommerce_add_cart_item_data', 'bashaer_swing_add_cart_item_data', 10, 2 );

/**
 * Charge the snapshotted model price, plus any option extras.
 *
 * @param WC_Cart $cart Cart.
 */
function bashaer_swing_set_cart_prices( $cart ) {
	if ( ! $cart instanceof WC_Cart ) {
		return;
	}

	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}

	foreach ( $cart->get_cart() as $item ) {
		if ( ! isset( $item['bashaer_swing']['price'] ) || ! is_numeric( $item['bashaer_swing']['price'] ) || empty( $item['data'] ) || ! $item['data'] instanceof WC_Product ) {
			continue;
		}

		$item['data']->set_price( (float) $item['bashaer_swing']['price'] );
	}
}
add_action( 'woocommerce_before_calculate_totals', 'bashaer_swing_set_cart_prices', 20 );

/**
 * A color dot plus the color name. Hex is plain text so emails keep it.
 *
 * @param string $name Color name.
 * @param string $hex  #RRGGBB.
 * @return array{key: string, value: string, display: string}|null
 */
function bashaer_swing_color_row( $key, $name, $hex ) {
	$hex = bashaer_swing_chair_hex( $hex );

	if ( '' === $hex ) {
		return null;
	}

	$plain = $name . ' (' . $hex . ')';
	$dot   = '<span style="display:inline-block;width:12px;height:12px;margin-right:6px;background-color:' . esc_attr( $hex ) . ';vertical-align:middle;"></span>';

	return array(
		'key'     => $key,
		'value'   => $plain,
		'display' => $dot . esc_html( $name ),
	);
}

/**
 * Model and colors under the product name in the cart and at checkout.
 *
 * @param array $data Item data.
 * @param array $item Cart item.
 * @return array
 */
function bashaer_swing_cart_item_data( $data, $item ) {
	if ( empty( $item['bashaer_swing'] ) || ! is_array( $item['bashaer_swing'] ) ) {
		return $data;
	}

	$selection = $item['bashaer_swing'];
	$model     = isset( $selection['model_name'] ) ? (string) $selection['model_name'] : '';
	$size      = isset( $selection['size'] ) ? (string) $selection['size'] : '';

	if ( '' !== $size ) {
		$model .= ' (' . $size . ')';
	}

	if ( '' !== $model ) {
		$data[] = array(
			'key'   => __( 'Model', 'bashaer' ),
			'value' => $model,
		);
	}

	$rows = array(
		bashaer_swing_color_row( __( 'Frame Color', 'bashaer' ), isset( $selection['frame_name'] ) ? (string) $selection['frame_name'] : '', isset( $selection['frame_hex'] ) ? (string) $selection['frame_hex'] : '' ),
		bashaer_swing_color_row( __( 'PE Resin Wicker Color', 'bashaer' ), isset( $selection['wicker_name'] ) ? (string) $selection['wicker_name'] : '', isset( $selection['wicker_hex'] ) ? (string) $selection['wicker_hex'] : '' ),
		bashaer_swing_color_row( __( 'Cushion Color', 'bashaer' ), isset( $selection['cushion_name'] ) ? (string) $selection['cushion_name'] : '', isset( $selection['cushion_hex'] ) ? (string) $selection['cushion_hex'] : '' ),
	);

	foreach ( $rows as $row ) {
		if ( is_array( $row ) ) {
			$data[] = $row;
		}
	}

	return $data;
}
add_filter( 'woocommerce_get_item_data', 'bashaer_swing_cart_item_data', 10, 2 );

/**
 * Small chair mark in the colors that were chosen.
 *
 * Inline styles only, so the cart, the admin order screen and the order
 * email can all show it. Email markup is passed through wp_kses_post.
 *
 * @param array $selection Normalized selection.
 * @return string
 */
function bashaer_swing_chair_thumb_html( $selection ) {
	if ( ! is_array( $selection ) ) {
		return '';
	}

	$wicker  = bashaer_swing_chair_hex( isset( $selection['wicker_hex'] ) ? $selection['wicker_hex'] : '' );
	$cushion = bashaer_swing_chair_hex( isset( $selection['cushion_hex'] ) ? $selection['cushion_hex'] : '' );
	$frame   = bashaer_swing_chair_hex( isset( $selection['frame_hex'] ) ? $selection['frame_hex'] : '' );

	if ( '' === $wicker || '' === $cushion || '' === $frame ) {
		return '';
	}

	$label = sprintf(
		/* translators: 1: model name, 2: wicker color, 3: cushion color, 4: frame color. */
		__( '%1$s, %2$s wicker, %3$s cushion, %4$s frame', 'bashaer' ),
		isset( $selection['model_name'] ) ? (string) $selection['model_name'] : '',
		isset( $selection['wicker_name'] ) ? (string) $selection['wicker_name'] : '',
		isset( $selection['cushion_name'] ) ? (string) $selection['cushion_name'] : '',
		isset( $selection['frame_name'] ) ? (string) $selection['frame_name'] : ''
	);

	return '<span title="' . esc_attr( $label ) . '" style="display:inline-block;width:64px;height:80px;background-color:#F6F5F3;border:1px solid #E4E4E4;vertical-align:middle;">'
		. '<span style="display:block;width:44px;height:54px;margin:12px auto 0;background-color:' . esc_attr( $wicker ) . ';border:3px solid ' . esc_attr( $frame ) . ';">'
		. '<span style="display:block;width:26px;height:12px;margin:32px auto 0;background-color:' . esc_attr( $cushion ) . ';"></span>'
		. '</span></span>';
}

/**
 * SVG data URI for the mini cart image.
 *
 * @param array $selection Normalized selection.
 * @return string
 */
function bashaer_swing_chair_preview_data_uri( $selection ) {
	if ( ! is_array( $selection ) ) {
		return '';
	}

	$wicker  = bashaer_swing_chair_hex( isset( $selection['wicker_hex'] ) ? $selection['wicker_hex'] : '' );
	$cushion = bashaer_swing_chair_hex( isset( $selection['cushion_hex'] ) ? $selection['cushion_hex'] : '' );
	$frame   = bashaer_swing_chair_hex( isset( $selection['frame_hex'] ) ? $selection['frame_hex'] : '' );

	if ( '' === $wicker || '' === $cushion || '' === $frame ) {
		return '';
	}

	$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="72" height="90" viewBox="0 0 72 90">'
		. '<rect width="72" height="90" fill="#F6F5F3"/>'
		. '<path d="M16 86 L36 16 L56 86" fill="none" stroke="' . $frame . '" stroke-width="3"/>'
		. '<ellipse cx="36" cy="52" rx="18" ry="24" fill="' . $wicker . '"/>'
		. '<ellipse cx="36" cy="62" rx="11" ry="7" fill="' . $cushion . '"/>'
		. '</svg>';

	return 'data:image/svg+xml,' . rawurlencode( $svg );
}

/**
 * Replace the catalog photo in the cart with the color preview.
 *
 * @param string $image     Thumbnail HTML.
 * @param array  $cart_item Cart item.
 * @return string
 */
function bashaer_swing_cart_thumbnail( $image, $cart_item ) {
	if ( empty( $cart_item['bashaer_swing'] ) ) {
		return $image;
	}

	$thumb = bashaer_swing_chair_thumb_html( $cart_item['bashaer_swing'] );

	return '' !== $thumb ? $thumb : $image;
}
add_filter( 'woocommerce_cart_item_thumbnail', 'bashaer_swing_cart_thumbnail', 10, 2 );

/**
 * Copy the selection onto the order line.
 *
 * Visible meta is what the thank-you page, the email and the admin order
 * screen already print. The underscore key keeps the snapshot for the
 * thumbnail and for Order again.
 *
 * @param WC_Order_Item_Product $item          Order item.
 * @param string                $cart_item_key Cart key.
 * @param array                 $values        Cart values.
 */
function bashaer_swing_checkout_line_item( $item, $cart_item_key, $values ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( empty( $values['bashaer_swing'] ) || ! is_array( $values['bashaer_swing'] ) || ! $item instanceof WC_Order_Item ) {
		return;
	}

	$selection = $values['bashaer_swing'];
	$model     = isset( $selection['model_name'] ) ? (string) $selection['model_name'] : '';
	$size      = isset( $selection['size'] ) ? (string) $selection['size'] : '';

	if ( '' !== $size ) {
		$model .= ' (' . $size . ')';
	}

	$item->add_meta_data( __( 'Model', 'bashaer' ), $model, true );
	$item->add_meta_data(
		__( 'Frame Color', 'bashaer' ),
		( isset( $selection['frame_name'] ) ? (string) $selection['frame_name'] : '' ) . ' (' . ( isset( $selection['frame_hex'] ) ? (string) $selection['frame_hex'] : '' ) . ')',
		true
	);
	$item->add_meta_data(
		__( 'PE Resin Wicker Color', 'bashaer' ),
		( isset( $selection['wicker_name'] ) ? (string) $selection['wicker_name'] : '' ) . ' (' . ( isset( $selection['wicker_hex'] ) ? (string) $selection['wicker_hex'] : '' ) . ')',
		true
	);
	$item->add_meta_data(
		__( 'Cushion Color', 'bashaer' ),
		( isset( $selection['cushion_name'] ) ? (string) $selection['cushion_name'] : '' ) . ' (' . ( isset( $selection['cushion_hex'] ) ? (string) $selection['cushion_hex'] : '' ) . ')',
		true
	);
	$item->add_meta_data( '_bashaer_swing', $selection, true );
}
add_action( 'woocommerce_checkout_create_order_line_item', 'bashaer_swing_checkout_line_item', 10, 3 );

/**
 * Read a stored selection off an order item.
 *
 * @param mixed $item Order item.
 * @return array
 */
function bashaer_swing_order_item_selection( $item ) {
	if ( ! $item instanceof WC_Order_Item ) {
		return array();
	}

	$stored = $item->get_meta( '_bashaer_swing', true );

	return is_array( $stored ) ? $stored : array();
}

/**
 * Preview on the admin order line.
 *
 * @param string                $image   Thumbnail HTML.
 * @param int                   $item_id Item id.
 * @param WC_Order_Item_Product $item    Order item.
 * @return string
 */
function bashaer_swing_admin_thumbnail( $image, $item_id, $item ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	$thumb = bashaer_swing_chair_thumb_html( bashaer_swing_order_item_selection( $item ) );

	return '' !== $thumb ? $thumb : $image;
}
add_filter( 'woocommerce_admin_order_item_thumbnail', 'bashaer_swing_admin_thumbnail', 10, 3 );

/**
 * Preview in the order email.
 *
 * @param string        $image Thumbnail HTML.
 * @param WC_Order_Item $item  Order item.
 * @return string
 */
function bashaer_swing_email_thumbnail( $image, $item ) {
	$thumb = bashaer_swing_chair_thumb_html( bashaer_swing_order_item_selection( $item ) );

	return '' !== $thumb ? $thumb : $image;
}
add_filter( 'woocommerce_order_item_thumbnail', 'bashaer_swing_email_thumbnail', 10, 2 );

/**
 * Put the same chair back in the cart from Order again.
 *
 * @param array                 $cart_item_data Cart item data.
 * @param WC_Order_Item_Product $item           Order item.
 * @return array
 */
function bashaer_swing_order_again( $cart_item_data, $item ) {
	$stored = bashaer_swing_order_item_selection( $item );

	if ( isset( $stored['model'], $stored['price'] ) ) {
		$cart_item_data['bashaer_swing'] = $stored;
	}

	return $cart_item_data;
}
add_filter( 'woocommerce_order_again_cart_item_data', 'bashaer_swing_order_again', 10, 2 );

/**
 * Catalog price reads "From Rs …" using the cheapest model.
 *
 * The cart and checkout keep the price stored on the line.
 *
 * @param string     $html    Price HTML.
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_swing_price_html( $html, $product ) {
	if ( is_admin() || ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) ) {
		return $html;
	}

	if ( ! bashaer_swing_product_is_customizable( $product ) ) {
		return $html;
	}

	$start = bashaer_swing_starting_price();

	if ( $start < 1 ) {
		return $html;
	}

	return sprintf(
		/* translators: %s: formatted starting price. */
		__( 'From %s', 'bashaer' ),
		wc_price( $start )
	);
}
add_filter( 'woocommerce_get_price_html', 'bashaer_swing_price_html', 20, 2 );
