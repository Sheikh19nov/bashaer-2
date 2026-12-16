<?php
/**
 * Sofa and hanging-chair products. An existing product with the same slug
 * keeps its price, status and description. A missing thumbnail is attached.
 *
 * @package Bashaer_Sofa
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'bashaer_sofa_maybe_seed', 30 );

/**
 * Create missing products when products.json changes.
 *
 * Existing products keep their price and status. The stamp stops this from
 * running again once every catalog row has a product.
 */
function bashaer_sofa_maybe_seed() {
	bashaer_sofa_retire_legacy_products();

	$path  = BASHAER_SOFA_DIR . 'assets/products.json';
	$stamp = file_exists( $path ) ? (string) filemtime( $path ) : '0';
	$thumbs = bashaer_sofa_thumb_stamp();

	$products_ready = get_option( 'bashaer_sofa_seed_stamp' ) === $stamp && '1' === get_option( 'bashaer_sofa_seed_ok' );
	$thumbs_ready   = get_option( 'bashaer_sofa_thumb_stamp' ) === $thumbs;

	if ( $products_ready && $thumbs_ready ) {
		return;
	}

	if ( get_transient( 'bashaer_sofa_seeding' ) ) {
		return;
	}

	set_transient( 'bashaer_sofa_seeding', '1', 5 * MINUTE_IN_SECONDS );

	if ( ! $products_ready && bashaer_sofa_ensure_products() ) {
		update_option( 'bashaer_sofa_seed_stamp', $stamp, false );
		update_option( 'bashaer_sofa_seed_ok', '1', false );
		bashaer_sofa_write_seed_status();
	}

	if ( bashaer_sofa_refresh_catalog_thumbs() ) {
		update_option( 'bashaer_sofa_thumb_stamp', $thumbs, false );
	}

	delete_transient( 'bashaer_sofa_seeding' );
}

/**
 * Product slugs from the previous sofa and furniture customizer.
 *
 * @return string[]
 */
function bashaer_sofa_legacy_slugs() {
	return array(
		'armchair-1-seater',
		'sofa-3-seater',
		'l-sectional-5-seater',
		'long-sofa',
		'u-sectional-7-seater',
		'teardrop-egg-chair',
		'macrame-canopy-swing',
		'round-egg-chair',
		'teardrop-hanging-swing',
		'macrame-hoop-swing',
		'patchwork-egg-chair',
		'open-egg-chair',
		'double-metal-swing',
		'carved-crest-armchair',
		'textured-sofa',
		'channel-armchair',
		'box-lounge-armchair',
		'two-tone-lounge-chair',
	);
}

/**
 * Move the previous furniture products to the trash once.
 */
function bashaer_sofa_retire_legacy_products() {
	if ( 'fabric-sofas-1' === get_option( 'bashaer_sofa_legacy_retired' ) ) {
		return;
	}

	if ( ! function_exists( 'wp_trash_post' ) ) {
		return;
	}

	foreach ( bashaer_sofa_legacy_slugs() as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'product' );

		if ( $post instanceof WP_Post && 'trash' !== $post->post_status ) {
			wp_trash_post( (int) $post->ID );
		}
	}

	update_option( 'bashaer_sofa_legacy_retired', 'fabric-sofas-1', false );
}

/**
 * Fingerprint of the catalog thumbnails, so a new photo replaces the live one.
 *
 * @return string
 */
function bashaer_sofa_thumb_stamp() {
	$parts = array();

	foreach ( bashaer_sofa_models() as $model ) {
		$path  = isset( $model['thumb_path'] ) ? (string) $model['thumb_path'] : '';
		$cover = is_string( $path ) ? trailingslashit( dirname( $path ) ) . 'cover.jpg' : '';
		$parts[] = $model['slug'] . ':' . ( is_string( $path ) && file_exists( $path ) ? filemtime( $path ) . ':' . filesize( $path ) : '0' );
		$parts[] = is_string( $cover ) && file_exists( $cover ) ? filemtime( $cover ) . ':' . filesize( $cover ) : '0';
	}

	return md5( implode( '|', $parts ) . '|upscaled' );
}

/**
 * Point each catalog product at its current thumbnail.
 *
 * @return bool
 */
function bashaer_sofa_refresh_catalog_thumbs() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return false;
	}

	foreach ( bashaer_sofa_models() as $model ) {
		$existing = get_page_by_path( $model['slug'], OBJECT, 'product' );

		if ( $existing instanceof WP_Post ) {
			bashaer_sofa_attach_thumbnail( (int) $existing->ID, $model );
		}
	}

	return true;
}

/**
 * Record which drafts exist so the deploy can be checked without wp-admin.
 */
function bashaer_sofa_write_seed_status() {
	$rows = array();

	foreach ( bashaer_sofa_models() as $model ) {
		$post = get_page_by_path( $model['slug'], OBJECT, 'product' );

		if ( ! $post instanceof WP_Post ) {
			continue;
		}

		$product = wc_get_product( $post );

		$rows[] = array(
			'id'     => (int) $post->ID,
			'slug'   => $model['slug'],
			'status' => $product instanceof WC_Product ? $product->get_status() : $post->post_status,
			'price'  => $product instanceof WC_Product ? (string) $product->get_price() : '',
		);
	}

	file_put_contents( BASHAER_SOFA_DIR . 'seed-status.json', wp_json_encode( $rows ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
}

/**
 * Category "Sofas", then one published simple product per ready model.
 *
 * @return bool
 */
function bashaer_sofa_ensure_products() {
	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		return false;
	}

	$term_id = bashaer_sofa_category_id();

	if ( ! $term_id ) {
		return false;
	}

	foreach ( bashaer_sofa_models() as $model ) {
		$existing = get_page_by_path( $model['slug'], OBJECT, 'product' );

		if ( $existing instanceof WP_Post ) {
			bashaer_sofa_attach_thumbnail( (int) $existing->ID, $model );
			continue;
		}

		$category_ids = bashaer_sofa_category_ids_for_model( $model, $term_id );
		$copy         = bashaer_sofa_model_copy( $model );
		$product      = new WC_Product_Simple();
		$product->set_name( $model['name'] );
		$product->set_slug( $model['slug'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_short_description( $copy['short'] );
		$product->set_description( $copy['long'] );
		$product->set_regular_price( (string) $model['price'] );
		$product->set_sale_price( '' );
		$product->set_manage_stock( false );
		$product->set_stock_status( 'instock' );
		$product->set_category_ids( $category_ids );
		$product->set_reviews_allowed( true );
		$product_id = $product->save();

		$saved = get_page_by_path( $model['slug'], OBJECT, 'product' );

		if ( ! $saved instanceof WP_Post || ! $product_id ) {
			return false;
		}

		bashaer_sofa_attach_thumbnail( (int) $product_id, $model );
	}

	return true;
}

/**
 * Term id for the Sofas category. Creates it only when it is missing.
 *
 * @return int
 */
function bashaer_sofa_category_id() {
	$term = get_term_by( 'slug', 'sofas', 'product_cat' );

	if ( ! $term instanceof WP_Term ) {
		$term = get_term_by( 'name', 'Sofas', 'product_cat' );
	}

	if ( $term instanceof WP_Term ) {
		return (int) $term->term_id;
	}

	$created = wp_insert_term( 'Sofas', 'product_cat', array( 'slug' => 'sofas' ) );

	if ( is_wp_error( $created ) || empty( $created['term_id'] ) ) {
		return 0;
	}

	return (int) $created['term_id'];
}

/**
 * Short and long copy for a new product.
 *
 * @param array<string, mixed> $model Model.
 * @return array{short: string, long: string}
 */
function bashaer_sofa_model_copy( $model ) {
	if ( isset( $model['group'] ) && 'hanging' === $model['group'] ) {
		return array(
			'short' => '<p>' . esc_html__( 'Hanging chair. Choose a colour on this page. Made to order, with cash on delivery across Pakistan.', 'bashaer' ) . '</p>',
			'long'  => '<p>' . esc_html__( 'Choose a colour. The woven body and cushions take that colour. Made to order. Cash on delivery across Pakistan.', 'bashaer' ) . '</p>',
		);
	}

	return array(
		'short' => '<p>' . esc_html__( 'Upholstered furniture. Choose a fabric colour on this page. Made to order, with cash on delivery across Pakistan.', 'bashaer' ) . '</p>',
		'long'  => '<p>' . esc_html__( 'Choose an upholstery colour. Made to order. Cash on delivery across Pakistan.', 'bashaer' ) . '</p>',
	);
}

/**
 * Category ids for a new product. Furniture is the parent when a child is created.
 *
 * @param array<string, mixed> $model    Model.
 * @param int                  $fallback Sofas term id.
 * @return int[]
 */
function bashaer_sofa_category_ids_for_model( $model, $fallback ) {
	$names = array(
		'furniture'      => __( 'Furniture', 'bashaer' ),
		'sofas'          => __( 'Sofas', 'bashaer' ),
		'armchairs'      => __( 'Armchairs', 'bashaer' ),
		'hanging-chairs' => __( 'Hanging Chairs', 'bashaer' ),
	);
	$slugs = isset( $model['categories'] ) && is_array( $model['categories'] ) ? $model['categories'] : array();

	if ( ! $slugs ) {
		return array( (int) $fallback );
	}

	$furniture = bashaer_sofa_term_id( 'furniture', $names['furniture'], 0 );
	$ids       = array();

	foreach ( $slugs as $slug ) {
		$parent = ( 'furniture' === $slug ) ? 0 : (int) $furniture;
		$term   = bashaer_sofa_term_id( $slug, $names[ $slug ], $parent );

		if ( $term ) {
			$ids[] = $term;
		}
	}

	return $ids ? $ids : array( (int) $fallback );
}

/**
 * Find or create a product category. An existing term is left where it is.
 *
 * @param string $slug   Term slug.
 * @param string $name   Term name.
 * @param int    $parent Parent used only when the term is created.
 * @return int
 */
function bashaer_sofa_term_id( $slug, $name, $parent ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );

	if ( $term instanceof WP_Term ) {
		return (int) $term->term_id;
	}

	$created = wp_insert_term(
		$name,
		'product_cat',
		array(
			'slug'   => $slug,
			'parent' => (int) $parent,
		)
	);

	if ( is_wp_error( $created ) || empty( $created['term_id'] ) ) {
		return 0;
	}

	return (int) $created['term_id'];
}

/**
 * Use the catalog thumbnail as the product image when none is set.
 *
 * @param int                  $product_id Product id.
 * @param array<string, mixed> $model      Model.
 */
function bashaer_sofa_attach_thumbnail( $product_id, $model ) {
	$product = wc_get_product( $product_id );

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$path = isset( $model['thumb_path'] ) ? (string) $model['thumb_path'] : '';

	if ( '' === $path || ! file_exists( $path ) ) {
		return;
	}

	$cover    = trailingslashit( dirname( $path ) ) . 'cover.jpg';
	$refresh  = isset( $model['group'] ) && in_array( $model['group'], array( 'hanging', 'lounge' ), true );
	$featured = ( $refresh && file_exists( $cover ) ) ? $cover : $path;
	$hover    = ( $featured !== $path ) ? $path : '';
	$hash   = md5_file( $featured ) . ( '' !== $hover ? ':' . md5_file( $hover ) : '' ) . '|2528';
	$stored = (string) get_post_meta( $product_id, '_bashaer_sofa_thumb', true );

	if ( $product->get_image_id() && $stored === $hash ) {
		return;
	}

	$extension     = pathinfo( $featured, PATHINFO_EXTENSION );
	$extension     = is_string( $extension ) && '' !== $extension ? strtolower( $extension ) : 'jpg';
	$attachment_id = bashaer_sofa_sideload( $product_id, $featured, $model['slug'] . '-cover.' . $extension, $product->get_name() );

	if ( ! $attachment_id ) {
		return;
	}

	$product->set_image_id( $attachment_id );

	if ( '' !== $hover ) {
		$hover_id = bashaer_sofa_sideload( $product_id, $hover, $model['slug'] . '-room.jpg', $product->get_name() );

		if ( $hover_id ) {
			$product->set_gallery_image_ids( array( $hover_id ) );
		}
	}

	$product->save();
	update_post_meta( $product_id, '_bashaer_sofa_thumb', $hash );
}

/**
 * Copy a local catalog file into the media library.
 *
 * @param int    $product_id Product id.
 * @param string $path       Source file.
 * @param string $name       File name for the upload.
 * @param string $title      Attachment title.
 * @return int
 */
function bashaer_sofa_sideload( $product_id, $path, $name, $title ) {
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
