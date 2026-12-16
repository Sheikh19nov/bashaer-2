<?php
/**
 * Plugin Name: Bashaer Catalog
 * Description: Creates the Shoes, Bags, and Household product categories with sample products so the homepage category grid shows all four departments. Trigger: visit /?bashaer_catalog_sync=d3f9a2 (one-time, admin only).
 * Version: 1.0.0
 * Author: Bashaer
 * Requires Plugins: woocommerce
 *
 * @package Bashaer_Catalog
 */

defined( 'ABSPATH' ) || exit;

/* -----------------------------------------------------------------------
 * Product data
 * -------------------------------------------------------------------- */

/**
 * Shoes – top-level category with two sub-groups.
 *
 * Images are picked from content/shoes at the project root.
 * Older installs kept the same files in /shoes/.
 *
 * @return string
 */
function bashaer_catalog_shoes_dir() {
	$project_root = dirname( WP_CONTENT_DIR, 3 );
	$candidates   = array(
		$project_root . '/content/shoes/',
		$project_root . '/shoes/',
		WP_CONTENT_DIR . '/../../../shoes/',
		WP_CONTENT_DIR . '/../../shoes/',
		WP_CONTENT_DIR . '/../shoes/',
	);

	foreach ( $candidates as $dir ) {
		if ( is_dir( $dir ) ) {
			return $dir;
		}
	}

	return $project_root . '/content/shoes/';
}

function bashaer_catalog_shoes() {
	$shoes_dir = bashaer_catalog_shoes_dir();

	return array(
		array(
			'slug'        => 'massimo-dutti-brown-boots',
			'name'        => 'Massimo Dutti Brown Lug-Sole Boots',
			'price'       => '12500',
			'short'       => '<p>Premium lug-sole leather boots by Massimo Dutti. Crafted for all-day comfort.</p>',
			'description' => '<p>These brown lug-sole boots combine Massimo Dutti quality leather with a chunky lug sole for a bold, contemporary look. Available in limited quantities.</p>',
			'categories'  => array( 'shoes' ),
			'local_image' => $shoes_dir . '001 Massimo Dutti brown lug-sole boots.webp',
		),
		array(
			'slug'        => 'zara-black-plain-oxford',
			'name'        => 'Zara Black Plain-Toe Oxford',
			'price'       => '7900',
			'short'       => '<p>Classic plain-toe oxford in polished black leather.</p>',
			'description' => '<p>A wardrobe essential. The Zara black plain-toe oxford works with suits and smart-casual outfits alike. Leather upper, leather sole.</p>',
			'categories'  => array( 'shoes' ),
			'local_image' => $shoes_dir . '002 Zara black plain-toe oxford.webp',
		),
		array(
			'slug'        => 'zara-brown-leather-oxford',
			'name'        => 'Zara Brown Leather Oxford',
			'price'       => '8200',
			'short'       => '<p>Rich brown leather oxford with a classic silhouette.</p>',
			'description' => '<p>Made from premium leather, this brown oxford features a rounded toe, full lace-up closure, and a classic leather sole.</p>',
			'categories'  => array( 'shoes' ),
			'local_image' => $shoes_dir . '004 Zara brown leather oxford.webp',
		),
		array(
			'slug'        => 'zara-brown-suede-penny-loafer',
			'name'        => 'Zara Brown Suede Penny Loafer',
			'price'       => '9500',
			'short'       => '<p>Timeless suede penny loafer in warm brown.</p>',
			'description' => '<p>The penny loafer is one of the most versatile shoes in menswear. This suede version from Zara adds a laid-back luxe feel to any outfit.</p>',
			'categories'  => array( 'shoes' ),
			'local_image' => $shoes_dir . '006 Zara brown suede penny loafer.webp',
		),
		array(
			'slug'        => 'massimo-dutti-white-leather-sneakers',
			'name'        => 'Massimo Dutti White Leather Sneakers',
			'price'       => '10500',
			'short'       => '<p>Clean white leather sneakers with a minimal design.</p>',
			'description' => '<p>Premium leather upper with a clean white finish. Cushioned insole, rubber outsole. A versatile pair that goes with everything.</p>',
			'categories'  => array( 'shoes' ),
			'local_image' => $shoes_dir . '034 Massimo Dutti white leather sneakers.webp',
		),
		array(
			'slug'        => 'zara-brown-chelsea-boot',
			'name'        => 'Zara Brown Leather Chelsea Boot',
			'price'       => '11900',
			'short'       => '<p>Streamlined leather chelsea boot in warm brown.</p>',
			'description' => '<p>The Chelsea boot is a wardrobe staple. Smooth leather upper, elastic side panels, and a stacked leather heel. Easy to dress up or down.</p>',
			'categories'  => array( 'shoes' ),
			'local_image' => $shoes_dir . '021 Zara brown leather chelsea boot.webp',
		),
		array(
			'slug'        => 'zara-brown-double-monk-strap',
			'name'        => 'Zara Brown Double Monk-Strap',
			'price'       => '9800',
			'short'       => '<p>Sophisticated double monk-strap in smooth brown leather.</p>',
			'description' => '<p>Two adjustable buckle straps, a slightly squared toe, and a leather sole make this monk-strap a standout in dress-shoe territory.</p>',
			'categories'  => array( 'shoes' ),
			'local_image' => $shoes_dir . '022 Zara brown double monk-strap.webp',
		),
		array(
			'slug'        => 'zara-white-chunky-sneakers',
			'name'        => 'Zara White Chunky Sneakers',
			'price'       => '6900',
			'short'       => '<p>Statement chunky sneakers in clean white.</p>',
			'description' => '<p>Bold chunky sole, mixed-material upper, and a clean all-white look. These sneakers add instant edge to any casual outfit.</p>',
			'categories'  => array( 'shoes' ),
			'local_image' => $shoes_dir . '048 Zara white chunky sneakers.webp',
		),
	);
}

/**
 * Bags – products for the Bags top-level category.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_catalog_bags() {
	return array(
		array(
			'slug'        => 'bashaer-leather-tote',
			'name'        => 'Bashaer Leather Tote',
			'price'       => '8500',
			'short'       => '<p>Spacious everyday tote in full-grain leather.</p>',
			'description' => '<p>Carry everything you need in style. Full-grain leather exterior, canvas lining, interior zip pocket, and two open slip pockets. Fits a 15-inch laptop.</p>',
			'categories'  => array( 'bags' ),
			'local_image' => '',
		),
		array(
			'slug'        => 'bashaer-crossbody-bag',
			'name'        => 'Bashaer Crossbody Bag',
			'price'       => '5900',
			'short'       => '<p>Compact crossbody with an adjustable leather strap.</p>',
			'description' => '<p>Clean lines, a zip-top closure, and an adjustable shoulder strap. Interior: one zip compartment, two open pockets. Available in black and camel.</p>',
			'categories'  => array( 'bags' ),
			'local_image' => '',
		),
		array(
			'slug'        => 'bashaer-suede-clutch',
			'name'        => 'Bashaer Suede Clutch',
			'price'       => '3800',
			'short'       => '<p>Elegant suede evening clutch with a gold clasp.</p>',
			'description' => '<p>Soft suede in a rich tan. Gold-tone turn-lock clasp, slip pocket inside. Fits your phone, cards, and essentials. Perfect for evening events.</p>',
			'categories'  => array( 'bags' ),
			'local_image' => '',
		),
		array(
			'slug'        => 'bashaer-leather-shoulder-bag',
			'name'        => 'Bashaer Leather Shoulder Bag',
			'price'       => '7200',
			'short'       => '<p>Structured shoulder bag in pebbled leather.</p>',
			'description' => '<p>Semi-rigid pebbled leather exterior. One main compartment with a zip closure, interior organiser pocket, and a flat back slip pocket. Single top handle and removable strap.</p>',
			'categories'  => array( 'bags' ),
			'local_image' => '',
		),
		array(
			'slug'        => 'bashaer-woven-basket-bag',
			'name'        => 'Bashaer Woven Basket Bag',
			'price'       => '4500',
			'short'       => '<p>Hand-woven basket bag with leather trim.</p>',
			'description' => '<p>Natural rattan weave with vegan leather handles and trim. Perfect for summer days, markets, and beach outings. Comes with a matching zip pouch.</p>',
			'categories'  => array( 'bags' ),
			'local_image' => '',
		),
	);
}

/**
 * Household – products for the Household top-level category.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_catalog_household() {
	return array(
		array(
			'slug'        => 'bashaer-cotton-bedding-set',
			'name'        => 'Cotton Percale Bedding Set',
			'price'       => '6500',
			'short'       => '<p>100% cotton percale duvet cover and pillow cases.</p>',
			'description' => '<p>Crisp, cool, and durable. 200 thread-count percale cotton. Includes one duvet cover and two pillow cases. Available in white, ivory, sage, and dusty pink. Machine washable.</p>',
			'categories'  => array( 'household' ),
			'local_image' => '',
		),
		array(
			'slug'        => 'bashaer-ceramic-dinner-set',
			'name'        => 'Ceramic Dinner Set (12 Piece)',
			'price'       => '9800',
			'short'       => '<p>Hand-dipped ceramic dinner set for four.</p>',
			'description' => '<p>Four dinner plates, four side plates, and four bowls. Reactive glaze gives each piece a unique finish. Dishwasher and microwave safe. Beige, terracotta, or sage.</p>',
			'categories'  => array( 'household' ),
			'local_image' => '',
		),
		array(
			'slug'        => 'bashaer-linen-cushion-covers',
			'name'        => 'Linen Cushion Covers (Set of 4)',
			'price'       => '3200',
			'short'       => '<p>Washed linen cushion covers with hidden zip.</p>',
			'description' => '<p>50 × 50 cm. Pre-washed European linen for a naturally relaxed look. Hidden zip closure. Available in natural, slate blue, terracotta, and sage green.</p>',
			'categories'  => array( 'household' ),
			'local_image' => '',
		),
		array(
			'slug'        => 'bashaer-scented-candle-set',
			'name'        => 'Scented Candle Set',
			'price'       => '2800',
			'short'       => '<p>Set of three hand-poured soy wax candles.</p>',
			'description' => '<p>Three 200 g candles in oud, white musk, and rose water. 100% soy wax, cotton wicks, glass jars. Each candle burns for up to 40 hours. Ideal as a gift.</p>',
			'categories'  => array( 'household' ),
			'local_image' => '',
		),
		array(
			'slug'        => 'bashaer-hand-knotted-rug',
			'name'        => 'Hand-Knotted Wool Rug',
			'price'       => '24000',
			'short'       => '<p>Artisan hand-knotted rug in 100% New Zealand wool.</p>',
			'description' => '<p>160 × 230 cm. Geometric pattern hand-knotted by artisans. Thick pile (15 mm) in warm earthy tones. Comes with an anti-slip pad. Machine washable (cold, gentle).</p>',
			'categories'  => array( 'household' ),
			'local_image' => '',
		),
	);
}

/**
 * All catalog products.
 *
 * @return array<int, array<string, mixed>>
 */
function bashaer_catalog_products() {
	return array_merge(
		bashaer_catalog_shoes(),
		bashaer_catalog_bags(),
		bashaer_catalog_household()
	);
}

/* -----------------------------------------------------------------------
 * Sync trigger (one-time, admin-only URL)
 * -------------------------------------------------------------------- */

/**
 * Run the catalog import when the secret URL is visited.
 */
function bashaer_catalog_maybe_sync() {
	if ( 'done' === get_option( 'bashaer_catalog_v1' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $_GET['bashaer_catalog_sync'] ) || 'd3f9a2' !== $_GET['bashaer_catalog_sync'] ) {
		return;
	}

	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		status_header( 403 );
		exit( 'Forbidden.' );
	}

	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		status_header( 500 );
		exit( 'WooCommerce is not available.' );
	}

	if ( get_transient( 'bashaer_catalog_syncing' ) ) {
		status_header( 409 );
		exit( 'Sync already running.' );
	}

	set_transient( 'bashaer_catalog_syncing', '1', 5 * MINUTE_IN_SECONDS );
	set_time_limit( 300 );

	$result = bashaer_catalog_sync();

	delete_transient( 'bashaer_catalog_syncing' );

	if ( ! empty( $result['ok'] ) ) {
		update_option( 'bashaer_catalog_v1', 'done', false );
	}

	update_option( 'bashaer_catalog_log', $result, false );

	if ( function_exists( 'wc_update_product_lookup_tables' ) ) {
		wc_update_product_lookup_tables();
	}

	// Flush the category tile cache so the new categories appear immediately.
	update_option( 'bashaer_tile_cache_ver', (string) time() );

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	echo wp_json_encode( $result );
	exit;
}
add_action( 'init', 'bashaer_catalog_maybe_sync', 20 );

/* -----------------------------------------------------------------------
 * Core sync logic
 * -------------------------------------------------------------------- */

/**
 * Create all missing categories and products.
 *
 * @return array<string, mixed>
 */
function bashaer_catalog_sync() {
	$log = array(
		'ok'         => true,
		'categories' => array(),
		'products'   => array(),
	);

	// Top-level categories (parent = 0).
	$terms = array(
		'shoes'     => bashaer_catalog_term( 'shoes', 'Shoes', 0, 1 ),
		'bags'      => bashaer_catalog_term( 'bags', 'Bags', 0, 2 ),
		'household' => bashaer_catalog_term( 'household', 'Household', 0, 3 ),
	);

	foreach ( $terms as $slug => $term_id ) {
		$log['categories'][ $slug ] = $term_id;

		if ( ! $term_id ) {
			$log['ok']    = false;
			$log['error'] = "Category '{$slug}' could not be created.";
		}
	}

	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	foreach ( bashaer_catalog_products() as $row ) {
		$entry             = bashaer_catalog_upsert( $row, $terms );
		$log['products'][] = $entry;

		if ( empty( $entry['ok'] ) ) {
			$log['ok'] = false;
		}
	}

	// Re-count terms so hide_empty queries see the new products.
	foreach ( array_filter( $terms ) as $term_id ) {
		wp_update_term_count_now( array( (int) $term_id ), 'product_cat' );
	}

	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients();
	}

	return $log;
}

/* -----------------------------------------------------------------------
 * Helpers
 * -------------------------------------------------------------------- */

/**
 * Find or create a product category.
 *
 * @param string $slug   Term slug.
 * @param string $name   Term display name.
 * @param int    $parent Parent term ID (0 = top level).
 * @param int    $order  Display order (stored in term meta).
 * @return int Term ID, or 0 on failure.
 */
function bashaer_catalog_term( $slug, $name, $parent, $order = 0 ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );

	if ( ! $term instanceof WP_Term ) {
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

		$term_id = (int) $created['term_id'];
		update_term_meta( $term_id, 'order', $order );
		return $term_id;
	}

	// Keep display name and parent up to date.
	$updates = array();

	if ( $term->name !== $name ) {
		$updates['name'] = $name;
	}

	if ( (int) $parent > 0 && (int) $term->parent !== (int) $parent ) {
		$updates['parent'] = (int) $parent;
	}

	if ( ! empty( $updates ) ) {
		wp_update_term( (int) $term->term_id, 'product_cat', $updates );
	}

	// Ensure the order meta is set even on existing terms.
	if ( '' === get_term_meta( (int) $term->term_id, 'order', true ) ) {
		update_term_meta( (int) $term->term_id, 'order', $order );
	}

	return (int) $term->term_id;
}

/**
 * Create or update one product.
 *
 * @param array<string, mixed> $row   Product definition row.
 * @param array<string, int>   $terms Category slug-to-term-ID map.
 * @return array<string, mixed> Log entry for this product.
 */
function bashaer_catalog_upsert( $row, $terms ) {
	$slug = (string) $row['slug'];
	$post = get_page_by_path( $slug, OBJECT, 'product' );

	if ( $post instanceof WP_Post ) {
		$product = wc_get_product( $post );
	} else {
		$product = new WC_Product_Simple();
		$product->set_slug( $slug );
	}

	if ( ! $product instanceof WC_Product ) {
		return array(
			'ok'    => false,
			'slug'  => $slug,
			'error' => 'Product could not be loaded.',
		);
	}

	// Map category slugs to term IDs.
	$cat_ids = array();

	foreach ( (array) $row['categories'] as $category_slug ) {
		if ( ! empty( $terms[ $category_slug ] ) ) {
			$cat_ids[] = (int) $terms[ $category_slug ];
		}
	}

	$product->set_name( (string) $row['name'] );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_short_description( (string) $row['short'] );
	$product->set_description( (string) $row['description'] );
	$product->set_regular_price( (string) $row['price'] );
	$product->set_sale_price( '' );
	$product->set_manage_stock( false );
	$product->set_stock_status( 'instock' );
	$product->set_category_ids( $cat_ids );
	$product->set_reviews_allowed( true );
	$product_id = $product->save();

	if ( ! $product_id ) {
		return array(
			'ok'    => false,
			'slug'  => $slug,
			'error' => 'Product save failed.',
		);
	}

	$image_result = bashaer_catalog_attach_image( (int) $product_id, $row );

	return array(
		'ok'    => $product_id > 0,
		'slug'  => $slug,
		'id'    => (int) $product_id,
		'image' => $image_result,
	);
}

/**
 * Attach a local image to a product if it has none yet.
 *
 * The image path in each product row is absolute. If the file does not exist
 * or is not readable, the product is saved without an image (which is fine —
 * the category tile will fall back to the static theme image).
 *
 * @param int                  $product_id WooCommerce product ID.
 * @param array<string, mixed> $row        Product definition row.
 * @return array<string, mixed> Result info.
 */
function bashaer_catalog_attach_image( $product_id, $row ) {
	$product = wc_get_product( $product_id );

	if ( ! $product instanceof WC_Product ) {
		return array( 'error' => 'Missing product after save.' );
	}

	// Skip if this product already has a featured image.
	if ( $product->get_image_id() > 0 ) {
		return array( 'skipped' => true );
	}

	$local_image = isset( $row['local_image'] ) ? (string) $row['local_image'] : '';

	if ( '' === $local_image || ! is_readable( $local_image ) ) {
		return array( 'skipped' => true, 'reason' => 'no local image' );
	}

	$upload    = wp_upload_dir();
	$filename  = sanitize_file_name( basename( $local_image ) );
	$dest_path = trailingslashit( $upload['path'] ) . $filename;

	// Copy the file into the uploads folder.
	if ( ! copy( $local_image, $dest_path ) ) {
		return array( 'error' => 'copy() failed', 'src' => $local_image );
	}

	$file_type = wp_check_filetype( $dest_path );
	$attach_id = wp_insert_attachment(
		array(
			'post_title'     => $product->get_name(),
			'post_mime_type' => $file_type['type'],
			'post_status'    => 'inherit',
		),
		$dest_path,
		$product_id
	);

	if ( is_wp_error( $attach_id ) || ! $attach_id ) {
		return array( 'error' => 'wp_insert_attachment failed' );
	}

	wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $dest_path ) );

	$product->set_image_id( $attach_id );
	$product->save();

	return array( 'attachment_id' => $attach_id );
}
