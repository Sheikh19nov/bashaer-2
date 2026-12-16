<?php
/**
 * Swatch palette, model list and shared strings.
 *
 * Edit the palette in bashaer_sofa_swatches(). Add a model by dropping
 * {view}-base.webp, an optional mask-upholstery.png or {view}-mask.png,
 * and thumb.jpg into assets/sofas/{slug}/
 * and appending the model in assets/products.json. Leave price null.
 *
 * @package Bashaer_Sofa
 */

defined( 'ABSPATH' ) || exit;

/**
 * UI copy. English now; keys stay stable for a later translation.
 *
 * @return array<string, string>
 */
function bashaer_sofa_strings() {
	$strings = array(
		'model'             => __( 'Model', 'bashaer' ),
		'upholstery'        => __( 'Upholstery', 'bashaer' ),
		'upholstery_colour' => __( 'Upholstery Colour', 'bashaer' ),
		'custom'            => __( 'Custom', 'bashaer' ),
		'custom_colour'     => __( 'Custom colour', 'bashaer' ),
		'price_on_request'  => __( 'Ask for a price', 'bashaer' ),
		'ask_price'         => __( 'Get a quote', 'bashaer' ),
		'size_on_request'   => __( 'Size on request', 'bashaer' ),
		'add_to_cart'       => __( 'Add to cart', 'bashaer' ),
		'whatsapp'          => __( 'Order on WhatsApp', 'bashaer' ),
		'whatsapp_text'     => __( 'Hi, I would like to order the %1$s in %2$s (%3$s).', 'bashaer' ) . "\n%4\$s",
		'note'              => __( 'Colours on screen may vary slightly from the actual fabric.', 'bashaer' ),
		'view_label'        => __( 'View', 'bashaer' ),
		'frame'             => __( 'Metal Frame', 'bashaer' ),
		'frame_black'       => __( 'Black', 'bashaer' ),
		'frame_white'       => __( 'White', 'bashaer' ),
		'wicker'            => __( 'Wicker', 'bashaer' ),
		'cushion'           => __( 'Cushion', 'bashaer' ),
		'cushion_colour'    => __( 'Cushion colour', 'bashaer' ),
		'front'             => __( 'Front', 'bashaer' ),
		'side'              => __( 'Side', 'bashaer' ),
		'alt'               => __( '%1$s in %2$s', 'bashaer' ),
		'choose_colour'     => __( 'Choose an upholstery colour before adding this sofa to the cart.', 'bashaer' ),
		'bad_colour'        => __( 'Choose a colour from the list, or a custom hex colour.', 'bashaer' ),
		'close_picker'      => __( 'Custom colour', 'bashaer' ),
	);

	return $strings;
}

/**
 * One string from the table above.
 *
 * @param string $key Key.
 * @return string
 */
function bashaer_sofa_string( $key ) {
	$strings = bashaer_sofa_strings();

	return isset( $strings[ $key ] ) ? $strings[ $key ] : '';
}

/**
 * Upholstery swatches. hex is the chip, the cart and ?bsc_color=.
 * The optional fourth value is a render hex used only on the photo.
 * lift remains for older markup and is no longer the preview.
 *
 * @return array<int, array{id: string, name: string, hex: string, lift: float, render?: string}>
 */
function bashaer_sofa_swatches() {
	$rows = array(
		array( 'Original Off-White', '', '#F4F1EA' ),
		array( 'Emerald Velvet', '#1B4D3E' ),
		array( 'Terracotta', '#B85A3A' ),
		array( 'Navy Bouclé', '#1E2D4A' ),
		array( 'Mustard Ochre', '#C8963E' ),
		array( 'Charcoal', '#36393F' ),
	);

	$swatches = array();

	foreach ( $rows as $row ) {
		$original = '' === $row[1];
		$hex      = $original ? '' : bashaer_sofa_hex( $row[1] );

		if ( ! $original && '' === $hex ) {
			continue;
		}

		$chip = $original && isset( $row[2] ) ? bashaer_sofa_hex( $row[2] ) : $hex;

		$swatches[] = array(
			'id'       => sanitize_title( $row[0] ),
			'name'     => $row[0],
			'hex'      => $hex,
			'lift'     => 0.0,
			'original' => $original,
			'chip'     => '' !== $chip ? $chip : '#F4F1EA',
		);
	}

	return $swatches;
}

/**
 * Material preset for a product. Empty meta uses linen upholstery.
 *
 * @param WC_Product|null $product Product.
 * @return string
 */
function bashaer_sofa_material( $product ) {
	$allowed = function_exists( 'bashaer_material_ids' ) ? bashaer_material_ids() : array( 'wicker-rattan', 'fabric-linen', 'fabric-velvet', 'fabric-boucle', 'metal-matte', 'metal-gloss' );
	$meta    = $product instanceof WC_Product ? (string) $product->get_meta( '_bsc_material' ) : '';

	if ( in_array( $meta, $allowed, true ) ) {
		return $meta;
	}

	$slug = $product instanceof WC_Product ? bashaer_sofa_subcategory_slug( $product->get_id() ) : '';

	if ( in_array( $slug, array( 'hanging-chairs', 'hanging-chair', 'egg-chairs', 'egg-chair' ), true ) ) {
		return 'wicker-rattan';
	}

	return 'fabric-linen';
}

/**
 * Keep a lift value inside 0–0.4.
 *
 * @param mixed $lift Raw lift.
 * @return float
 */
function bashaer_sofa_clamp_lift( $lift ) {
	$lift = (float) $lift;

	if ( $lift < 0 ) {
		return 0.0;
	}

	if ( $lift > 0.4 ) {
		return 0.4;
	}

	return $lift;
}

/**
 * #RRGGBB or empty. Three-digit hex is rejected.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function bashaer_sofa_hex( $value ) {
	$hex = strtoupper( trim( (string) $value ) );

	if ( preg_match( '/^#[0-9A-F]{6}$/', $hex ) ) {
		return $hex;
	}

	return '';
}

/**
 * Swatch for a hex, or null.
 *
 * @param string $hex #RRGGBB.
 * @return array{id: string, name: string, hex: string, lift: float}|null
 */
function bashaer_sofa_swatch_by_hex( $hex ) {
	$hex = bashaer_sofa_hex( $hex );

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		if ( $swatch['hex'] === $hex ) {
			return $swatch;
		}
	}

	return null;
}

/**
 * Screen-layer strength for a hex that is not in the palette.
 *
 * @param string $hex #RRGGBB.
 * @return float
 */
function bashaer_sofa_lift_for_hex( $hex ) {
	$swatch = bashaer_sofa_swatch_by_hex( $hex );

	if ( is_array( $swatch ) ) {
		return (float) $swatch['lift'];
	}

	$hex = bashaer_sofa_hex( $hex );

	if ( '' === $hex ) {
		return 0.0;
	}

	$channels = array(
		hexdec( substr( $hex, 1, 2 ) ) / 255,
		hexdec( substr( $hex, 3, 2 ) ) / 255,
		hexdec( substr( $hex, 5, 2 ) ) / 255,
	);
	$linear   = array();

	foreach ( $channels as $channel ) {
		$linear[] = $channel <= 0.04045 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
	}

	$y = ( 0.2126 * $linear[0] ) + ( 0.7152 * $linear[1] ) + ( 0.0722 * $linear[2] );

	if ( $y >= 0.7 ) {
		return 0.16;
	}

	if ( $y >= 0.45 ) {
		return 0.08;
	}

	return 0.0;
}

/**
 * Colour record for a 6-digit hex, or null when the value is not one.
 *
 * @param mixed $hex Raw hex.
 * @return array{id: string, name: string, hex: string, lift: float, custom: bool}|null
 */
function bashaer_sofa_color_from_hex( $hex ) {
	$hex = bashaer_sofa_hex( '#' . ltrim( (string) $hex, '#' ) );

	if ( '' === $hex ) {
		return null;
	}

	$swatch = bashaer_sofa_swatch_by_hex( $hex );

	if ( is_array( $swatch ) ) {
		$swatch['custom'] = false;
		return $swatch;
	}

	return array(
		'id'     => 'custom',
		'name'   => bashaer_sofa_string( 'custom' ),
		'hex'    => $hex,
		'lift'   => bashaer_sofa_lift_for_hex( $hex ),
		'custom' => true,
	);
}

/**
 * Stored default colour for a product, when it is a real 6-digit hex.
 *
 * @param WC_Product|null $product Product.
 * @return array{id: string, name: string, hex: string, lift: float, custom: bool}|null
 */
function bashaer_sofa_product_default_color( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return null;
	}

	$stored = get_post_meta( $product->get_id(), '_bsc_default_color', true );

	return is_string( $stored ) ? bashaer_sofa_color_from_hex( $stored ) : null;
}

/**
 * First palette swatch.
 *
 * @return array{id: string, name: string, hex: string, lift: float, custom: bool}
 */
function bashaer_sofa_first_swatch() {
	$swatches = bashaer_sofa_swatches();

	if ( ! $swatches ) {
		return array(
			'id'       => 'original-off-white',
			'name'     => 'Original Off-White',
			'hex'      => '',
			'lift'     => 0.0,
			'original' => true,
			'chip'     => '#F4F1EA',
			'custom'   => false,
		);
	}

	$fallback           = $swatches[0];
	$fallback['custom'] = false;

	return $fallback;
}

/**
 * Parent product when a variation is passed in.
 *
 * @param mixed $product Product.
 * @return WC_Product|null
 */
function bashaer_sofa_root_product( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return null;
	}

	if ( $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );

		return $parent instanceof WC_Product ? $parent : null;
	}

	return $product;
}

/**
 * One view record.
 *
 * @param string $id     View id.
 * @param string $base   Base image URL.
 * @param string $mask   Mask image URL.
 * @param int    $width  Width.
 * @param int    $height Height.
 * @return array{id: string, label: string, base: string, mask: string, width: int, height: int}
 */
function bashaer_sofa_view_record( $id, $base, $mask, $width, $height ) {
	$label = bashaer_sofa_string( $id );

	return array(
		'id'     => $id,
		'label'  => '' !== $label ? $label : ucfirst( $id ),
		'base'   => $base,
		'mask'   => $mask,
		'width'  => max( 1, (int) $width ),
		'height' => max( 1, (int) $height ),
	);
}

/**
 * Front view from the product's media fields, when both images are set.
 *
 * @param WC_Product $product Product.
 * @return array<int, array<string, mixed>>
 */
function bashaer_sofa_meta_views( $product ) {
	$base_id         = (int) get_post_meta( $product->get_id(), '_bsc_base_image_id', true );
	$body_mask_id    = function_exists( 'bashaer_sofa_meta_mask_id' ) ? bashaer_sofa_meta_mask_id( $product->get_id(), 'body' ) : (int) get_post_meta( $product->get_id(), '_bsc_mask_image_id', true );
	$frame_mask_id   = function_exists( 'bashaer_sofa_meta_mask_id' ) ? bashaer_sofa_meta_mask_id( $product->get_id(), 'frame' ) : 0;
	$cushion_mask_id = function_exists( 'bashaer_sofa_meta_mask_id' ) ? bashaer_sofa_meta_mask_id( $product->get_id(), 'cushion' ) : 0;

	if ( ! $base_id || ( ! $body_mask_id && ! $frame_mask_id && ! $cushion_mask_id ) ) {
		return array();
	}

	$base = wp_get_attachment_image_url( $base_id, 'full' );
	$mask = $body_mask_id ? wp_get_attachment_image_url( $body_mask_id, 'full' ) : '';

	if ( ! is_string( $base ) || '' === $base ) {
		return array();
	}

	$meta   = wp_get_attachment_metadata( $base_id );
	$width  = is_array( $meta ) && ! empty( $meta['width'] ) ? (int) $meta['width'] : 0;
	$height = is_array( $meta ) && ! empty( $meta['height'] ) ? (int) $meta['height'] : 0;

	if ( $width < 1 || $height < 1 ) {
		$file = get_attached_file( $base_id );
		$size = is_string( $file ) && file_exists( $file ) ? bashaer_sofa_image_size( $file ) : array( 1, 1 );
		$width  = $size[0];
		$height = $size[1];
	}

	$record = bashaer_sofa_view_record( 'front', $base, is_string( $mask ) ? $mask : '', $width, $height );

	if ( $cushion_mask_id ) {
		$cushion_url = wp_get_attachment_image_url( $cushion_mask_id, 'full' );

		if ( is_string( $cushion_url ) && '' !== $cushion_url ) {
			$record['cushion'] = $cushion_url;
		}
	}

	return array( $record );
}

/**
 * Mask file for a view, or an empty string when the product has none.
 * mask-upholstery.png wins. The older {view}-mask.png is the fallback.
 * A missing file is not turned into a URL, so the browser never requests it.
 *
 * @param string $slug Product slug.
 * @param string $view View id.
 * @return string Absolute path, or empty.
 */
function bashaer_sofa_mask_file( $slug, $view ) {
	$slug = sanitize_title( (string) $slug );
	$view = sanitize_key( (string) $view );
	$dir  = bashaer_sofa_asset_path( $slug );

	if ( '' === $slug || '' === $view || '' === $dir || ! is_dir( $dir ) ) {
		return '';
	}

	$names = array(
		'mask-upholstery.png',
		$view . '-mask-upholstery.png',
		$view . '-mask.png',
	);

	foreach ( $names as $name ) {
		$path = $dir . '/' . $name;

		if ( file_exists( $path ) ) {
			return $path;
		}
	}

	return '';
}

/**
 * Black and white frame photos for a product that has both.
 *
 * @param string $slug Product slug.
 * @return array<int, array<string, mixed>>
 */
function bashaer_sofa_frame_files( $slug ) {
	$slug = sanitize_title( (string) $slug );
	$dir  = bashaer_sofa_asset_path( $slug );

	if ( '' === $slug || '' === $dir || ! is_dir( $dir ) ) {
		return array();
	}

	$frames = array();

	foreach ( array( 'black' => 'frame_black', 'white' => 'frame_white' ) as $id => $label_key ) {
		$base = $dir . '/front-base-' . $id . '-frame.webp';
		$mask = $dir . '/front-mask-' . $id . '-frame.png';

		if ( ! is_file( $base ) || ! is_file( $mask ) ) {
			return array();
		}

		$size    = bashaer_sofa_image_size( $base );
		$btime   = filemtime( $base );
		$mtime   = filemtime( $mask );
		$cushion = $dir . '/front-cushion-' . $id . '-frame.png';
		$shell   = $dir . '/front-shell-' . $id . '-frame.png';
		$ctime   = is_file( $cushion ) ? filemtime( $cushion ) : false;
		$stime   = is_file( $shell ) ? filemtime( $shell ) : false;

		$frames[] = array(
			'id'      => $id,
			'label'   => bashaer_sofa_string( $label_key ),
			'base'    => add_query_arg( 'v', false === $btime ? '1' : (string) $btime, bashaer_sofa_asset_url( $slug . '/front-base-' . $id . '-frame.webp' ) ),
			'mask'    => add_query_arg( 'v', false === $mtime ? '1' : (string) $mtime, bashaer_sofa_asset_url( $slug . '/front-mask-' . $id . '-frame.png' ) ),
			'cushion' => false === $ctime ? '' : add_query_arg( 'v', (string) $ctime, bashaer_sofa_asset_url( $slug . '/front-cushion-' . $id . '-frame.png' ) ),
			'shell'   => false === $stime ? '' : add_query_arg( 'v', (string) $stime, bashaer_sofa_asset_url( $slug . '/front-shell-' . $id . '-frame.png' ) ),
			'width'   => $size[0],
			'height'  => $size[1],
		);
	}

	return $frames;
}

/**
 * Frame chosen in the query, or black when the product has frame photos.
 *
 * @param array<string, mixed> $view View row.
 * @return array<string, mixed>|null
 */
function bashaer_sofa_active_frame( $view ) {
	if ( empty( $view['frames'] ) || ! is_array( $view['frames'] ) ) {
		return null;
	}

	$raw = isset( $_GET['bsc_frame'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['bsc_frame'] ) ) ) : 'black'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display preference, revalidated on add to cart.
	$raw = ltrim( $raw, '#' );

	if ( preg_match( '/^[0-9a-f]{6}$/', $raw ) && function_exists( 'bsc_v2_luminance' ) ) {
		$raw = bsc_v2_luminance( '#' . $raw ) >= 195 ? 'white' : 'black';
	} else {
		$raw = sanitize_key( $raw );
		$raw = 'white' === $raw ? 'white' : 'black';
	}

	foreach ( $view['frames'] as $frame ) {
		if ( is_array( $frame ) && isset( $frame['id'] ) && $frame['id'] === $raw ) {
			return $frame;
		}
	}

	return $view['frames'][0];
}

/**
 * Point a view at its selected frame photo.
 *
 * @param array<string, mixed> $view View row.
 * @return array<string, mixed>
 */
function bashaer_sofa_view_with_frame( $view ) {
	$frame = bashaer_sofa_active_frame( $view );

	if ( ! is_array( $frame ) ) {
		return $view;
	}

	$view['base']    = $frame['base'];
	$view['mask']    = $frame['mask'];
	$view['cushion'] = isset( $frame['cushion'] ) ? (string) $frame['cushion'] : '';
	$view['shell']   = isset( $frame['shell'] ) ? (string) $frame['shell'] : '';
	$view['width']   = $frame['width'];
	$view['height']  = $frame['height'];
	$view['frame']   = $frame['id'];

	return $view;
}

/**
 * Public URL for a mask that exists on disk.
 *
 * @param string $slug Product slug.
 * @param string $view View id.
 * @return string
 */
function bashaer_sofa_mask_url( $slug, $view ) {
	$path = bashaer_sofa_mask_file( $slug, $view );

	if ( '' === $path ) {
		return '';
	}

	$mtime = filemtime( $path );

	return add_query_arg(
		'v',
		false === $mtime ? '1' : (string) $mtime,
		bashaer_sofa_asset_url( sanitize_title( (string) $slug ) . '/' . basename( $path ) )
	);
}

/**
 * Views found under assets/sofas/{slug}/. A base photo is enough.
 * Without a mask the canvas segments the cloth and does not request a file.
 *
 * @param string $slug Product slug.
 * @return array<int, array<string, mixed>>
 */
function bashaer_sofa_disk_views( $slug ) {
	$slug = sanitize_title( (string) $slug );
	$dir  = bashaer_sofa_asset_path( $slug );

	if ( '' === $slug || ! is_dir( $dir ) ) {
		return array();
	}

	$files = glob( $dir . '/*-base.webp' );
	$views = array();

	if ( ! is_array( $files ) ) {
		return array();
	}

	foreach ( $files as $base_path ) {
		$name = basename( (string) $base_path );

		if ( ! preg_match( '/^([a-z0-9_-]+)-base\.webp$/', $name, $match ) ) {
			continue;
		}

		$size    = bashaer_sofa_image_size( $base_path );
		$mtime   = filemtime( $base_path );
		$version = false === $mtime ? '1' : (string) $mtime;
		$record  = bashaer_sofa_view_record(
			$match[1],
			add_query_arg( 'v', $version, bashaer_sofa_asset_url( $slug . '/' . $name ) ),
			bashaer_sofa_mask_url( $slug, $match[1] ),
			$size[0],
			$size[1]
		);

		foreach ( array( 'cushion', 'shell' ) as $part ) {
			$part_path = $dir . '/' . $match[1] . '-' . $part . '.png';

			if ( ! is_file( $part_path ) ) {
				continue;
			}

			$part_time       = filemtime( $part_path );
			$record[ $part ] = add_query_arg(
				'v',
				false === $part_time ? '1' : (string) $part_time,
				bashaer_sofa_asset_url( $slug . '/' . $match[1] . '-' . $part . '.png' )
			);
		}

		if ( 'front' === $match[1] ) {
			$frames = bashaer_sofa_frame_files( $slug );

			if ( $frames ) {
				$record['frames'] = $frames;
			}
		}

		$views[] = $record;
	}

		usort(
		$views,
		static function ( $left, $right ) {
			$left_front  = 'front' === $left['id'];
			$right_front = 'front' === $right['id'];

			if ( $left_front !== $right_front ) {
				return $left_front ? -1 : 1;
			}

			return strcmp( (string) $left['id'], (string) $right['id'] );
		}
	);

	return $views;
}

/**
 * Meta images, then the on-disk mask pair, then nothing.
 *
 * @param WC_Product $product Product.
 * @return array<int, array<string, mixed>>
 */
function bashaer_sofa_resolved_views( $product ) {
	$meta = bashaer_sofa_meta_views( $product );

	if ( $meta ) {
		return $meta;
	}

	return bashaer_sofa_disk_views( $product->get_slug() );
}

/**
 * Furniture child category, used when a product has no model-group meta.
 *
 * @param int $product_id Product id.
 * @return string
 */
function bashaer_sofa_subcategory_slug( $product_id ) {
	$terms = get_the_terms( $product_id, 'product_cat' );

	if ( ! is_array( $terms ) ) {
		return '';
	}

	$furniture = get_term_by( 'slug', 'furniture', 'product_cat' );
	$parent    = $furniture instanceof WP_Term ? (int) $furniture->term_id : 0;

	foreach ( $terms as $term ) {
		if ( $term instanceof WP_Term && 'furniture' !== $term->slug && $parent && (int) $term->parent === $parent ) {
			return $term->slug;
		}
	}

	foreach ( $terms as $term ) {
		if ( $term instanceof WP_Term && 'furniture' !== $term->slug ) {
			return $term->slug;
		}
	}

	return '';
}

/**
 * Model family for the switcher.
 *
 * Post meta wins. Otherwise products that share a furniture subcategory
 * share a switcher. The catalog group is only used when a product has neither.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_sofa_product_group( $product ) {
	$meta = get_post_meta( $product->get_id(), '_bsc_model_group', true );
	$meta = is_string( $meta ) ? sanitize_title( $meta ) : '';

	if ( '' !== $meta ) {
		return $meta;
	}

	$subcategory = bashaer_sofa_subcategory_slug( $product->get_id() );

	if ( '' !== $subcategory ) {
		return $subcategory;
	}

	$catalog = bashaer_sofa_model( $product->get_slug() );

	return is_array( $catalog ) && ! empty( $catalog['group'] ) ? (string) $catalog['group'] : '';
}

/**
 * Published customizable products that share a model group.
 *
 * @param WC_Product $product Current product.
 * @return WC_Product[]
 */
function bashaer_sofa_group_products( $product ) {
	$product = bashaer_sofa_root_product( $product );

	if ( ! $product instanceof WC_Product ) {
		return array();
	}

	$group = bashaer_sofa_product_group( $product );

	if ( '' === $group ) {
		return array( $product );
	}

	$ids = array( $product->get_id() );
	$meta_ids = get_posts(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => 40,
			'fields'                 => 'ids',
			'orderby'                => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_key'               => '_bsc_model_group',
			'meta_value'             => $group,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	if ( is_array( $meta_ids ) ) {
		$ids = array_merge( $ids, $meta_ids );
	}

	$term = get_term_by( 'slug', $group, 'product_cat' );

	if ( $term instanceof WP_Term ) {
		$tax_ids = get_posts(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => 40,
				'fields'                 => 'ids',
				'orderby'                => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one furniture child, capped at 40.
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => array( (int) $term->term_id ),
					),
				),
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		if ( is_array( $tax_ids ) ) {
			$ids = array_merge( $ids, $tax_ids );
		}
	}

	foreach ( bashaer_sofa_models() as $candidate ) {
		if ( ( isset( $candidate['group'] ) ? (string) $candidate['group'] : '' ) !== $group ) {
			continue;
		}

		$post = get_page_by_path( $candidate['slug'], OBJECT, 'product' );

		if ( $post instanceof WP_Post && 'publish' === $post->post_status ) {
			$ids[] = (int) $post->ID;
		}
	}

	$products = array();

	foreach ( array_values( array_unique( array_map( 'intval', $ids ) ) ) as $id ) {
		$item = wc_get_product( $id );

		if ( ! $item instanceof WC_Product || 'publish' !== $item->get_status() ) {
			continue;
		}

		if ( bashaer_sofa_product_group( $item ) !== $group || ! is_array( bashaer_sofa_model_for_product( $item ) ) ) {
			continue;
		}

		$products[] = $item;
	}

	usort(
		$products,
		static function ( $left, $right ) {
			$order = (int) $left->get_menu_order() <=> (int) $right->get_menu_order();

			if ( 0 !== $order ) {
				return $order;
			}

			return strcasecmp( $left->get_name(), $right->get_name() );
		}
	);

	return $products;
}

/**
 * Thumbnail for a model card. The room photograph leads when the product has one.
 *
 * @param WC_Product          $product Product.
 * @param array<string, mixed> $model   Resolved model.
 * @return string
 */
function bashaer_sofa_product_thumb_url( $product, $model ) {
	$image = $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) : '';

	if ( is_string( $image ) && '' !== $image ) {
		return $image;
	}

	$gallery = $product->get_gallery_image_ids();

	if ( ! empty( $gallery[0] ) ) {
		$room = wp_get_attachment_image_url( (int) $gallery[0], 'woocommerce_thumbnail' );

		if ( is_string( $room ) && '' !== $room ) {
			return $room;
		}
	}

	if ( ! empty( $model['thumb'] ) ) {
		return (string) $model['thumb'];
	}

	return isset( $model['views'][0]['base'] ) ? (string) $model['views'][0]['base'] : '';
}

/**
 * Absolute path of a file under assets/sofas/.
 *
 * @param string $relative Path inside assets/sofas.
 * @return string
 */
function bashaer_sofa_asset_path( $relative ) {
	$relative = ltrim( str_replace( '\\', '/', (string) $relative ), '/' );

	return BASHAER_SOFA_DIR . 'assets/sofas/' . $relative;
}

/**
 * Public URL of a file under assets/sofas/.
 *
 * @param string $relative Path inside assets/sofas.
 * @return string
 */
function bashaer_sofa_asset_url( $relative ) {
	$relative = ltrim( str_replace( '\\', '/', (string) $relative ), '/' );

	return BASHAER_SOFA_URL . 'assets/sofas/' . $relative;
}

/**
 * Optional full-colour photos, one per swatch. Missing files stay on the mask tint.
 *
 * @param string $slug Product slug.
 * @return array<string, string> Swatch id => image URL.
 */
function bashaer_sofa_color_variants( $slug ) {
	$slug     = sanitize_title( (string) $slug );
	$variants = array();

	if ( '' === $slug ) {
		return $variants;
	}

	foreach ( bashaer_sofa_swatches() as $swatch ) {
		$relative = $slug . '/' . $swatch['id'] . '.webp';
		$path     = bashaer_sofa_asset_path( $relative );

		if ( ! file_exists( $path ) ) {
			continue;
		}

		$mtime = filemtime( $path );
		$variants[ $swatch['id'] ] = add_query_arg( 'v', false === $mtime ? '1' : (string) $mtime, bashaer_sofa_asset_url( $relative ) );
	}

	return $variants;
}

/**
 * Pixel size of a png, jpeg or webp, without GD.
 *
 * @param string $path Absolute path.
 * @return array{0: int, 1: int}
 */
function bashaer_sofa_image_size( $path ) {
	$size = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- fallback parser below.

	if ( is_array( $size ) && ! empty( $size[0] ) && ! empty( $size[1] ) ) {
		return array( (int) $size[0], (int) $size[1] );
	}

	$handle = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen

	if ( ! $handle ) {
		return array( 1, 1 );
	}

	$header = fread( $handle, 32 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	if ( ! is_string( $header ) || strlen( $header ) < 24 ) {
		return array( 1, 1 );
	}

	if ( "\x89PNG\r\n\x1a\n" === substr( $header, 0, 8 ) ) {
		return array(
			unpack( 'N', substr( $header, 16, 4 ) )[1],
			unpack( 'N', substr( $header, 20, 4 ) )[1],
		);
	}

	if ( 'RIFF' === substr( $header, 0, 4 ) && 'WEBP' === substr( $header, 8, 4 ) && 'VP8X' === substr( $header, 12, 4 ) && strlen( $header ) >= 30 ) {
		$width  = unpack( 'V', substr( $header, 24, 3 ) . "\x00" )[1] + 1;
		$height = unpack( 'V', substr( $header, 27, 3 ) . "\x00" )[1] + 1;

		return array( (int) $width, (int) $height );
	}

	return array( 1, 1 );
}

/**
 * Category slugs a catalog row is allowed to use.
 *
 * @param array<string, mixed> $row Model row.
 * @return string[]
 */
function bashaer_sofa_model_categories( $row ) {
	$allowed = array( 'furniture', 'sofas', 'armchairs', 'hanging-chairs' );
	$slugs   = array();

	foreach ( isset( $row['categories'] ) && is_array( $row['categories'] ) ? $row['categories'] : array() as $slug ) {
		$slug = sanitize_title( (string) $slug );

		if ( in_array( $slug, $allowed, true ) ) {
			$slugs[] = $slug;
		}
	}

	return array_values( array_unique( $slugs ) );
}

/**
 * Fabric sofa ids shipped in uploads/fabric_sofas.
 *
 * @return string[]
 */
function bashaer_sofa_fabric_ids() {
	return array( '3', '4', '5', '6', '7', '10', '11', '27', '31' );
}

/**
 * Whether this id is one of the nine fabric sofas.
 *
 * @param string $id Sofa id.
 * @return bool
 */
function bashaer_sofa_fabric_id_allowed( $id ) {
	return in_array( (string) $id, bashaer_sofa_fabric_ids(), true );
}

/**
 * Directory of the fabric sofa pack.
 *
 * @return string
 */
function bashaer_sofa_fabric_dir() {
	$upload = trailingslashit( WP_CONTENT_DIR ) . 'uploads/fabric_sofas/';

	if ( is_dir( $upload . 'base' ) ) {
		return $upload;
	}

	return BASHAER_SOFA_DIR . 'assets/fabric_sofas/';
}

/**
 * Public URL of the fabric sofa pack, with a trailing slash.
 *
 * @return string
 */
function bashaer_sofa_fabric_url() {
	$upload = trailingslashit( WP_CONTENT_DIR ) . 'uploads/fabric_sofas/';

	if ( is_dir( $upload . 'base' ) ) {
		return trailingslashit( content_url( 'uploads/fabric_sofas' ) );
	}

	return trailingslashit( BASHAER_SOFA_URL . 'assets/fabric_sofas' );
}

/**
 * One catalog row backed by base, mask and shading PNGs.
 *
 * @param array<string, mixed> $row     products.json row.
 * @param string               $slug    Product slug.
 * @param string               $sofa_id Sofa id.
 * @return array<string, mixed>|null
 */
function bashaer_sofa_fabric_model_from_row( $row, $slug, $sofa_id ) {
	$dir        = bashaer_sofa_fabric_dir();
	$base_path  = $dir . 'base/' . $sofa_id . '.webp';
	$mask_path  = $dir . 'masks/' . $sofa_id . '_mask.png';
	$shade_path = $dir . 'shading/' . $sofa_id . '_shading.png';

	if ( ! file_exists( $base_path ) || ! file_exists( $mask_path ) || ! file_exists( $shade_path ) ) {
		return null;
	}

	$url     = bashaer_sofa_fabric_url();
	$mtime   = filemtime( $base_path );
	$version = false === $mtime ? '1' : (string) $mtime;
	$view    = bashaer_sofa_view_record(
		'front',
		add_query_arg( 'v', $version, $url . 'base/' . $sofa_id . '.webp' ),
		add_query_arg( 'v', $version, $url . 'masks/' . $sofa_id . '_mask.png' ),
		1264,
		1264
	);
	$view['shading'] = add_query_arg( 'v', $version, $url . 'shading/' . $sofa_id . '_shading.png' );

	$group = isset( $row['group'] ) ? sanitize_title( (string) $row['group'] ) : 'sofas';
	$price = isset( $row['price'] ) && is_numeric( $row['price'] ) ? (string) absint( $row['price'] ) : '';

	return array(
		'slug'        => $slug,
		'sofaId'      => $sofa_id,
		'name'        => sanitize_text_field( (string) $row['name'] ),
		'seatNote'    => isset( $row['seatNote'] ) ? sanitize_text_field( (string) $row['seatNote'] ) : '',
		'group'       => '' !== $group ? $group : 'sofas',
		'swatchLabel' => isset( $row['swatchLabel'] ) ? sanitize_text_field( (string) $row['swatchLabel'] ) : '',
		'price'       => $price,
		'categories'  => bashaer_sofa_model_categories( $row ),
		'views'       => array( $view ),
		'thumb'       => $view['base'],
		'thumb_path'  => $base_path,
	);
}

/**
 * Models from assets/products.json.
 *
 * A row is used only when its base, mask and thumbnail files exist.
 * price is the PKR amount stored on a newly created product. Existing
 * products keep whatever price they already have.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_sofa_models() {
	static $models = null;

	if ( is_array( $models ) ) {
		return $models;
	}

	$models = array();
	$path   = BASHAER_SOFA_DIR . 'assets/products.json';
	$raw    = file_exists( $path ) ? file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$data   = is_string( $raw ) ? json_decode( $raw, true ) : null;
	$rows   = isset( $data['models'] ) && is_array( $data['models'] ) ? $data['models'] : array();

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) || empty( $row['slug'] ) || empty( $row['name'] ) ) {
			continue;
		}

		$slug    = sanitize_title( (string) $row['slug'] );
		$sofa_id = isset( $row['sofaId'] ) ? (string) absint( $row['sofaId'] ) : '';

		if ( '' === $slug || ! bashaer_sofa_fabric_id_allowed( $sofa_id ) ) {
			continue;
		}

		$fabric = bashaer_sofa_fabric_model_from_row( $row, $slug, $sofa_id );

		if ( is_array( $fabric ) ) {
			$models[] = $fabric;
		}
	}

	return $models;
}

/**
 * One model by slug.
 *
 * @param string $slug Model slug.
 * @return array<string, mixed>|null
 */
function bashaer_sofa_model( $slug ) {
	$slug = sanitize_title( (string) $slug );

	foreach ( bashaer_sofa_models() as $model ) {
		if ( $model['slug'] === $slug ) {
			return $model;
		}
	}

	return null;
}

/**
 * Model row for a product, matched by slug.
 *
 * @param mixed $product Product.
 * @return array<string, mixed>|null
 */
function bashaer_sofa_model_for_product( $product ) {
	$product = bashaer_sofa_root_product( $product );

	if ( ! $product instanceof WC_Product ) {
		return null;
	}

	$catalog = bashaer_sofa_model( $product->get_slug() );

	if ( ! is_array( $catalog ) || empty( $catalog['sofaId'] ) ) {
		return null;
	}

	$catalog['name']  = $product->get_name();
	$catalog['price'] = (string) $product->get_price();

	return $catalog;
}

/**
 * Whether this product should render the customizer.
 *
 * Category Sofas, and a model that has base, mask and thumbnail files.
 *
 * @param mixed $product Product.
 * @return bool
 */
function bashaer_sofa_is_product( $product ) {
	if ( ! $product instanceof WC_Product || ! taxonomy_exists( 'product_cat' ) ) {
		return false;
	}

	$id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
	$checked = $id === $product->get_id() ? $product : wc_get_product( $id );

	if ( ! $checked instanceof WC_Product ) {
		return false;
	}

	return is_array( bashaer_sofa_model_for_product( $checked ) );
}

/**
 * Product URL with the active swatch, so a furniture card opens on a colour.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_sofa_product_color_url( $product ) {
	$url = $product instanceof WC_Product ? $product->get_permalink() : '';

	if ( ! $product instanceof WC_Product || ! bashaer_sofa_is_product( $product ) ) {
		return $url;
	}

	if ( function_exists( 'bsc_v2_color_query_args' ) ) {
		return add_query_arg( bsc_v2_color_query_args( $product ), $url );
	}

	$color = bashaer_sofa_requested_color( $product );

	if ( empty( $color['hex'] ) ) {
		return $url;
	}

	return add_query_arg( 'bsc_color', ltrim( (string) $color['hex'], '#' ), $url );
}

/**
 * Category "Sofas", whether its slug is sofas or only the name matches.
 *
 * @param int $product_id Product id.
 * @return bool
 */
function bashaer_sofa_in_sofas( $product_id ) {
	if ( has_term( 'sofas', 'product_cat', $product_id ) ) {
		return true;
	}

	$terms = get_the_terms( $product_id, 'product_cat' );

	if ( ! is_array( $terms ) ) {
		return false;
	}

	foreach ( $terms as $term ) {
		if ( $term instanceof WP_Term && ( 'sofas' === $term->slug || 'Sofas' === $term->name ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Character length, with or without mbstring.
 *
 * @param string $text Text.
 * @return int
 */
function bashaer_sofa_strlen( $text ) {
	return function_exists( 'mb_strlen' ) ? (int) mb_strlen( $text ) : strlen( $text );
}

/**
 * WhatsApp number already used by the floating button.
 *
 * @return string
 */
function bashaer_sofa_whatsapp_number() {
	$number = function_exists( 'bashaer_whatsapp_number' )
		? bashaer_whatsapp_number()
		: get_theme_mod( 'bashaer_whatsapp_number', '923338357036' );
	$number = preg_replace( '/\D/', '', (string) $number );

	return is_string( $number ) ? $number : '';
}

/**
 * Click-to-chat link for one sofa and colour.
 *
 * @param string $model_name Model name.
 * @param string $color_name Colour name.
 * @param string $hex        #RRGGBB.
 * @param string $page_url   Page URL.
 * @return string
 */
function bashaer_sofa_whatsapp_link( $model_name, $color_name, $hex, $page_url ) {
	$number = bashaer_sofa_whatsapp_number();

	if ( '' === $number ) {
		return '';
	}

	$text = sprintf( bashaer_sofa_string( 'whatsapp_text' ), $model_name, $color_name, $hex, $page_url );

	return 'https://wa.me/' . $number . '?text=' . rawurlencode( $text );
}

/**
 * Public or preview URL for a sofa product.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_sofa_product_url( $product ) {
	if ( 'publish' === $product->get_status() ) {
		return (string) get_permalink( $product->get_id() );
	}

	$preview = get_preview_post_link( $product->get_id() );

	return $preview ? (string) $preview : (string) get_permalink( $product->get_id() );
}

/**
 * Alt text, for example "5-Seater L-Sectional sofa in Emerald".
 *
 * @param string $name  Model name.
 * @param string $color Colour name.
 * @return string
 */
function bashaer_sofa_alt_text( $name, $color ) {
	$label = $name;

	if ( ! preg_match( '/sofa|chair|swing/i', $name ) ) {
		$label .= ' sofa';
	}

	return sprintf( bashaer_sofa_string( 'alt' ), $label, $color );
}
