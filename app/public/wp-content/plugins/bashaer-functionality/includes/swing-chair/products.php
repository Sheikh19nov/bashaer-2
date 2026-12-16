<?php
/**
 * Publish one shop product for each swing model.
 *
 * The customizer can switch models on a single product. The category still
 * needs its own product for each chair, or those chairs never appear in the shop.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'bashaer_swing_ensure_products', 40 );
add_action( 'init', 'bashaer_swing_refresh_shop_photos', 41 );
add_action( 'init', 'bashaer_swing_purge_catalog_cache', 50 );

/**
 * Drop the cached Swing Chairs page once, so it lists every chair.
 */
function bashaer_swing_purge_catalog_cache() {
	if ( 'swing-9-photos-2' === get_option( 'bashaer_swing_cache_purge' ) ) {
		return;
	}

	$urls = array(
		home_url( '/' ),
		home_url( '/product-category/furniture/' ),
		home_url( '/product-category/furniture/swing-chair/' ),
		home_url( '/product-category/furniture/sofas/' ),
	);

	foreach ( $urls as $url ) {
		do_action( 'litespeed_purge_url', $url );
	}

	do_action( 'litespeed_purge_all' );

	if ( ! headers_sent() ) {
		header( 'X-LiteSpeed-Purge: *' );
	}

	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}

	update_option( 'bashaer_swing_cache_purge', 'swing-9-photos-2', false );
}

/**
 * Create the swing products that are not in the shop yet.
 */
function bashaer_swing_ensure_products() {
	if ( 'swing-models-9' === get_option( 'bashaer_swing_products_seed' ) ) {
		return;
	}

	if ( ! function_exists( 'wc_get_product' ) || ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}

	$category = get_term_by( 'slug', 'swing-chair', 'product_cat' );

	if ( ! $category instanceof WP_Term ) {
		return;
	}

	$category_ids = array( (int) $category->term_id );

	if ( $category->parent ) {
		$category_ids[] = (int) $category->parent;
	}

	$ready = true;

	foreach ( bashaer_swing_missing_products() as $row ) {
		if ( ! bashaer_swing_publish_product( $row, $category_ids ) ) {
			$ready = false;
		}
	}

	if ( $ready ) {
		update_option( 'bashaer_swing_products_seed', 'swing-models-9', false );
	}
}

/**
 * Chairs that should have their own product page.
 *
 * @return array<int, array<string, string|int>>
 */
function bashaer_swing_missing_products() {
	return array(
		array(
			'slug'   => 'teardrop-swing',
			'sku'    => 'SWING-004',
			'name'   => 'Teardrop swing',
			'price'  => 26900,
			'folder' => 'teardrop',
			'frame'  => 'black',
			'size'   => 'Seat about 80 × 70 cm, with stand',
		),
		array(
			'slug'   => 'oval-swing',
			'sku'    => 'SWING-005',
			'name'   => 'Oval swing',
			'price'  => 26900,
			'folder' => 'oval',
			'frame'  => 'black',
			'size'   => 'Seat about 90 × 70 cm, with stand',
		),
		array(
			'slug'   => 'hoop-swing',
			'sku'    => 'SWING-006',
			'name'   => 'Hoop swing',
			'price'  => 32900,
			'folder' => 'hoop',
			'frame'  => 'black',
			'size'   => 'Seat about 120 × 70 cm, with stand',
		),
		array(
			'slug'   => 'macrame-boho-swing',
			'sku'    => 'SWING-007',
			'name'   => 'Macrame boho swing',
			'price'  => 18900,
			'folder' => 'macrame-boho',
			'frame'  => 'black',
			'size'   => 'Hanging seat with canopy',
		),
		array(
			'slug'   => 'macrame-hammock',
			'sku'    => 'SWING-008',
			'name'   => 'Macrame hammock',
			'price'  => 18900,
			'folder' => 'macrame-hammock',
			'frame'  => 'black',
			'size'   => 'Hanging seat',
		),
		array(
			'slug'   => 'rattan-egg-swing',
			'sku'    => 'SWING-009',
			'name'   => 'Rattan egg swing',
			'price'  => 26900,
			'folder' => 'rattan-egg',
			'frame'  => 'black',
			'size'   => 'Seat about 80 × 70 cm, with stand',
		),
	);
}

/**
 * Publish one swing, or leave an existing product alone.
 *
 * @param array<string, string|int> $row          Product row.
 * @param int[]                     $category_ids Category ids.
 * @return bool
 */
function bashaer_swing_publish_product( $row, $category_ids ) {
	$slug = sanitize_title( (string) $row['slug'] );
	$found = get_posts(
		array(
			'name'           => $slug,
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'trash' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	if ( $found ) {
		$existing_id = (int) $found[0];

		if ( 'trash' === get_post_status( $existing_id ) ) {
			wp_untrash_post( $existing_id );
		}

		return true;
	}

	$product = new WC_Product_Simple();
	$product->set_name( (string) $row['name'] );
	$product->set_slug( $slug );
	$product->set_sku( (string) $row['sku'] );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_short_description( '<p>' . esc_html( (string) $row['size'] ) . '</p>' );
	$product->set_description( '<p>' . esc_html__( 'Pick the frame, basket and cushion on this page. Made to order. Cash on delivery across Pakistan.', 'bashaer' ) . '</p>' );
	$product->set_regular_price( (string) absint( $row['price'] ) );
	$product->set_manage_stock( false );
	$product->set_stock_status( 'instock' );
	$product->set_category_ids( $category_ids );
	$product->set_reviews_allowed( true );
	$product_id = $product->save();

	if ( ! $product_id ) {
		return false;
	}

	bashaer_swing_attach_photo( (int) $product_id, (string) $row['folder'], (string) $row['frame'], (string) $row['name'] );

	return true;
}

/**
 * Use the studio photograph as the shop thumbnail.
 *
 * @param int    $product_id Product id.
 * @param string $folder     Asset folder.
 * @param string $frame      black or white.
 * @param string $title      Attachment title.
 */
function bashaer_swing_attach_photo( $product_id, $folder, $frame, $title ) {
	$product = wc_get_product( $product_id );

	if ( ! $product instanceof WC_Product || $product->get_image_id() ) {
		return;
	}

	$frame = 'white' === $frame ? 'white' : 'black';
	$path  = get_theme_file_path( 'assets/swing-chairs/' . sanitize_title( $folder ) . '/base-' . $frame . '.webp' );

	if ( ! is_string( $path ) || ! file_exists( $path ) ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$name = sanitize_title( $folder ) . '-' . $frame . '.webp';
	$tmp  = wp_tempnam( $name );

	if ( ! $tmp || ! copy( $path, $tmp ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
		return;
	}

	$attachment_id = media_handle_sideload(
		array(
			'name'     => $name,
			'tmp_name' => $tmp,
		),
		$product_id,
		$title
	);

	if ( is_wp_error( $attachment_id ) ) {
		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return;
	}

	$product->set_image_id( (int) $attachment_id );
	$product->save();
}

/**
 * Shop photos that were replaced by the upscaled set.
 *
 * These are the category pictures, not the customizer cut-outs.
 *
 * @return array<string, string>
 */
function bashaer_swing_shop_photo_map() {
	return array(
		'swing-chair'         => 'swing-chair.webp',
		'double-seater-swing' => 'double-seater-swing.webp',
		'egg-chair'           => 'egg-chair.webp',
	);
}

/**
 * Fingerprint of the shipped shop photos.
 *
 * @return string
 */
function bashaer_swing_shop_photo_stamp() {
	$parts = array();

	foreach ( bashaer_swing_shop_photo_map() as $file ) {
		$path    = BASHAER_FUNCTIONALITY_PATH . 'assets/swing-shop/' . $file;
		$parts[] = file_exists( $path ) ? $file . ':' . (string) filesize( $path ) : $file . ':0';
	}

	return md5( implode( '|', $parts ) );
}

/**
 * Point the three original swing products at the upscaled photographs.
 */
function bashaer_swing_refresh_shop_photos() {
	$stamp = bashaer_swing_shop_photo_stamp();

	if ( $stamp === get_option( 'bashaer_swing_shop_photo' ) ) {
		return;
	}

	if ( ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	$ready = true;

	foreach ( bashaer_swing_shop_photo_map() as $slug => $file ) {
		$path = BASHAER_FUNCTIONALITY_PATH . 'assets/swing-shop/' . $file;

		if ( ! file_exists( $path ) ) {
			$ready = false;
			continue;
		}

		$post = get_page_by_path( $slug, OBJECT, 'product' );

		if ( ! $post instanceof WP_Post ) {
			$ready = false;
			continue;
		}

		$product = wc_get_product( (int) $post->ID );

		if ( ! $product instanceof WC_Product ) {
			$ready = false;
			continue;
		}

		$attachment_id = bashaer_swing_sideload( (int) $post->ID, $path, $file, $product->get_name() );

		if ( ! $attachment_id ) {
			$ready = false;
			continue;
		}

		$product->set_image_id( $attachment_id );
		$product->save();
	}

	if ( $ready ) {
		update_option( 'bashaer_swing_shop_photo', $stamp, false );
	}
}

/**
 * Copy a local photograph into the media library.
 *
 * @param int    $product_id Product id.
 * @param string $path       Source file.
 * @param string $name       Upload file name.
 * @param string $title      Attachment title.
 * @return int
 */
function bashaer_swing_sideload( $product_id, $path, $name, $title ) {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = wp_tempnam( $name );

	if ( ! $tmp || ! copy( $path, $tmp ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
		return 0;
	}

	$attachment_id = media_handle_sideload(
		array(
			'name'     => $name,
			'tmp_name' => $tmp,
		),
		$product_id,
		$title
	);

	if ( is_wp_error( $attachment_id ) ) {
		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}

		return 0;
	}

	return (int) $attachment_id;
}
