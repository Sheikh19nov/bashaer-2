<?php
/**
 * WooCommerce Product Data panel for customizer images, multi-zone PNG masks,
 * default colour, material preset, and model family.
 *
 * @package Bashaer_Sofa
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_product_data_tabs', 'bashaer_sofa_product_data_tab' );
add_action( 'woocommerce_product_data_panels', 'bashaer_sofa_product_data_panel' );
add_action( 'woocommerce_admin_process_product_object', 'bashaer_sofa_save_product_meta' );
add_action( 'admin_enqueue_scripts', 'bashaer_sofa_admin_assets' );
add_action( 'admin_footer-post.php', 'bashaer_sofa_admin_script' );
add_action( 'admin_footer-post-new.php', 'bashaer_sofa_admin_script' );

/**
 * Register the Color Customizer tab inside the WooCommerce Product Data metabox.
 *
 * @param array<string, array<string, mixed>> $tabs Product data tabs.
 * @return array<string, array<string, mixed>>
 */
function bashaer_sofa_product_data_tab( $tabs ) {
	$tabs['bashaer_sofa_customizer'] = array(
		'label'    => __( 'Color Customizer', 'bashaer' ),
		'target'   => 'bashaer_sofa_customizer_data',
		'class'    => array(),
		'priority' => 65,
	);

	return $tabs;
}

/**
 * Media modal on the product screen.
 *
 * @param string $hook Admin page hook.
 */
function bashaer_sofa_admin_assets( $hook ) {
	if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || 'product' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_media();
}

/**
 * Read a stored mask attachment ID, supporting both new and legacy meta keys.
 *
 * @param int    $product_id Product ID.
 * @param string $zone       body, frame, or cushion.
 * @return int
 */
function bashaer_sofa_meta_mask_id( $product_id, $zone ) {
	$keys = array(
		'body'    => array( '_bsc_body_mask_id', 'bsc_body_mask', '_bsc_mask_image_id' ),
		'frame'   => array( '_bsc_frame_mask_id', 'bsc_frame_mask' ),
		'cushion' => array( '_bsc_cushion_mask_id', 'bsc_cushion_mask' ),
	);

	if ( empty( $keys[ $zone ] ) ) {
		return 0;
	}

	foreach ( $keys[ $zone ] as $meta_key ) {
		$value = (int) get_post_meta( $product_id, $meta_key, true );

		if ( $value > 0 ) {
			return $value;
		}
	}

	return 0;
}

/**
 * Render the Color Customizer panel inside the WooCommerce Product Data metabox.
 */
function bashaer_sofa_product_data_panel() {
	global $post;

	if ( ! $post instanceof WP_Post ) {
		return;
	}

	wp_nonce_field( 'bashaer_sofa_save_meta', 'bsc_meta_nonce' );

	$base_id         = (int) get_post_meta( $post->ID, '_bsc_base_image_id', true );
	$body_mask_id    = bashaer_sofa_meta_mask_id( $post->ID, 'body' );
	$frame_mask_id   = bashaer_sofa_meta_mask_id( $post->ID, 'frame' );
	$cushion_mask_id = bashaer_sofa_meta_mask_id( $post->ID, 'cushion' );
	$color           = (string) get_post_meta( $post->ID, '_bsc_default_color', true );
	$group           = (string) get_post_meta( $post->ID, '_bsc_model_group', true );
	$material        = (string) get_post_meta( $post->ID, '_bsc_material', true );
	$presets         = array(
		''              => __( 'Fabric linen (default)', 'bashaer' ),
		'fabric-linen'  => __( 'Fabric linen', 'bashaer' ),
		'fabric-boucle' => __( 'Fabric bouclé', 'bashaer' ),
		'fabric-velvet' => __( 'Fabric velvet', 'bashaer' ),
		'wicker-rattan' => __( 'Wicker / rattan', 'bashaer' ),
		'metal-matte'   => __( 'Matte metal', 'bashaer' ),
		'metal-gloss'   => __( 'Gloss metal', 'bashaer' ),
	);

	echo '<div id="bashaer_sofa_customizer_data" class="panel woocommerce_options_panel hidden">';
	echo '<div class="options_group">';
	echo '<p class="form-field">' . esc_html__( 'Upload a base photo and transparent PNG masks for the independent colour zones. Zones without a mask are skipped on the canvas and their swatches are hidden on the product page.', 'bashaer' ) . '</p>';

	bashaer_sofa_render_media_field( '_bsc_base_image_id', __( 'Base image', 'bashaer' ), __( 'The studio product photo. Areas outside active masks stay as photographed.', 'bashaer' ), $base_id, '' );
	bashaer_sofa_render_media_field( 'bsc_body_mask', __( 'Body / Wicker / Upholstery Mask (PNG)', 'bashaer' ), __( 'Transparent PNG mask for the main body, macrame, wicker shell, or upholstery.', 'bashaer' ), $body_mask_id, 'image/png' );
	bashaer_sofa_render_media_field( 'bsc_frame_mask', __( 'Metal Frame / Rod Mask (PNG)', 'bashaer' ), __( 'Transparent PNG mask for the metal frame or hanging rod (restricted to Black #1A1A1A and White #F5F5F5 swatches on swing chairs).', 'bashaer' ), $frame_mask_id, 'image/png' );
	bashaer_sofa_render_media_field( 'bsc_cushion_mask', __( 'Cushion / Inner Seat Mask (PNG)', 'bashaer' ), __( 'Transparent PNG mask for the inner seat or cushions.', 'bashaer' ), $cushion_mask_id, 'image/png' );
	echo '</div>';

	echo '<div class="options_group">';
	echo '<p class="form-field"><label for="bsc-default-color">' . esc_html__( 'Default colour', 'bashaer' ) . '</label>';
	echo '<input type="text" class="short" id="bsc-default-color" name="_bsc_default_color" value="' . esc_attr( $color ) . '" placeholder="#3A3A3C" maxlength="7" pattern="#?[0-9A-Fa-f]{6}">';
	echo '<span class="description">' . esc_html__( '6-digit hex used when the page has no bsc_color query, or the query is not a hex colour. Leave blank to use the first palette swatch.', 'bashaer' ) . '</span></p>';

	echo '<p class="form-field"><label for="bsc-material">' . esc_html__( 'Material preset', 'bashaer' ) . '</label>';
	echo '<select id="bsc-material" name="_bsc_material" class="select short">';

	foreach ( $presets as $preset_id => $preset_label ) {
		echo '<option value="' . esc_attr( $preset_id ) . '"' . selected( $material, $preset_id, false ) . '>' . esc_html( $preset_label ) . '</option>';
	}

	echo '</select>';
	echo '<span class="description">' . esc_html__( 'Controls weave, shadow and sheen on the colour preview.', 'bashaer' ) . '</span></p>';

	echo '<p class="form-field"><label for="bsc-model-group">' . esc_html__( 'Model group', 'bashaer' ) . '</label>';
	echo '<input type="text" class="short" id="bsc-model-group" name="_bsc_model_group" value="' . esc_attr( $group ) . '" placeholder="sofas-classic">';
	echo '<span class="description">' . esc_html__( 'Products with the same group share the Model switcher. Leave blank to use this product’s furniture subcategory.', 'bashaer' ) . '</span></p>';
	echo '</div>';
	echo '</div>';
}

/**
 * One media picker row inside the Product Data panel.
 *
 * @param string $name  Input name.
 * @param string $label Field label.
 * @param string $help  Help text.
 * @param int    $id    Attachment id.
 * @param string $mime  Optional mime filter (e.g. image/png).
 */
function bashaer_sofa_render_media_field( $name, $label, $help, $id, $mime = '' ) {
	$url = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';

	echo '<p class="form-field bsc-media-field" data-bsc-mime="' . esc_attr( $mime ) . '">';
	echo '<label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
	echo '<span class="bsc-media-preview" style="display:inline-block;width:64px;height:64px;margin:0 10px 0 0;vertical-align:middle;background:#f6f5f3;border:1px solid #dcdcde;">';

	if ( is_string( $url ) && '' !== $url ) {
		echo '<img src="' . esc_url( $url ) . '" alt="" style="width:64px;height:64px;object-fit:contain;">';
	}

	echo '</span>';
	echo '<input type="hidden" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $id ? (string) $id : '' ) . '" data-bsc-media-id>';
	echo '<button type="button" class="button" data-bsc-media-pick>' . esc_html__( 'Upload / Select', 'bashaer' ) . '</button> ';
	echo '<button type="button" class="button-link" data-bsc-media-clear' . ( $id ? '' : ' style="display:none;"' ) . '>' . esc_html__( 'Remove', 'bashaer' ) . '</button>';
	echo '<span class="description" style="display:block;margin-top:4px;">' . esc_html( $help ) . '</span>';
	echo '</p>';
}

/**
 * Save the Product Data customizer fields onto the product.
 *
 * @param WC_Product $product Product.
 */
function bashaer_sofa_save_product_meta( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	if ( ! isset( $_POST['bsc_meta_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified below.
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['bsc_meta_nonce'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( ! wp_verify_nonce( $nonce, 'bashaer_sofa_save_meta' ) || ! current_user_can( 'edit_post', $product->get_id() ) ) {
		return;
	}

	$base = isset( $_POST['_bsc_base_image_id'] ) ? absint( wp_unslash( $_POST['_bsc_base_image_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	bashaer_sofa_store_meta( $product, '_bsc_base_image_id', $base ? (string) $base : '' );

	$body_raw = isset( $_POST['bsc_body_mask'] ) ? $_POST['bsc_body_mask'] : ( isset( $_POST['_bsc_mask_image_id'] ) ? $_POST['_bsc_mask_image_id'] : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$body     = absint( wp_unslash( $body_raw ) );
	$frame    = isset( $_POST['bsc_frame_mask'] ) ? absint( wp_unslash( $_POST['bsc_frame_mask'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$cushion  = isset( $_POST['bsc_cushion_mask'] ) ? absint( wp_unslash( $_POST['bsc_cushion_mask'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	bashaer_sofa_store_meta( $product, '_bsc_body_mask_id', $body ? (string) $body : '' );
	bashaer_sofa_store_meta( $product, 'bsc_body_mask', $body ? (string) $body : '' );
	bashaer_sofa_store_meta( $product, '_bsc_mask_image_id', $body ? (string) $body : '' );

	bashaer_sofa_store_meta( $product, '_bsc_frame_mask_id', $frame ? (string) $frame : '' );
	bashaer_sofa_store_meta( $product, 'bsc_frame_mask', $frame ? (string) $frame : '' );

	bashaer_sofa_store_meta( $product, '_bsc_cushion_mask_id', $cushion ? (string) $cushion : '' );
	bashaer_sofa_store_meta( $product, 'bsc_cushion_mask', $cushion ? (string) $cushion : '' );

	$raw_color = isset( $_POST['_bsc_default_color'] ) ? sanitize_text_field( wp_unslash( $_POST['_bsc_default_color'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$color     = bashaer_sofa_hex( '#' . ltrim( $raw_color, '#' ) );
	bashaer_sofa_store_meta( $product, '_bsc_default_color', $color );

	$raw_group = isset( $_POST['_bsc_model_group'] ) ? sanitize_text_field( wp_unslash( $_POST['_bsc_model_group'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	bashaer_sofa_store_meta( $product, '_bsc_model_group', sanitize_title( $raw_group ) );

	$raw_material = isset( $_POST['_bsc_material'] ) ? sanitize_title( wp_unslash( $_POST['_bsc_material'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$allowed      = function_exists( 'bashaer_material_ids' ) ? bashaer_material_ids() : array( 'wicker-rattan', 'fabric-linen', 'fabric-velvet', 'fabric-boucle', 'metal-matte', 'metal-gloss' );
	bashaer_sofa_store_meta( $product, '_bsc_material', in_array( $raw_material, $allowed, true ) ? $raw_material : '' );
}

/**
 * Write a meta value, or remove it when the field was cleared.
 *
 * @param WC_Product $product Product.
 * @param string     $key     Meta key.
 * @param string     $value   Value.
 */
function bashaer_sofa_store_meta( $product, $key, $value ) {
	if ( '' === $value ) {
		$product->delete_meta_data( $key );
		return;
	}

	$product->update_meta_data( $key, $value );
}

/**
 * Media picker for the base image and three mask layers.
 */
function bashaer_sofa_admin_script() {
	$screen = get_current_screen();

	if ( ! $screen || 'product' !== $screen->post_type ) {
		return;
	}

	?>
	<script>
	( function() {
		function bind( row ) {
			var input = row.querySelector( '[data-bsc-media-id]' );
			var preview = row.querySelector( '.bsc-media-preview' );
			var pick = row.querySelector( '[data-bsc-media-pick]' );
			var clear = row.querySelector( '[data-bsc-media-clear]' );
			var mime = row.getAttribute( 'data-bsc-mime' ) || '';
			var frame = null;

			if ( ! input || ! pick || ! window.wp || ! window.wp.media ) {
				return;
			}

			pick.addEventListener( 'click', function( event ) {
				event.preventDefault();

				if ( frame ) {
					frame.open();
					return;
				}

				var options = {
					title: pick.textContent,
					button: { text: pick.textContent },
					multiple: false
				};

				if ( mime ) {
					options.library = { type: mime };
				}

				frame = window.wp.media( options );

				frame.on( 'select', function() {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					var src = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
					var image = document.createElement( 'img' );
					input.value = attachment.id ? String( attachment.id ) : '';

					if ( clear ) {
						clear.style.display = input.value ? '' : 'none';
					}

					if ( ! preview ) {
						return;
					}

					preview.replaceChildren();

					if ( ! src ) {
						return;
					}

					image.alt = '';
					image.src = src;
					image.style.width = '64px';
					image.style.height = '64px';
					image.style.objectFit = 'contain';
					preview.appendChild( image );
				} );

				frame.open();
			} );

			if ( clear ) {
				clear.addEventListener( 'click', function( event ) {
					event.preventDefault();
					input.value = '';
					clear.style.display = 'none';

					if ( preview ) {
						preview.replaceChildren();
					}
				} );
			}
		}

		document.querySelectorAll( '.bsc-media-field' ).forEach( bind );
	}() );
	</script>
	<?php
}
