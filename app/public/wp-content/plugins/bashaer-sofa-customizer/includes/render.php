<?php
/**
 * Product-page markup, shortcode and assets.
 *
 * The swing chair page owns the two-column template. Sofas use that same
 * template and replace the gallery with this stage through WooCommerce hooks.
 *
 * @package Bashaer_Sofa
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_post_class', 'bashaer_sofa_post_class', 10, 2 );
add_filter( 'woocommerce_loop_product_link', 'bashaer_sofa_loop_product_link', 10, 2 );
add_filter( 'body_class', 'bashaer_sofa_body_class' );
add_filter( 'woocommerce_get_price_html', 'bashaer_sofa_price_html', 20, 2 );
add_filter( 'woocommerce_product_get_image', 'bashaer_sofa_catalog_image', 10, 2 );
add_action( 'wp', 'bashaer_sofa_prepare_product' );
add_action( 'wp_enqueue_scripts', 'bashaer_sofa_enqueue' );
add_action( 'wp_head', 'bashaer_sofa_preload', 2 );
add_shortcode( 'bashaer_sofa_customizer', 'bashaer_sofa_shortcode' );

/**
 * Colour from the bsc_color query arg, or the first swatch.
 *
 * @param string $raw Query value.
 * @return array{id: string, name: string, hex: string, lift: float, custom: bool}
 */
function bashaer_sofa_resolve_color( $raw, $product = null ) {
	$fallback = bashaer_sofa_product_default_color( $product instanceof WC_Product ? $product : null );

	if ( ! is_array( $fallback ) ) {
		$fallback = bashaer_sofa_first_swatch();
	}

	$token = strtoupper( ltrim( trim( (string) $raw ), '#' ) );

	if ( '' === $token ) {
		return $fallback;
	}

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		if ( $swatch['id'] === sanitize_title( $raw ) || ltrim( $swatch['hex'], '#' ) === $token ) {
			$swatch['custom'] = false;
			return $swatch;
		}
	}

	$custom = bashaer_sofa_color_from_hex( $token );

	return is_array( $custom ) ? $custom : $fallback;
}

/**
 * Colour requested on this page view.
 *
 * @return array{id: string, name: string, hex: string, lift: float, custom: bool}
 */
function bashaer_sofa_requested_color( $product = null ) {
	if ( ! $product instanceof WC_Product ) {
		$product = bashaer_sofa_queried_product();
	}

	$raw = isset( $_GET['bsc_color'] ) ? sanitize_text_field( wp_unslash( $_GET['bsc_color'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display preference, revalidated on add to cart.

	return bashaer_sofa_resolve_color( $raw, $product );
}

/**
 * Cushion colour. Falls back to the wicker colour when the page has no bsc_cushion.
 *
 * @param WC_Product|null $product Product.
 * @return array{id: string, name: string, hex: string, lift: float, custom: bool}
 */
function bashaer_sofa_requested_cushion( $product = null ) {
	$shell = bashaer_sofa_requested_color( $product );
	$raw   = isset( $_GET['bsc_cushion'] ) ? sanitize_text_field( wp_unslash( $_GET['bsc_cushion'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display preference, revalidated on add to cart.

	if ( '' === $raw ) {
		return $shell;
	}

	return bashaer_sofa_resolve_color( $raw, $product );
}

/**
 * View row for a model, honouring bsc_view when it exists.
 *
 * @param array $model Model.
 * @return array<string, mixed>
 */
function bashaer_sofa_requested_view( $model ) {
	$raw = isset( $_GET['bsc_view'] ) ? sanitize_key( wp_unslash( $_GET['bsc_view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display preference.

	foreach ( $model['views'] as $view ) {
		if ( $view['id'] === $raw ) {
			return bashaer_sofa_view_with_frame( $view );
		}
	}

	return bashaer_sofa_view_with_frame( $model['views'][0] );
}

/**
 * Product currently being viewed, including a draft preview.
 *
 * @return WC_Product|null
 */
function bashaer_sofa_queried_product() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return null;
	}

	$id = get_queried_object_id();

	if ( ! $id ) {
		$id = get_the_ID();
	}

	$product = $id ? wc_get_product( $id ) : null;

	return $product instanceof WC_Product ? $product : null;
}

/**
 * Whether the main query is a sofa product.
 *
 * @return bool
 */
function bashaer_sofa_viewing() {
	$product = bashaer_sofa_queried_product();

	if ( ! $product || ! bashaer_sofa_is_product( $product ) ) {
		return false;
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		return true;
	}

	return is_preview() && 'product' === get_post_type( $product->get_id() );
}

/**
 * Mark the product so the layout CSS can find it.
 *
 * @param string[]   $classes Classes.
 * @param WC_Product $product Product.
 * @return string[]
 */
function bashaer_sofa_post_class( $classes, $product ) {
	if ( bashaer_sofa_is_product( $product ) ) {
		$classes[] = 'bsh-has-sofa';
	}

	return $classes;
}

/**
 * Body class for the sticky mobile bar.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function bashaer_sofa_body_class( $classes ) {
	if ( bashaer_sofa_viewing() ) {
		$classes[] = 'bsc-sofa';
	}

	return $classes;
}

/**
 * "Price on request" until a price is saved on the product.
 *
 * @param string     $html    Price HTML.
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_sofa_price_html( $html, $product ) {
	if ( bashaer_sofa_is_product( $product ) && '' === (string) $product->get_price() ) {
		return '<span class="bsc-price-request">' . esc_html( bashaer_sofa_string( 'price_on_request' ) ) . '</span>';
	}

	return $html;
}

/**
 * Card image from thumb.jpg until a featured image is set in wp-admin.
 *
 * @param string     $image   Image HTML.
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_sofa_catalog_image( $image, $product ) {
	if ( ! $product instanceof WC_Product || $product->get_image_id() ) {
		return $image;
	}

	$model = bashaer_sofa_model_for_product( $product );
	$thumb = is_array( $model ) ? bashaer_sofa_product_thumb_url( $product, $model ) : '';

	if ( '' === $thumb ) {
		return $image;
	}

	return '<img src="' . esc_url( $thumb ) . '" alt="' . esc_attr( $product->get_name() ) . '" class="attachment-woocommerce_thumbnail" width="400" height="320" loading="lazy" decoding="async">';
}

/**
 * Swap the gallery for the stage, and skip shoe-only summary hooks.
 */
function bashaer_sofa_prepare_product() {
	if ( ! bashaer_sofa_viewing() ) {
		return;
	}

	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
	remove_action( 'woocommerce_single_product_summary', 'bashaer_product_size_badge', 13 );
	remove_action( 'woocommerce_before_add_to_cart_button', 'bashaer_product_only_one' );
	remove_action( 'woocommerce_after_add_to_cart_button', 'bashaer_product_reassure', 20 );

	add_action( 'woocommerce_before_single_product_summary', 'bashaer_sofa_render_stage', 20 );
	add_action( 'woocommerce_single_product_summary', 'bashaer_sofa_render_models', 6 );
	add_action( 'woocommerce_single_product_summary', 'bashaer_sofa_render_upholstery', 15 );
	add_action( 'woocommerce_before_add_to_cart_button', 'bashaer_sofa_render_fields', 5 );
	add_action( 'woocommerce_after_add_to_cart_button', 'bashaer_sofa_render_whatsapp', 15 );
	add_action( 'woocommerce_single_product_summary', 'bashaer_sofa_render_request_bar', 31 );
}

/**
 * Styles and the customizer script. Scripts are deferred in the footer.
 */
function bashaer_sofa_enqueue() {
	$needed = bashaer_sofa_viewing();

	if ( ! $needed && is_singular() ) {
		$post   = get_post();
		$needed = $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'bashaer_sofa_customizer' );
	}

	if ( ! $needed ) {
		return;
	}

	$css  = 'assets/css/customizer.css';
	$js   = 'assets/js/sofa-customizer.js';
	$deps = array();

	wp_enqueue_style(
		'bashaer-sofa-customizer',
		BASHAER_SOFA_URL . $css,
		array(),
		filemtime( BASHAER_SOFA_DIR . $css ) . '-' . BASHAER_SOFA_VERSION
	);

	wp_enqueue_script(
		'bashaer-sofa-customizer',
		BASHAER_SOFA_URL . $js,
		$deps,
		filemtime( BASHAER_SOFA_DIR . $js ) . '-' . BASHAER_SOFA_VERSION,
		array(
			'in_footer' => true,
		)
	);
}

/**
 * Keep the customizer scripts out of LiteSpeed's defer pass.
 *
 * @param string $tag    Script tag.
 * @param string $handle Handle.
 * @return string
 */
function bashaer_sofa_script_tag( $tag, $handle ) {
	if ( ! in_array( $handle, array( 'bashaer-material-color', 'bashaer-sofa-customizer' ), true ) ) {
		return $tag;
	}

	$tag = str_replace( array( ' defer="defer"', " defer='defer'", ' defer' ), '', $tag );

	if ( false !== strpos( $tag, 'data-no-defer' ) ) {
		return $tag;
	}

	return str_replace( '<script ', '<script data-no-defer="1" data-no-optimize="1" ', $tag );
}
add_filter( 'script_loader_tag', 'bashaer_sofa_script_tag', 20, 2 );

/**
 * Furniture cards and Customize buttons open with ?bsc_color=.
 *
 * @param string     $link    Permalink.
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_sofa_loop_product_link( $link, $product ) {
	if ( ! $product instanceof WC_Product || ! function_exists( 'bashaer_sofa_product_color_url' ) ) {
		return $link;
	}

	return bashaer_sofa_product_color_url( $product );
}

/**
 * Preload the first view of the sofa on this page.
 */
function bashaer_sofa_preload() {
	if ( ! bashaer_sofa_viewing() ) {
		return;
	}

	$product = bashaer_sofa_queried_product();
	$model   = $product ? bashaer_sofa_model_for_product( $product ) : null;

	if ( ! is_array( $model ) ) {
		return;
	}

	$view = bashaer_sofa_requested_view( $model );

	if ( ! is_array( $view ) || empty( $view['base'] ) ) {
		return;
	}

	echo '<link rel="preload" as="image" href="' . esc_url( $view['base'] ) . '" fetchpriority="high" crossorigin="anonymous">' . "\n";

	if ( ! empty( $view['mask'] ) ) {
		echo '<link rel="preload" as="image" href="' . esc_url( $view['mask'] ) . '" crossorigin="anonymous">' . "\n";
	}

	if ( ! empty( $view['shading'] ) ) {
		echo '<link rel="preload" as="image" href="' . esc_url( $view['shading'] ) . '" crossorigin="anonymous">' . "\n";
	}
}

/**
 * Shortcode. On a sofa product the hooks already render the customizer.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function bashaer_sofa_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'slug' => '',
		),
		$atts,
		'bashaer_sofa_customizer'
	);

	$slug = sanitize_title( (string) $atts['slug'] );

	if ( '' === $slug ) {
		if ( bashaer_sofa_viewing() ) {
			return '';
		}

		$product = bashaer_sofa_queried_product();
		$slug    = $product instanceof WC_Product ? $product->get_slug() : '';
	}

	if ( '' === $slug ) {
		$models = bashaer_sofa_models();
		$slug   = isset( $models[0]['slug'] ) ? $models[0]['slug'] : '';
	}

	$model = bashaer_sofa_model( $slug );

	if ( ! is_array( $model ) ) {
		return '';
	}

	ob_start();
	echo '<div class="bsc-shortcode">';
	bashaer_sofa_render_stage_for( $model, 'shortcode-' . $model['slug'] );
	bashaer_sofa_render_models_for( $model, 'shortcode-' . $model['slug'] );
	bashaer_sofa_render_frame_for( $model, 'shortcode-' . $model['slug'] );
	bashaer_sofa_render_upholstery_for( $model, 'shortcode-' . $model['slug'] );
	bashaer_sofa_render_cushion_for( $model, 'shortcode-' . $model['slug'] );
	$post = get_page_by_path( $model['slug'], OBJECT, 'product' );

	if ( $post instanceof WP_Post ) {
		$product = wc_get_product( $post );

		if ( $product instanceof WC_Product ) {
			echo '<p class="bsc-shortcode-link"><a class="bsh-btn" href="' . esc_url( bashaer_sofa_product_url( $product ) ) . '">' . esc_html( $model['name'] ) . '</a></p>';
		}
	}

	echo '</div>';

	return (string) ob_get_clean();
}

/**
 * Stage for the queried sofa.
 */
function bashaer_sofa_render_stage() {
	$product = bashaer_sofa_queried_product();
	$model   = $product ? bashaer_sofa_model_for_product( $product ) : null;

	if ( ! is_array( $model ) || ! $product instanceof WC_Product ) {
		return;
	}

	bashaer_sofa_render_stage_for( $model, 'product-' . $product->get_id(), $product );
}

/**
 * Model cards for the queried sofa.
 */
function bashaer_sofa_render_models() {
	$product = bashaer_sofa_queried_product();
	$model   = $product ? bashaer_sofa_model_for_product( $product ) : null;

	if ( is_array( $model ) && $product instanceof WC_Product ) {
		bashaer_sofa_render_models_for( $model, 'product-' . $product->get_id(), $product );
	}
}

/**
 * Swatches for the queried sofa.
 */
function bashaer_sofa_render_upholstery() {
	$product = bashaer_sofa_queried_product();
	$model   = $product ? bashaer_sofa_model_for_product( $product ) : null;

	if ( is_array( $model ) && $product instanceof WC_Product ) {
		bashaer_sofa_render_frame_for( $model, 'product-' . $product->get_id() );
		bashaer_sofa_render_upholstery_for( $model, 'product-' . $product->get_id(), $product );
		bashaer_sofa_render_cushion_for( $model, 'product-' . $product->get_id(), $product );
	}
}

/**
 * Hidden cart fields. Printed inside the add-to-cart form.
 */
function bashaer_sofa_render_fields() {
	if ( ! bashaer_sofa_viewing() ) {
		return;
	}

	$product = bashaer_sofa_queried_product();
	$model   = $product ? bashaer_sofa_model_for_product( $product ) : null;

	if ( ! is_array( $model ) ) {
		return;
	}

	$color       = bashaer_sofa_requested_color();
	$view        = bashaer_sofa_requested_view( $model );
	$sofa_id     = isset( $model['sofaId'] ) ? (string) $model['sofaId'] : '';

	if ( '' !== $sofa_id ) {
		echo '<input type="hidden" name="custom_sofa_color" value="' . esc_attr( $sofa_id . '|' . $color['name'] . '|' . $color['hex'] ) . '" data-custom-sofa-color>';
	}

	$swing       = function_exists( 'bsc_v2_is_swing_product' ) && bsc_v2_is_swing_product( $product );
	$frame_value = isset( $view['frame'] ) ? (string) $view['frame'] : '';

	if ( $swing ) {
		$wicker      = bsc_v2_selected_hex( 'wicker', $product );
		$frame_hex   = bsc_v2_selected_hex( 'frame', $product );
		$cushion_hex = bsc_v2_selected_hex( 'cushion', $product );
		$color       = array(
			'name' => bsc_v2_label_for( 'wicker', $wicker ),
			'hex'  => $wicker,
		);
		$frame_value = ltrim( $frame_hex, '#' );
	}

	echo '<input type="hidden" name="bsc_selected_color_name" value="' . esc_attr( $color['name'] ) . '" data-bsc-field="name">';
	echo '<input type="hidden" name="bsc_selected_color_hex" value="' . esc_attr( $color['hex'] ) . '" data-bsc-field="hex">';
	echo '<input type="hidden" name="bsc_color_name" value="' . esc_attr( $color['name'] ) . '" data-bsc-field="name">';
	echo '<input type="hidden" name="bsc_color_hex" value="' . esc_attr( $color['hex'] ) . '" data-bsc-field="hex">';
	echo '<input type="hidden" name="bsc_view" value="' . esc_attr( $view['id'] ) . '" data-bsc-field="view">';
	echo '<input type="hidden" name="bsc_frame" value="' . esc_attr( $frame_value ) . '" data-bsc-field="frame">';

	if ( $swing || ! empty( $view['cushion'] ) ) {
		if ( $swing ) {
			$cushion = array(
				'name' => bsc_v2_label_for( 'cushion', $cushion_hex ),
				'hex'  => $cushion_hex,
			);
		} else {
			$cushion = bashaer_sofa_requested_cushion( $product );
		}

		echo '<input type="hidden" name="bsc_cushion_name" value="' . esc_attr( $cushion['name'] ) . '" data-bsc-field="cushion-name">';
		echo '<input type="hidden" name="bsc_cushion_hex" value="' . esc_attr( $cushion['hex'] ) . '" data-bsc-field="cushion-hex">';
	}
	wp_nonce_field( 'bashaer_sofa_add_to_cart', 'bsc_nonce' );
}

/**
 * WhatsApp control inside the add-to-cart form.
 */
function bashaer_sofa_render_whatsapp() {
	if ( ! bashaer_sofa_viewing() ) {
		return;
	}

	$product = bashaer_sofa_queried_product();

	if ( $product instanceof WC_Product ) {
		bashaer_sofa_render_whatsapp_link( $product );
	}
}

/**
 * WhatsApp bar when the product has no price, so the form is not printed.
 */
function bashaer_sofa_render_request_bar() {
	if ( ! bashaer_sofa_viewing() ) {
		return;
	}

	$product = bashaer_sofa_queried_product();

	if ( ! $product instanceof WC_Product || $product->is_purchasable() ) {
		return;
	}

	$color = bashaer_sofa_requested_color( $product );
	$args  = function_exists( 'bsc_v2_color_query_args' ) ? bsc_v2_color_query_args( $product ) : array( 'bsc_color' => ltrim( $color['hex'], '#' ) );
	$label = $color['name'] . ' (' . $color['hex'] . ')';

	if ( function_exists( 'bsc_v2_is_swing_product' ) && bsc_v2_is_swing_product( $product ) ) {
		$label = sprintf(
			'Metal Frame: %1$s (%2$s), Wicker Body: %3$s (%4$s), Cushions: %5$s (%6$s)',
			bsc_v2_label_for( 'frame', bsc_v2_selected_hex( 'frame', $product ) ),
			bsc_v2_selected_hex( 'frame', $product ),
			bsc_v2_label_for( 'wicker', bsc_v2_selected_hex( 'wicker', $product ) ),
			bsc_v2_selected_hex( 'wicker', $product ),
			bsc_v2_label_for( 'cushion', bsc_v2_selected_hex( 'cushion', $product ) ),
			bsc_v2_selected_hex( 'cushion', $product )
		);
	}

	$ask = add_query_arg(
		array_merge(
			array(
				'item'  => $product->get_name(),
				'color' => $label,
			),
			$args
		),
		home_url( '/contact-us/' )
	);

	echo '<div class="bsc-bar">';
	echo '<a class="bsh-btn bsc-ask" data-bsc-ask href="' . esc_url( $ask ) . '">' . esc_html( bashaer_sofa_string( 'ask_price' ) ) . '</a>';
	bashaer_sofa_render_whatsapp_link( $product );
	echo '</div>';
}

/**
 * Order on WhatsApp link for the current colour.
 *
 * @param WC_Product $product Product.
 */
function bashaer_sofa_render_whatsapp_link( $product ) {
	$model = bashaer_sofa_model_for_product( $product );

	if ( ! is_array( $model ) ) {
		return;
	}

	$swing = function_exists( 'bsc_v2_is_swing_product' ) && bsc_v2_is_swing_product( $product );
	$color = bashaer_sofa_requested_color();
	$args  = function_exists( 'bsc_v2_color_query_args' ) ? bsc_v2_color_query_args( $product ) : array( 'bsc_color' => ltrim( $color['hex'], '#' ) );
	$url   = add_query_arg( $args, bashaer_sofa_product_url( $product ) );

	if ( $swing ) {
		$frame   = bsc_v2_selected_hex( 'frame', $product );
		$wicker  = bsc_v2_selected_hex( 'wicker', $product );
		$cushion = bsc_v2_selected_hex( 'cushion', $product );
		$number  = bashaer_sofa_whatsapp_number();

		if ( '' === $number ) {
			return;
		}

		$text = sprintf(
			"Hi, I would like to order the %1\$s.\nMetal Frame: %2\$s (%3\$s)\nWicker Body: %4\$s (%5\$s)\nCushions: %6\$s (%7\$s)\n%8\$s",
			$product->get_name(),
			bsc_v2_label_for( 'frame', $frame ),
			$frame,
			bsc_v2_label_for( 'wicker', $wicker ),
			$wicker,
			bsc_v2_label_for( 'cushion', $cushion ),
			$cushion,
			$url
		);
		$href = 'https://wa.me/' . $number . '?text=' . rawurlencode( $text );
	} else {
		$href = bashaer_sofa_whatsapp_link( $product->get_name(), $color['name'], $color['hex'], $url );
	}

	if ( '' === $href ) {
		return;
	}

	echo '<a class="bsh-btn-ghost bsh-order-wa bsc-wa" data-bsc-wa href="' . esc_url( $href ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( bashaer_sofa_string( 'whatsapp' ) ) . '</a>';
}

/**
 * Config consumed by customizer.js.
 *
 * @param array           $model   Model.
 * @param string          $key     Instance key.
 * @param WC_Product|null $product Product.
 * @return array<string, mixed>
 */
function bashaer_sofa_script_data( $model, $key, $product = null ) {
	$color   = bashaer_sofa_requested_color( $product );
	$view    = bashaer_sofa_requested_view( $model );
	$name    = $product instanceof WC_Product ? $product->get_name() : $model['name'];
	$others  = array();

	foreach ( bashaer_sofa_models() as $candidate ) {
		if ( empty( $candidate['views'][0] ) || ! is_array( $candidate['views'][0] ) ) {
			continue;
		}

		$first = $candidate['views'][0];
		$others[] = array(
			'slug' => $candidate['slug'],
			'base' => $first['base'],
			'mask' => $first['mask'],
		);
	}

	$data = array(
		'key'       => $key,
		'slug'      => $model['slug'],
		'name'      => $name,
		'view'      => $view['id'],
		'material'  => bashaer_sofa_material( $product ),
		'color'     => array(
			'name'   => $color['name'],
			'hex'    => $color['hex'],
			'lift'   => $color['lift'],
			'custom' => ! empty( $color['custom'] ),
		),
		'views'     => array_map( 'bashaer_sofa_view_with_frame', $model['views'] ),
		'models'    => $others,
		'swatches'  => bashaer_sofa_swatches(),
		'variants'  => bashaer_sofa_color_variants( $model['slug'] ),
		'number'    => bashaer_sofa_whatsapp_number(),
		'template'  => bashaer_sofa_string( 'whatsapp_text' ),
		'custom'    => bashaer_sofa_string( 'custom' ),
		'alt'       => bashaer_sofa_string( 'alt' ),
		'cushion'   => null,
	);

	if ( ! empty( $view['cushion'] ) ) {
		$cushion         = bashaer_sofa_requested_cushion( $product );
		$data['cushion'] = array(
			'name'   => $cushion['name'],
			'hex'    => $cushion['hex'],
			'lift'   => $cushion['lift'],
			'custom' => ! empty( $cushion['custom'] ),
		);
	}

	return $data;
}

/**
 * Canvas stage for a fabric sofa.
 *
 * @param array           $model   Model.
 * @param string          $key     Instance key.
 * @param WC_Product|null $product Product.
 */
function bashaer_sofa_render_fabric_stage( $model, $key, $product = null ) {
	$color = bashaer_sofa_requested_color( $product );
	$name  = $product instanceof WC_Product ? $product->get_name() : $model['name'];
	$alt   = bashaer_sofa_alt_text( $name, $color['name'] );

	echo '<div class="bsc" data-sofa-customizer data-bsc-key="' . esc_attr( $key ) . '" data-sofa-id="' . esc_attr( (string) $model['sofaId'] ) . '" data-asset-base="' . esc_url( bashaer_sofa_fabric_url() ) . '">';
	echo '<div class="bsc-stage">';
	echo '<canvas class="bsh-sofa-canvas" width="1264" height="1264" aria-label="' . esc_attr( $alt ) . '"></canvas>';
	echo '</div>';
	echo '<p class="bsc-note">' . esc_html( bashaer_sofa_string( 'note' ) ) . '</p>';
	echo '<p class="bsc-status" data-sofa-status hidden></p>';
	echo '</div>';
}

/**
 * Sofa id switcher. Each link is that sofa's product when it exists.
 *
 * @param array           $model   Current model.
 * @param string          $key     Instance key.
 * @param WC_Product|null $product Current product.
 */
function bashaer_sofa_render_fabric_switcher( $model, $key, $product = null ) {
	echo '<fieldset class="bsc-group" data-bsc-key="' . esc_attr( $key ) . '" data-sofa-switcher>';
	echo '<legend class="bsc-legend">' . esc_html( bashaer_sofa_string( 'model' ) ) . '</legend>';
	echo '<div class="bsc-models bsc-model-grid bsh-sofa-switcher">';

	foreach ( bashaer_sofa_models() as $candidate ) {
		if ( empty( $candidate['sofaId'] ) || empty( $candidate['views'][0]['base'] ) ) {
			continue;
		}

		$post    = get_page_by_path( $candidate['slug'], OBJECT, 'product' );
		$url     = $post instanceof WP_Post ? get_permalink( $post ) : home_url( '/product/' . $candidate['slug'] . '/' );
		$current = (string) $candidate['sofaId'] === (string) $model['sofaId'];
		$pid     = $post instanceof WP_Post ? (string) $post->ID : '';

		echo '<a class="bsc-model' . ( $current ? ' is-current' : '' ) . '" data-sofa-id="' . esc_attr( (string) $candidate['sofaId'] ) . '" data-product-id="' . esc_attr( $pid ) . '" href="' . esc_url( $url ) . '"' . ( $current ? ' aria-current="page"' : '' ) . '>';
		echo '<img class="bsc-model-thumb skip-lazy" data-no-lazy="1" src="' . esc_url( $candidate['views'][0]['base'] ) . '" alt="" width="120" height="120" loading="lazy" decoding="async">';
		echo '<span class="bsc-model-name">' . esc_html( $candidate['name'] ) . '</span>';
		echo '</a>';
	}

	echo '</div></fieldset>';
}

/**
 * Fabric swatches, custom colour and download. The canvas lives in the stage.
 *
 * @param array           $model   Model.
 * @param string          $key     Instance key.
 * @param WC_Product|null $product Product.
 */
function bashaer_sofa_render_fabric_controls( $model, $key, $product = null ) {
	$color  = bashaer_sofa_requested_color( $product );
	$group  = 'bsc-upholstery-' . $key;
	$radio  = 'bsc_swatch_' . $key;
	$picker = ! empty( $color['custom'] ) && '' !== $color['hex'] ? $color['hex'] : '#1B4D3E';

	echo '<fieldset class="bsc-group" data-bsc-key="' . esc_attr( $key ) . '" data-sofa-controls>';
	echo '<legend class="bsc-legend" id="' . esc_attr( $group ) . '">';
	echo esc_html( bashaer_sofa_string( 'upholstery_colour' ) ) . ' ';
	echo '<span data-sofa-color-name>' . esc_html( $color['name'] ) . '</span>';
	echo ' <span data-sofa-color-hex' . ( '' === $color['hex'] ? ' hidden' : '' ) . '>' . esc_html( $color['hex'] ) . '</span>';
	echo '</legend>';
	echo '<div class="bsc-swatches" role="radiogroup" aria-labelledby="' . esc_attr( $group ) . '">';

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		$checked = empty( $color['custom'] ) && $swatch['name'] === $color['name'];
		$chip    = isset( $swatch['chip'] ) ? (string) $swatch['chip'] : (string) $swatch['hex'];

		echo '<label class="bsc-swatch">';
		echo '<input type="radio" name="' . esc_attr( $radio ) . '" value="' . esc_attr( $swatch['id'] ) . '" aria-label="' . esc_attr( $swatch['name'] ) . '" data-sofa-swatch data-name="' . esc_attr( $swatch['name'] ) . '" data-hex="' . esc_attr( $swatch['hex'] ) . '"' . checked( $checked, true, false ) . '>';
		echo '<span class="bsc-chip" style="background-color:' . esc_attr( $chip ) . '" title="' . esc_attr( $swatch['name'] ) . '"></span>';
		echo '</label>';
	}

	echo '<label class="bsc-swatch bsc-swatch-custom">';
	echo '<input type="radio" name="' . esc_attr( $radio ) . '" value="custom" aria-label="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '" data-sofa-swatch data-name="' . esc_attr( bashaer_sofa_string( 'custom' ) ) . '" data-hex="' . esc_attr( $picker ) . '"' . checked( ! empty( $color['custom'] ), true, false ) . '>';
	echo '<span class="bsc-chip bsc-chip-custom" title="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '"></span>';
	echo '<input type="color" class="bsc-color" data-sofa-color value="' . esc_attr( $picker ) . '" aria-label="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '">';
	echo '</label>';
	echo '</div>';
	echo '<button type="button" class="bsc-download" data-sofa-download>' . esc_html__( 'Download Preview', 'bashaer' ) . '</button>';
	echo '</fieldset>';
}

/**
 * Large stage.
 *
 * @param array           $model   Model.
 * @param string          $key     Instance key.
 * @param WC_Product|null $product Product.
 */
function bashaer_sofa_render_stage_for( $model, $key, $product = null ) {
	if ( ! empty( $model['sofaId'] ) ) {
		bashaer_sofa_render_fabric_stage( $model, $key, $product );
		return;
	}

	$color = bashaer_sofa_requested_color( $product );
	$view  = bashaer_sofa_requested_view( $model );
	$name  = $product instanceof WC_Product ? $product->get_name() : $model['name'];
	$alt   = bashaer_sofa_alt_text( $name, $color['name'] );
	$lift  = number_format( (float) $color['lift'], 2, '.', '' );
	$data = bashaer_sofa_script_data( $model, $key, $product );

	echo '<div class="bsc" data-bsc-key="' . esc_attr( $key ) . '">';
	echo '<script type="application/json" data-bsc-data>' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
	$mask_css = ! empty( $view['mask'] ) ? 'url(' . esc_url( $view['mask'] ) . ')' : 'none';

	printf(
		'<div class="bsc-stage" data-bsc-stage style="--bsc-color:%1$s;--bsc-lift:%2$s;--bsc-mask:%3$s;--bsc-silhouette:url(%4$s);--bsc-ratio:%5$d/%6$d">',
		esc_attr( $color['hex'] ),
		esc_attr( $lift ),
		$mask_css, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url() inside url(), or the keyword none.
		esc_url( $view['base'] ),
		(int) $view['width'],
		(int) $view['height']
	);
	$material = bashaer_sofa_material( $product );
	$render   = '';

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		if ( $swatch['hex'] === $color['hex'] && ! empty( $swatch['render'] ) ) {
			$render = (string) $swatch['render'];
			break;
		}
	}

	$grade = function_exists( 'bashaer_material_style' ) ? bashaer_material_style( $material, $color['hex'], $render ) : '';

	echo '<img class="bsc-base skip-lazy" data-bsc-base data-no-lazy="1" src="' . esc_url( $view['base'] ) . '" alt="' . esc_attr( $alt ) . '" width="' . (int) $view['width'] . '" height="' . (int) $view['height'] . '" fetchpriority="high" decoding="async" crossorigin="anonymous">';
	if ( ! empty( $view['mask'] ) ) {
		echo '<div class="bsc-mat" data-bsc-mat data-material="' . esc_attr( $material ) . '" style="' . esc_attr( $grade . ';--bsh-shade:url(\'' . esc_url( $view['base'] ) . '\')' ) . '">';
		echo '<span class="bsc-mat-texture" aria-hidden="true"></span>';
		echo '<span class="bsc-mat-color" aria-hidden="true"></span>';
		echo '<span class="bsc-mat-shadow" aria-hidden="true"></span>';
		echo '<span class="bsc-mat-spec" aria-hidden="true"></span>';
		echo '</div>';
	}
	echo '<div class="bsc-dim" aria-hidden="true"></div>';
	echo '<div class="bsc-glow" aria-hidden="true"></div>';
	echo '</div>';

	if ( count( $model['views'] ) > 1 ) {
		echo '<div class="bsc-views" role="radiogroup" aria-label="' . esc_attr( bashaer_sofa_string( 'view_label' ) ) . '">';

		foreach ( $model['views'] as $candidate ) {
			$pressed = $candidate['id'] === $view['id'];
			echo '<button type="button" class="bsc-view' . ( $pressed ? ' is-current' : '' ) . '" data-bsc-view="' . esc_attr( $candidate['id'] ) . '" aria-pressed="' . ( $pressed ? 'true' : 'false' ) . '">';
			echo '<img class="skip-lazy" data-no-lazy="1" crossorigin="anonymous" src="' . esc_url( $candidate['base'] ) . '" alt="" width="72" height="48" loading="lazy" decoding="async">';
			echo '<span>' . esc_html( $candidate['label'] ) . '</span>';
			echo '</button>';
		}

		echo '</div>';
	}

	echo '<p class="bsc-note">' . esc_html( bashaer_sofa_string( 'note' ) ) . '</p>';
	echo '</div>';
}

/**
 * Model card row. Each card is that model's own product URL.
 *
 * @param array           $model    Current model.
 * @param string          $key      Instance key.
 * @param WC_Product|null $product  Current product.
 */
function bashaer_sofa_render_models_for( $model, $key, $product = null ) {
	if ( ! empty( $model['sofaId'] ) ) {
		bashaer_sofa_render_fabric_switcher( $model, $key, $product );
		return;
	}

	if ( ! $product instanceof WC_Product ) {
		$post = get_page_by_path( $model['slug'], OBJECT, 'product' );
		$product = $post instanceof WP_Post ? wc_get_product( $post ) : null;
	}

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$color  = bashaer_sofa_requested_color( $product );
	$family = bashaer_sofa_group_products( $product );

	if ( count( $family ) < 2 ) {
		return;
	}

	echo '<fieldset class="bsc-group" data-bsc-key="' . esc_attr( $key ) . '" data-bsc-models>';
	echo '<legend class="bsc-legend">' . esc_html( bashaer_sofa_string( 'model' ) ) . '</legend>';
	echo '<div class="bsc-models bsc-model-grid">';

	foreach ( $family as $linked ) {
		$candidate = bashaer_sofa_model_for_product( $linked );

		if ( ! is_array( $candidate ) || empty( $candidate['views'][0] ) ) {
			continue;
		}

		$args    = function_exists( 'bsc_v2_color_query_args' ) ? bsc_v2_color_query_args( $product ) : array( 'bsc_color' => ltrim( $color['hex'], '#' ) );
		$url     = add_query_arg( $args, bashaer_sofa_product_url( $linked ) );
		$current = $linked->get_id() === $product->get_id();
		$meta    = isset( $candidate['seatNote'] ) ? (string) $candidate['seatNote'] : '';
		$first   = $candidate['views'][0];
		$thumb   = bashaer_sofa_product_thumb_url( $linked, $candidate );

		if ( '' !== $meta ) {
			$meta .= ' · ';
		}

		$meta .= bashaer_sofa_string( 'size_on_request' );

		echo '<a class="bsc-model' . ( $current ? ' is-current' : '' ) . '" data-bsc-model-link data-bsc-prefetch-base="' . esc_url( $first['base'] ) . '" data-bsc-prefetch-mask="' . esc_url( $first['mask'] ) . '" href="' . esc_url( $url ) . '"' . ( $current ? ' aria-current="page"' : '' ) . '>';
		echo '<img class="bsc-model-thumb skip-lazy" data-no-lazy="1" crossorigin="anonymous" src="' . esc_url( $thumb ) . '" alt="" width="120" height="96" loading="lazy" decoding="async">';
		echo '<span class="bsc-model-name">' . esc_html( $linked->get_name() ) . '</span>';
		echo '<span class="bsc-model-meta">' . esc_html( $meta ) . '</span>';
		echo '</a>';
	}

	echo '</div></fieldset>';
}

/**
 * Black or white frame, for products that have both photos.
 *
 * @param array  $model Model.
 * @param string $key   Instance key.
 */
function bashaer_sofa_render_frame_for( $model, $key ) {
	$view = null;

	foreach ( $model['views'] as $candidate ) {
		if ( isset( $candidate['id'] ) && 'front' === $candidate['id'] ) {
			$view = $candidate;
			break;
		}
	}

	if ( empty( $view['frames'] ) || ! is_array( $view['frames'] ) ) {
		return;
	}

	$active = bashaer_sofa_active_frame( $view );
	$active_id = is_array( $active ) && isset( $active['id'] ) ? (string) $active['id'] : 'black';
	$active_label = is_array( $active ) && isset( $active['label'] ) ? (string) $active['label'] : bashaer_sofa_string( 'frame_black' );
	$group = 'bsc-frame-' . $key;
	$radio = 'bsc_frame_' . $key;

	echo '<fieldset class="bsc-group" data-bsc-key="' . esc_attr( $key ) . '" data-bsc-frames>';
	echo '<legend class="bsc-legend" id="' . esc_attr( $group ) . '">' . esc_html( bashaer_sofa_string( 'frame' ) ) . ' <span data-bsc-frame-name>' . esc_html( $active_label ) . '</span></legend>';
	echo '<div class="bsc-swatches" role="radiogroup" aria-labelledby="' . esc_attr( $group ) . '">';

	foreach ( $view['frames'] as $frame ) {
		if ( ! is_array( $frame ) || empty( $frame['id'] ) ) {
			continue;
		}

		$checked = $frame['id'] === $active_id;
		echo '<label class="bsc-swatch">';
		echo '<input type="radio" name="' . esc_attr( $radio ) . '" value="' . esc_attr( $frame['id'] ) . '" aria-label="' . esc_attr( $frame['label'] ) . '" data-bsc-frame="' . esc_attr( $frame['id'] ) . '"' . checked( $checked, true, false ) . '>';
		echo '<span class="bsc-chip bsc-chip-frame bsc-chip-frame-' . esc_attr( $frame['id'] ) . '" title="' . esc_attr( $frame['label'] ) . '"></span>';
		echo '</label>';
	}

	echo '</div></fieldset>';
}

/**
 * Upholstery swatches.
 *
 * @param array           $model   Model.
 * @param string          $key     Instance key.
 * @param WC_Product|null $product Product.
 */
function bashaer_sofa_render_upholstery_for( $model, $key, $product = null ) {
	if ( ! empty( $model['sofaId'] ) ) {
		bashaer_sofa_render_fabric_controls( $model, $key, $product );
		return;
	}

	$color  = bashaer_sofa_requested_color( $product );
	$group  = 'bsc-upholstery-' . $key;
	$radio  = 'bsc_swatch_' . $key;
	$view   = bashaer_sofa_requested_view( $model );

	echo '<fieldset class="bsc-group" data-bsc-key="' . esc_attr( $key ) . '" data-bsc-controls>';
	$legend = ! empty( $model['swatchLabel'] ) ? (string) $model['swatchLabel'] : bashaer_sofa_string( 'upholstery' );

	if ( ! empty( $view['cushion'] ) && 'wicker-rattan' === bashaer_sofa_material( $product ) ) {
		$legend = bashaer_sofa_string( 'wicker' );
	}

	echo '<legend class="bsc-legend" id="' . esc_attr( $group ) . '">';
	echo esc_html( $legend ) . ' ';
	echo '<span data-bsc-name>' . esc_html( $color['name'] ) . '</span>';
	echo ' <span data-bsc-hex' . ( empty( $color['custom'] ) ? ' hidden' : '' ) . '>' . esc_html( $color['hex'] ) . '</span>';
	echo '</legend>';
	echo '<div class="bsc-swatches" role="radiogroup" aria-labelledby="' . esc_attr( $group ) . '">';

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		$checked = empty( $color['custom'] ) && $swatch['hex'] === $color['hex'];
		echo '<label class="bsc-swatch">';
		echo '<input type="radio" name="' . esc_attr( $radio ) . '" value="' . esc_attr( $swatch['id'] ) . '" aria-label="' . esc_attr( $swatch['name'] ) . '" data-bsc-swatch data-name="' . esc_attr( $swatch['name'] ) . '" data-hex="' . esc_attr( $swatch['hex'] ) . '" data-lift="' . esc_attr( number_format( (float) $swatch['lift'], 2, '.', '' ) ) . '"' . checked( $checked, true, false ) . '>';
		echo '<span class="bsc-chip" style="background-color:' . esc_attr( $swatch['hex'] ) . '" title="' . esc_attr( $swatch['name'] ) . '"></span>';
		echo '</label>';
	}

	echo '<label class="bsc-swatch bsc-swatch-custom">';
	echo '<input type="radio" name="' . esc_attr( $radio ) . '" value="custom" aria-label="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '" data-bsc-swatch data-name="' . esc_attr( bashaer_sofa_string( 'custom' ) ) . '" data-hex="' . esc_attr( $color['hex'] ) . '" data-lift="' . esc_attr( number_format( (float) $color['lift'], 2, '.', '' ) ) . '"' . checked( ! empty( $color['custom'] ), true, false ) . '>';
	echo '<span class="bsc-chip bsc-chip-custom" title="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '"></span>';
	echo '<input type="color" class="bsc-color" data-bsc-color value="' . esc_attr( $color['hex'] ) . '" tabindex="-1" aria-label="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '">';
	echo '</label>';
	echo '</div></fieldset>';
}

/**
 * Cushion swatches, only when this photo has a cushion mask.
 *
 * @param array           $model   Model.
 * @param string          $key     Instance key.
 * @param WC_Product|null $product Product.
 */
function bashaer_sofa_render_cushion_for( $model, $key, $product = null ) {
	$view = bashaer_sofa_requested_view( $model );

	if ( empty( $view['cushion'] ) ) {
		return;
	}

	$color = bashaer_sofa_requested_cushion( $product );
	$group = 'bsc-cushion-' . $key;
	$radio = 'bsc_cushion_' . $key;

	echo '<fieldset class="bsc-group" data-bsc-key="' . esc_attr( $key ) . '" data-bsc-cushions>';
	echo '<legend class="bsc-legend" id="' . esc_attr( $group ) . '">';
	echo esc_html( bashaer_sofa_string( 'cushion' ) ) . ' ';
	echo '<span data-bsc-cushion-name>' . esc_html( $color['name'] ) . '</span>';
	echo ' <span data-bsc-cushion-hex' . ( empty( $color['custom'] ) ? ' hidden' : '' ) . '>' . esc_html( $color['hex'] ) . '</span>';
	echo '</legend>';
	echo '<div class="bsc-swatches" role="radiogroup" aria-labelledby="' . esc_attr( $group ) . '">';

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		$checked = empty( $color['custom'] ) && $swatch['hex'] === $color['hex'];
		echo '<label class="bsc-swatch">';
		echo '<input type="radio" name="' . esc_attr( $radio ) . '" value="' . esc_attr( $swatch['id'] ) . '" aria-label="' . esc_attr( $swatch['name'] ) . '" data-bsc-cushion-swatch data-name="' . esc_attr( $swatch['name'] ) . '" data-hex="' . esc_attr( $swatch['hex'] ) . '" data-lift="' . esc_attr( number_format( (float) $swatch['lift'], 2, '.', '' ) ) . '"' . checked( $checked, true, false ) . '>';
		echo '<span class="bsc-chip" style="background-color:' . esc_attr( $swatch['hex'] ) . '" title="' . esc_attr( $swatch['name'] ) . '"></span>';
		echo '</label>';
	}

	echo '<label class="bsc-swatch bsc-swatch-custom">';
	echo '<input type="radio" name="' . esc_attr( $radio ) . '" value="custom" aria-label="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '" data-bsc-cushion-swatch data-name="' . esc_attr( bashaer_sofa_string( 'custom' ) ) . '" data-hex="' . esc_attr( $color['hex'] ) . '" data-lift="' . esc_attr( number_format( (float) $color['lift'], 2, '.', '' ) ) . '"' . checked( ! empty( $color['custom'] ), true, false ) . '>';
	echo '<span class="bsc-chip bsc-chip-custom" title="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '"></span>';
	echo '<input type="color" class="bsc-color" data-bsc-cushion-color value="' . esc_attr( $color['hex'] ) . '" tabindex="-1" aria-label="' . esc_attr( bashaer_sofa_string( 'custom_colour' ) ) . '">';
	echo '</label>';
	echo '</div></fieldset>';
}

/**
 * URL of a model product, previewing drafts for an editor.
 *
 * @param string $slug Slug.
 * @return string
 */
function bashaer_sofa_model_link( $slug ) {
	$post = get_page_by_path( $slug, OBJECT, 'product' );

	if ( ! $post instanceof WP_Post ) {
		return home_url( '/product/' . $slug . '/' );
	}

	$product = wc_get_product( $post );

	if ( ! $product instanceof WC_Product ) {
		return home_url( '/product/' . $slug . '/' );
	}

	return bashaer_sofa_product_url( $product );
}
