<?php
/**
 * Cart, checkout, order and thumbnail handling for a sofa colour.
 *
 * @package Bashaer_Sofa
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_add_to_cart_validation', 'bashaer_sofa_validate_add_to_cart', 20, 3 );
add_filter( 'woocommerce_add_cart_item_data', 'bashaer_sofa_add_cart_item_data', 10, 2 );
add_filter( 'woocommerce_get_item_data', 'bashaer_sofa_cart_item_data', 10, 2 );
add_filter( 'woocommerce_cart_item_thumbnail', 'bashaer_sofa_cart_thumbnail', 10, 2 );
add_action( 'woocommerce_checkout_create_order_line_item', 'bashaer_sofa_checkout_line_item', 10, 3 );
add_filter( 'woocommerce_admin_order_item_thumbnail', 'bashaer_sofa_admin_thumbnail', 10, 3 );
add_filter( 'woocommerce_order_item_thumbnail', 'bashaer_sofa_email_thumbnail', 10, 2 );
add_filter( 'woocommerce_order_again_cart_item_data', 'bashaer_sofa_order_again', 10, 2 );
add_filter( 'woocommerce_hidden_order_itemmeta', 'bashaer_sofa_hide_snapshot_meta' );
add_filter( 'bashaer/mini_cart_item', 'bashaer_sofa_mini_cart_item', 10, 2 );

/**
 * Whether this request is WooCommerce's Order again flow.
 *
 * @return bool
 */
function bashaer_sofa_is_order_again() {
	if ( ! isset( $_GET['order_again'], $_GET['_wpnonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return false;
	}

	$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	return (bool) wp_verify_nonce( $nonce, 'woocommerce-order_again' );
}

/**
 * Posted colour fields.
 *
 * @return array<string, string>
 */
function bashaer_sofa_request_input() {
	$keys  = array( 'bsc_selected_color_name', 'bsc_selected_color_hex', 'bsc_color_name', 'bsc_color_hex', 'bsc_cushion_name', 'bsc_cushion_hex', 'bsc_view', 'bsc_frame', 'bsc_nonce' );
	$input = array();

	foreach ( $keys as $key ) {
		if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in bashaer_sofa_normalize_request.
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
 * custom_sofa_color is "sofaId|Colour name|#RRGGBB".
 * Original Off-White has an empty hex and skips the tint.
 *
 * @param string $raw Posted value.
 * @return array{sofa_id: string, color_name: string, color_hex: string}|null
 */
function bashaer_sofa_parse_custom_sofa_color( $raw ) {
	$parts = explode( '|', str_replace( array( "\r", "\n" ), '', (string) $raw ) );

	if ( count( $parts ) < 3 ) {
		return null;
	}

	$sofa_id = (string) absint( $parts[0] );
	$name    = sanitize_text_field( $parts[1] );
	$hex     = bashaer_sofa_hex( $parts[2] );

	if ( ! bashaer_sofa_fabric_id_allowed( $sofa_id ) || '' === $name || bashaer_sofa_strlen( $name ) > 40 ) {
		return null;
	}

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		if ( $swatch['name'] !== $name ) {
			continue;
		}

		if ( ! empty( $swatch['original'] ) ) {
			return array(
				'sofa_id'    => $sofa_id,
				'color_name' => $swatch['name'],
				'color_hex'  => '',
			);
		}

		return array(
			'sofa_id'    => $sofa_id,
			'color_name' => $swatch['name'],
			'color_hex'  => $swatch['hex'],
		);
	}

	if ( '' === $hex ) {
		return null;
	}

	return array(
		'sofa_id'    => $sofa_id,
		'color_name' => bashaer_sofa_string( 'custom' ),
		'color_hex'  => $hex,
	);
}

/**
 * Turn a post into a selection, or an error code.
 *
 * @param WC_Product $product Product.
 * @return array{ok: bool, error?: string, selection?: array<string, mixed>}
 */
function bashaer_sofa_normalize_request( $product ) {
	$input = bashaer_sofa_request_input();
	$nonce = isset( $input['bsc_nonce'] ) ? $input['bsc_nonce'] : '';

	if ( ! wp_verify_nonce( $nonce, 'bashaer_sofa_add_to_cart' ) ) {
		return array(
			'ok'    => false,
			'error' => 'nonce',
		);
	}

	$custom_raw = isset( $_POST['custom_sofa_color'] ) ? wp_unslash( $_POST['custom_sofa_color'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked above.
	$parsed     = is_string( $custom_raw ) ? bashaer_sofa_parse_custom_sofa_color( $custom_raw ) : null;

	if ( is_array( $parsed ) ) {
		$model = bashaer_sofa_model_for_product( $product );

		if ( ! is_array( $model ) ) {
			return array(
				'ok'    => false,
				'error' => 'model',
			);
		}

		return array(
			'ok'        => true,
			'selection' => array(
				'slug'         => $model['slug'],
				'model_name'   => $product->get_name(),
				'sofa_id'      => $parsed['sofa_id'],
				'color_name'   => $parsed['color_name'],
				'color_hex'    => $parsed['color_hex'],
				'cushion_name' => '',
				'cushion_hex'  => '',
				'view'         => '',
				'frame'        => '',
				'frame_name'   => '',
				'lift'         => 0.0,
			),
		);
	}

	$name = '';

	if ( isset( $input['bsc_selected_color_name'] ) ) {
		$name = sanitize_text_field( $input['bsc_selected_color_name'] );
	} elseif ( isset( $input['bsc_color_name'] ) ) {
		$name = sanitize_text_field( $input['bsc_color_name'] );
	}

	if ( bashaer_sofa_strlen( $name ) > 40 ) {
		return array(
			'ok'    => false,
			'error' => 'name',
		);
	}

	$posted_hex = '';

	if ( isset( $input['bsc_selected_color_hex'] ) ) {
		$posted_hex = $input['bsc_selected_color_hex'];
	} elseif ( isset( $input['bsc_color_hex'] ) ) {
		$posted_hex = $input['bsc_color_hex'];
	}

	$hex = bashaer_sofa_hex( $posted_hex );

	if ( '' === $hex ) {
		return array(
			'ok'    => false,
			'error' => 'hex',
		);
	}

	$model = bashaer_sofa_model_for_product( $product );

	if ( ! is_array( $model ) ) {
		return array(
			'ok'    => false,
			'error' => 'model',
		);
	}

	$view  = isset( $input['bsc_view'] ) ? sanitize_key( $input['bsc_view'] ) : '';
	$views = array();

	foreach ( $model['views'] as $candidate ) {
		$views[] = $candidate['id'];
	}

	if ( ! in_array( $view, $views, true ) ) {
		$view = $views[0];
	}

	$frame           = '';
	$frame_name      = '';
	$front           = null;
	$posted_frame_hex = function_exists( 'bsc_v2_normalize_hex' ) && isset( $input['bsc_frame'] ) ? bsc_v2_normalize_hex( $input['bsc_frame'] ) : '';
	$swing_product   = function_exists( 'bsc_v2_is_swing_product' ) && bsc_v2_is_swing_product( $product );

	foreach ( $model['views'] as $candidate ) {
		if ( isset( $candidate['id'] ) && 'front' === $candidate['id'] ) {
			$front = $candidate;
			break;
		}
	}

	if ( '' !== $posted_frame_hex && function_exists( 'bsc_v2_label_for' ) ) {
		$frame_name = bsc_v2_label_for( 'frame', $posted_frame_hex ) . ' (' . $posted_frame_hex . ')';
		$want       = function_exists( 'bsc_v2_luminance' ) && bsc_v2_luminance( $posted_frame_hex ) >= 195 ? 'white' : 'black';

		if ( is_array( $front ) && ! empty( $front['frames'] ) && is_array( $front['frames'] ) ) {
			foreach ( $front['frames'] as $option ) {
				if ( is_array( $option ) && isset( $option['id'] ) && $option['id'] === $want ) {
					$frame = $want;
					break;
				}
			}
		}
	} elseif ( is_array( $front ) && ! empty( $front['frames'] ) && is_array( $front['frames'] ) ) {
		$posted = isset( $input['bsc_frame'] ) ? sanitize_key( $input['bsc_frame'] ) : 'black';

		foreach ( $front['frames'] as $option ) {
			if ( is_array( $option ) && isset( $option['id'] ) && $option['id'] === $posted ) {
				$frame      = (string) $option['id'];
				$frame_name = isset( $option['label'] ) ? (string) $option['label'] : $frame;
				break;
			}
		}

		if ( '' === $frame ) {
			$frame      = 'black';
			$frame_name = bashaer_sofa_string( 'frame_black' );
		}
	}

	$cushion_name = '';
	$cushion_hex  = '';
	$has_cushion  = $swing_product || ( is_array( $front ) && ! empty( $front['cushion'] ) );

	if ( ! $has_cushion && is_array( $front ) && ! empty( $front['frames'] ) && is_array( $front['frames'] ) ) {
		foreach ( $front['frames'] as $option ) {
			if ( is_array( $option ) && ! empty( $option['cushion'] ) ) {
				$has_cushion = true;
				break;
			}
		}
	}

	if ( $has_cushion ) {
		$posted_cushion = isset( $input['bsc_cushion_hex'] ) ? (string) $input['bsc_cushion_hex'] : '';
		$cushion        = '' === $posted_cushion ? null : bashaer_sofa_resolve_color( $posted_cushion, $product );

		if ( is_array( $cushion ) ) {
			$cushion_known = function_exists( 'bsc_v2_preset_name' ) ? bsc_v2_preset_name( 'cushion', $cushion['hex'] ) : '';
			$cushion_name  = '' !== $cushion_known ? $cushion_known : $cushion['name'];
			$cushion_hex   = $cushion['hex'];
		}
	}

	$swatch  = bashaer_sofa_swatch_by_hex( $hex );
	$v2_name = function_exists( 'bsc_v2_preset_name' ) ? bsc_v2_preset_name( $swing_product ? 'wicker' : 'color', $hex ) : '';
	$lift    = is_array( $swatch ) ? (float) $swatch['lift'] : bashaer_sofa_lift_for_hex( $hex );

	if ( $swing_product && '' !== $v2_name ) {
		$color_name = $v2_name;
	} elseif ( is_array( $swatch ) ) {
		$color_name = $swatch['name'];
	} elseif ( '' !== $v2_name ) {
		$color_name = $v2_name;
	} else {
		$color_name = bashaer_sofa_string( 'custom' );
	}

	if ( $has_cushion && '' === $cushion_hex ) {
		$cushion_name = $color_name;
		$cushion_hex  = $hex;
	}

	return array(
		'ok'        => true,
		'selection' => array(
			'slug'          => $model['slug'],
			'model_name'    => $product->get_name(),
			'color_name'    => $color_name,
			'color_hex'     => $hex,
			'cushion_name'  => $cushion_name,
			'cushion_hex'   => $cushion_hex,
			'view'          => $view,
			'frame'         => $frame,
			'frame_name'    => $frame_name,
			'lift'          => $lift,
		),
	);
}

/**
 * Reject a sofa add that does not carry a valid colour.
 *
 * @param bool  $passed     Current result.
 * @param int   $product_id Product id.
 * @param mixed $quantity   Quantity.
 * @return bool
 */
function bashaer_sofa_validate_add_to_cart( $passed, $product_id, $quantity ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( ! $passed || bashaer_sofa_is_order_again() ) {
		return $passed;
	}

	$product = wc_get_product( (int) $product_id );

	if ( ! bashaer_sofa_is_product( $product ) ) {
		return $passed;
	}

	$result = bashaer_sofa_normalize_request( $product );

	if ( empty( $result['ok'] ) ) {
		wc_add_notice( bashaer_sofa_string( 'bad_colour' ), 'error' );
		return false;
	}

	return $passed;
}

/**
 * Store the colour on the cart line. WooCommerce hashes this into the line id.
 *
 * @param array $cart_item_data Cart item data.
 * @param int   $product_id     Product id.
 * @return array
 */
function bashaer_sofa_add_cart_item_data( $cart_item_data, $product_id ) {
	$product = wc_get_product( (int) $product_id );

	if ( ! bashaer_sofa_is_product( $product ) || ! empty( $cart_item_data['bsc'] ) ) {
		return $cart_item_data;
	}

	$result = bashaer_sofa_normalize_request( $product );

	if ( ! empty( $result['ok'] ) && ! empty( $result['selection'] ) ) {
		$cart_item_data['bsc'] = $result['selection'];
	}

	return $cart_item_data;
}

/**
 * Cart label for the main cloth. Wicker only when that product is rattan.
 *
 * @param array<string, mixed> $selection Selection.
 * @return string
 */
function bashaer_sofa_body_label( $selection ) {
	$slug    = isset( $selection['slug'] ) ? sanitize_title( (string) $selection['slug'] ) : '';
	$post    = '' !== $slug ? get_page_by_path( $slug, OBJECT, 'product' ) : null;
	$product = $post instanceof WP_Post ? wc_get_product( $post ) : null;
	$cushion = isset( $selection['cushion_name'] ) ? (string) $selection['cushion_name'] : '';

	if ( '' !== $cushion && 'wicker-rattan' === bashaer_sofa_material( $product ) ) {
		return bashaer_sofa_string( 'wicker' );
	}

	return bashaer_sofa_string( 'upholstery_colour' );
}

/**
 * "Upholstery: Emerald (#1F5C45)" and "View: front".
 *
 * @param array $data Item data.
 * @param array $item Cart item.
 * @return array
 */
function bashaer_sofa_cart_item_data( $data, $item ) {
	if ( empty( $item['bsc'] ) || ! is_array( $item['bsc'] ) ) {
		return $data;
	}

	$selection = $item['bsc'];
	$hex       = bashaer_sofa_hex( isset( $selection['color_hex'] ) ? $selection['color_hex'] : '' );
	$name      = isset( $selection['color_name'] ) ? (string) $selection['color_name'] : '';
	$view      = isset( $selection['view'] ) ? (string) $selection['view'] : '';
	$sofa_id   = isset( $selection['sofa_id'] ) ? (string) $selection['sofa_id'] : '';

	if ( '' !== $name && ( '' !== $hex || '' !== $sofa_id ) ) {
		$data[] = array(
			'key'   => bashaer_sofa_body_label( $selection ),
			'value' => '' !== $hex ? $name . ' (' . $hex . ')' : $name,
		);
	}

	$cushion_name = isset( $selection['cushion_name'] ) ? (string) $selection['cushion_name'] : '';
	$cushion_hex  = bashaer_sofa_hex( isset( $selection['cushion_hex'] ) ? $selection['cushion_hex'] : '' );

	if ( '' !== $cushion_name && '' !== $cushion_hex ) {
		$data[] = array(
			'key'   => bashaer_sofa_string( 'cushion_colour' ),
			'value' => $cushion_name . ' (' . $cushion_hex . ')',
		);
	}

	if ( '' !== $view ) {
		$data[] = array(
			'key'   => bashaer_sofa_string( 'view_label' ),
			'value' => $view,
		);
	}

	$frame_name = isset( $selection['frame_name'] ) ? (string) $selection['frame_name'] : '';

	if ( '' !== $frame_name ) {
		$data[] = array(
			'key'   => bashaer_sofa_string( 'frame' ),
			'value' => $frame_name,
		);
	}

	return $data;
}

/**
 * Read a stored selection off an order item or cart line.
 *
 * @param mixed $source Order item or selection array.
 * @return array<string, mixed>
 */
function bashaer_sofa_selection_from( $source ) {
	if ( $source instanceof WC_Order_Item ) {
		$stored = $source->get_meta( '_bsc', true );

		return is_array( $stored ) ? $stored : array();
	}

	return is_array( $source ) ? $source : array();
}

/**
 * Small tinted preview using the same mask technique as the product stage.
 *
 * @param array $selection Selection.
 * @param int   $size      Pixel size.
 * @return string
 */
function bashaer_sofa_preview_html( $selection, $size = 72 ) {
	$selection = bashaer_sofa_selection_from( $selection );
	$slug      = isset( $selection['slug'] ) ? sanitize_title( (string) $selection['slug'] ) : '';
	$view      = isset( $selection['view'] ) ? sanitize_key( (string) $selection['view'] ) : 'front';
	$hex       = bashaer_sofa_hex( isset( $selection['color_hex'] ) ? $selection['color_hex'] : '' );
	$post      = '' !== $slug ? get_page_by_path( $slug, OBJECT, 'product' ) : null;
	$product   = $post instanceof WP_Post ? wc_get_product( $post ) : null;
	$model     = $product instanceof WC_Product ? bashaer_sofa_model_for_product( $product ) : bashaer_sofa_model( $slug );

	if ( ! is_array( $model ) ) {
		return '';
	}

	if ( ! empty( $model['sofaId'] ) && ! empty( $model['views'][0]['base'] ) ) {
		$alt = bashaer_sofa_alt_text(
			isset( $selection['model_name'] ) ? (string) $selection['model_name'] : $model['name'],
			isset( $selection['color_name'] ) ? (string) $selection['color_name'] : $model['name']
		);

		return '<img class="skip-lazy" data-no-lazy="1" src="' . esc_url( $model['views'][0]['base'] ) . '" alt="' . esc_attr( $alt ) . '" width="' . (int) $size . '" height="' . (int) $size . '" style="width:' . (int) $size . 'px;height:' . (int) $size . 'px;object-fit:contain;background:#fff;">';
	}

	if ( '' === $hex ) {
		return '';
	}

	$chosen = $model['views'][0];

	foreach ( $model['views'] as $candidate ) {
		if ( $candidate['id'] === $view ) {
			$chosen = $candidate;
			break;
		}
	}

	$frame_id = isset( $selection['frame'] ) ? (string) $selection['frame'] : '';

	if ( '' !== $frame_id && ! empty( $chosen['frames'] ) && is_array( $chosen['frames'] ) ) {
		foreach ( $chosen['frames'] as $frame ) {
			if ( is_array( $frame ) && isset( $frame['id'] ) && $frame['id'] === $frame_id ) {
				$chosen['base'] = $frame['base'];
				$chosen['mask'] = $frame['mask'];
				break;
			}
		}
	}

	$alt = bashaer_sofa_alt_text(
		isset( $selection['model_name'] ) ? (string) $selection['model_name'] : $model['name'],
		isset( $selection['color_name'] ) ? (string) $selection['color_name'] : $hex
	);
	$render = '';

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		if ( $swatch['hex'] === $hex && ! empty( $swatch['render'] ) ) {
			$render = (string) $swatch['render'];
			break;
		}
	}

	$paint   = '' !== $render ? $render : $hex;
	$opacity = '0.92';

	if ( function_exists( 'bashaer_material_grade' ) ) {
		$grade   = bashaer_material_grade( bashaer_sofa_material( $product ), $hex, $render );
		$paint   = $grade['render'];
		$opacity = (string) $grade['color'];
	}

	$html  = '<span class="bsc-cart-preview" style="position:relative;display:inline-block;width:' . (int) $size . 'px;height:' . (int) $size . 'px;isolation:isolate;vertical-align:middle;background:#F6F5F3;">';
	$html .= '<img class="skip-lazy" data-no-lazy="1" crossorigin="anonymous" src="' . esc_url( $chosen['base'] ) . '" alt="' . esc_attr( $alt ) . '" width="' . (int) $size . '" height="' . (int) $size . '" style="width:100%;height:100%;object-fit:contain;display:block;">';

	if ( ! empty( $chosen['mask'] ) ) {
		$mask = 'url(' . esc_url( $chosen['mask'] ) . ')';
		$tint = 'position:absolute;inset:0;background:' . esc_attr( $paint ) . ';mix-blend-mode:color;opacity:' . esc_attr( $opacity ) . ';-webkit-mask-image:' . $mask . ';mask-image:' . $mask . ';-webkit-mask-size:contain;mask-size:contain;-webkit-mask-repeat:no-repeat;mask-repeat:no-repeat;-webkit-mask-position:center;mask-position:center;-webkit-mask-source-type:alpha;mask-mode:alpha;';
		$html .= '<span style="' . esc_attr( $tint ) . '"></span>';
	}

	$html .= '</span>';

	return $html;
}

/**
 * Cart thumbnail.
 *
 * @param string $image     Thumbnail HTML.
 * @param array  $cart_item Cart item.
 * @return string
 */
function bashaer_sofa_cart_thumbnail( $image, $cart_item ) {
	if ( empty( $cart_item['bsc'] ) ) {
		return $image;
	}

	$thumb = bashaer_sofa_preview_html( $cart_item['bsc'] );

	return '' !== $thumb ? $thumb : $image;
}

/**
 * Copy the selection onto the order line.
 *
 * @param WC_Order_Item_Product $item          Order item.
 * @param string                $cart_item_key Cart key.
 * @param array                 $values        Cart values.
 */
function bashaer_sofa_checkout_line_item( $item, $cart_item_key, $values ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( empty( $values['bsc'] ) || ! is_array( $values['bsc'] ) || ! $item instanceof WC_Order_Item ) {
		return;
	}

	$selection = $values['bsc'];
	$name      = isset( $selection['color_name'] ) ? (string) $selection['color_name'] : '';
	$hex       = bashaer_sofa_hex( isset( $selection['color_hex'] ) ? $selection['color_hex'] : '' );
	$view      = isset( $selection['view'] ) ? (string) $selection['view'] : '';
	$label     = '' !== $hex ? $name . ' (' . $hex . ')' : $name;

	$cushion_name = isset( $selection['cushion_name'] ) ? (string) $selection['cushion_name'] : '';
	$cushion_hex  = isset( $selection['cushion_hex'] ) ? (string) $selection['cushion_hex'] : '';
	$item->add_meta_data( bashaer_sofa_body_label( $selection ), $label, true );

	if ( '' !== $cushion_name && '' !== $cushion_hex ) {
		$item->add_meta_data( bashaer_sofa_string( 'cushion_colour' ), $cushion_name . ' (' . $cushion_hex . ')', true );
	}

	if ( '' !== $view ) {
		$item->add_meta_data( bashaer_sofa_string( 'view_label' ), $view, true );
	}

	$frame_name = isset( $selection['frame_name'] ) ? (string) $selection['frame_name'] : '';

	if ( '' !== $frame_name ) {
		$item->add_meta_data( bashaer_sofa_string( 'frame' ), $frame_name, true );
	}
	$item->add_meta_data( '_bsc', $selection, true );
}

/**
 * Admin order thumbnail.
 *
 * @param string                $image   Thumbnail HTML.
 * @param int                   $item_id Item id.
 * @param WC_Order_Item_Product $item    Order item.
 * @return string
 */
function bashaer_sofa_admin_thumbnail( $image, $item_id, $item ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	$thumb = bashaer_sofa_preview_html( bashaer_sofa_selection_from( $item ) );

	return '' !== $thumb ? $thumb : $image;
}

/**
 * Email thumbnail. Clients that drop mask-image still show the fabric photo.
 *
 * @param string        $image Thumbnail HTML.
 * @param WC_Order_Item $item  Order item.
 * @return string
 */
function bashaer_sofa_email_thumbnail( $image, $item ) {
	$thumb = bashaer_sofa_preview_html( bashaer_sofa_selection_from( $item ) );

	return '' !== $thumb ? $thumb : $image;
}

/**
 * Put the same colour back in the cart from Order again.
 *
 * @param array                 $cart_item_data Cart item data.
 * @param WC_Order_Item_Product $item           Order item.
 * @return array
 */
function bashaer_sofa_order_again( $cart_item_data, $item ) {
	$stored = bashaer_sofa_selection_from( $item );

	if ( isset( $stored['color_hex'], $stored['slug'] ) ) {
		$cart_item_data['bsc'] = $stored;
	}

	return $cart_item_data;
}

/**
 * Keep the snapshot off the order screen.
 *
 * @param string[] $keys Meta keys.
 * @return string[]
 */
function bashaer_sofa_hide_snapshot_meta( $keys ) {
	$keys[] = '_bsc';

	return $keys;
}

/**
 * Mini-cart image and the colour line. The drawer HTML is built over AJAX.
 *
 * @param array $view Item view.
 * @param array $item Cart item.
 * @return array
 */
function bashaer_sofa_mini_cart_item( $view, $item ) {
	if ( empty( $item['bsc'] ) || ! is_array( $item['bsc'] ) || ! is_array( $view ) ) {
		return $view;
	}

	$selection = $item['bsc'];
	$slug      = isset( $selection['slug'] ) ? sanitize_title( (string) $selection['slug'] ) : '';
	$post      = '' !== $slug ? get_page_by_path( $slug, OBJECT, 'product' ) : null;
	$product   = $post instanceof WP_Post ? wc_get_product( $post ) : null;
	$model     = $product instanceof WC_Product ? bashaer_sofa_model_for_product( $product ) : bashaer_sofa_model( $slug );
	$preview   = bashaer_sofa_preview_html( $selection, 72 );

	if ( '' !== $preview ) {
		$view['preview_html'] = $preview;
	}

	if ( is_array( $model ) ) {
		$view['image'] = $product instanceof WC_Product ? bashaer_sofa_product_thumb_url( $product, $model ) : (string) $model['thumb'];
	}

	$name = isset( $selection['color_name'] ) ? (string) $selection['color_name'] : '';
	$hex  = isset( $selection['color_hex'] ) ? (string) $selection['color_hex'] : '';
	$cushion_name = isset( $selection['cushion_name'] ) ? (string) $selection['cushion_name'] : '';
	$cushion_hex  = isset( $selection['cushion_hex'] ) ? (string) $selection['cushion_hex'] : '';
	$view['meta'] = bashaer_sofa_body_label( $selection ) . ': ' . $name . ' (' . $hex . ')';

	if ( '' !== $cushion_name && '' !== $cushion_hex ) {
		$view['meta'] .= ' · ' . bashaer_sofa_string( 'cushion' ) . ': ' . $cushion_name . ' (' . $cushion_hex . ')';
	}

	$frame_name = isset( $selection['frame_name'] ) ? (string) $selection['frame_name'] : '';

	if ( '' !== $frame_name ) {
		$view['meta'] .= ' · ' . bashaer_sofa_string( 'frame' ) . ': ' . $frame_name;
	}

	return $view;
}
