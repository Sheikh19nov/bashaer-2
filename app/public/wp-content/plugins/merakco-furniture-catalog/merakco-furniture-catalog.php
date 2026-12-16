<?php
/**
 * Plugin Name: Merakco Furniture Catalog
 * Description: Matches the Furniture category to the Bashaer catalog: Armchairs, Sofas, Swing Chairs, and their products.
 * Version: 1.0.0
 * Author: Merakco
 * Requires Plugins: woocommerce
 *
 * @package Merakco_Furniture_Catalog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sofa models. Checkout stays quote-based; cards show a starting "From" price.
 *
 * @return array<int, array<string, mixed>>
 */
function merakco_furniture_sofas() {
	$short = '<p>Upholstered sofa. Choose a fabric colour on this page. Starting price shown. Final price and dimensions are confirmed before you pay.</p>';
	$long  = '<p>Choose an upholstery colour. Legs and the frame stay as photographed. Starting price is a baseline; size and fabric are confirmed before the order is made.</p>';
	$ids   = array( '3', '4', '5', '6', '7', '10', '11', '27', '31' );
	$rows  = array();
	$base  = content_url( 'uploads/fabric_sofas/base/' );

	foreach ( $ids as $id ) {
		$rows[] = array(
			'slug'        => 'sofa-' . $id,
			'name'        => 'Sofa ' . $id,
			'price'       => '79000',
			'from'        => '79000',
			'short'       => $short,
			'description' => $long,
			'categories'  => array( 'furniture', 'sofas' ),
			'images'      => array( $base . $id . '.png' ),
		);
	}

	return $rows;
}

/**
 * Swing chairs. The card shows "From Rs 18,900", the lowest model price.
 *
 * @return array<int, array<string, mixed>>
 */
function merakco_furniture_swings() {
	return array(
		array(
			'slug'        => 'swing-chair',
			'name'        => 'Ball hanging chair',
			'price'       => '18900',
			'short'       => '<p>Pick the wicker, cushion and frame. Seat about 80 × 70 cm.</p>',
			'description' => '<p>Swing chair.</p><p>Pick a model on the product page: ball hanging chair, double-seater swing, or egg chair. Then choose the wicker, cushion and frame. The price updates as you choose.</p><p>Made to order. Cash on delivery across Pakistan.</p>',
			'categories'  => array( 'furniture', 'swing-chair' ),
			'images'      => array(
				'https://bashaer.pk/wp-content/uploads/2026/10/base-black.webp',
				'https://bashaer.pk/wp-content/uploads/2026/10/swing-natural.jpg',
			),
		),
		array(
			'slug'        => 'double-seater-swing',
			'name'        => 'Double-seater swing',
			'price'       => '32900',
			'short'       => '<p>Pick the wicker, cushion and frame. Seat about 120 × 70 cm, two persons.</p>',
			'description' => '',
			'categories'  => array( 'furniture', 'swing-chair' ),
			'images'      => array(
				'https://bashaer.pk/wp-content/uploads/2026/10/double-seater-swing.webp',
			),
		),
		array(
			'slug'        => 'egg-chair',
			'name'        => 'Egg chair',
			'price'       => '26900',
			'short'       => '<p>Pick the wicker, cushion and frame. Seat about 80 × 70 cm, with stand.</p>',
			'description' => '',
			'categories'  => array( 'furniture', 'swing-chair' ),
			'images'      => array(
				'https://bashaer.pk/wp-content/uploads/2026/10/egg-chair.webp',
			),
		),
	);
}

/**
 * Every furniture product in the Bashaer catalog.
 *
 * @return array<int, array<string, mixed>>
 */
function merakco_furniture_products() {
	return array_merge( merakco_furniture_sofas(), merakco_furniture_swings() );
}

/**
 * Starting price for a sofa, used as a "From" display without making it purchasable.
 *
 * @param string          $slug    Product slug.
 * @param WC_Product|null $product Product, when already loaded.
 * @return float
 */
function merakco_furniture_from_price( $slug, $product = null ) {
	if ( $product instanceof WC_Product && '' !== (string) $product->get_price() ) {
		return (float) $product->get_price();
	}

	$map = array();

	foreach ( merakco_furniture_sofas() as $row ) {
		if ( ! empty( $row['slug'] ) && isset( $row['from'] ) && '' !== (string) $row['from'] ) {
			$map[ (string) $row['slug'] ] = (float) $row['from'];
		}
	}

	$map = (array) apply_filters( 'merakco/furniture_from_prices', $map );

	return isset( $map[ $slug ] ) ? (float) $map[ $slug ] : 0.0;
}

/**
 * "From Rs …" on sofas, and "From Rs 18,900" on swing chairs.
 *
 * @param string     $html    Price HTML.
 * @param WC_Product $product Product.
 * @return string
 */
function merakco_furniture_price_html( $html, $product ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $html;
	}

	if ( ! $product instanceof WC_Product ) {
		return $html;
	}

	$slug  = $product->get_slug();
	$sofas = array();

	foreach ( merakco_furniture_sofas() as $row ) {
		if ( ! empty( $row['slug'] ) ) {
			$sofas[] = (string) $row['slug'];
		}
	}

	if ( in_array( $slug, $sofas, true ) ) {
		$from = merakco_furniture_from_price( $slug, $product );

		if ( $from > 0 ) {
			$html = sprintf(
				'<span class="bsc-price-from">%s %s</span>',
				esc_html__( 'From', 'merakco-furniture-catalog' ),
				wc_price( $from )
			);

			if ( function_exists( 'is_product' ) && is_product() && (int) $product->get_id() === (int) get_queried_object_id() ) {
				$html .= '<span class="bsc-price-note">' . esc_html__( 'Size and fabric confirmed before you pay.', 'merakco-furniture-catalog' ) . '</span>';
			}

			return $html;
		}

		return '<span class="bsc-price-request">' . esc_html__( 'Ask for a price', 'merakco-furniture-catalog' ) . '</span>';
	}

	$swings = array( 'swing-chair', 'double-seater-swing', 'egg-chair' );

	if ( in_array( $slug, $swings, true ) ) {
		if ( false !== stripos( wp_strip_all_tags( $html ), 'From' ) ) {
			return $html;
		}

		$price = $product->get_price();

		if ( '' === (string) $price ) {
			return $html;
		}

		return sprintf( 'From %s', wc_price( $price ) );
	}

	return $html;
}
add_filter( 'woocommerce_get_price_html', 'merakco_furniture_price_html', 30, 2 );

/**
 * Category cards open the customizer instead of a plain Read more link.
 *
 * @param string     $link    Button HTML.
 * @param WC_Product $product Product.
 * @return string
 */
function merakco_furniture_loop_cta( $link, $product ) {
	if ( ! $product instanceof WC_Product ) {
		return $link;
	}

	if ( function_exists( 'bashaer_sofa_is_product' ) && bashaer_sofa_is_product( $product ) ) {
		if ( false !== strpos( $link, 'Customize' ) ) {
			return $link;
		}

		return sprintf(
			'<a href="%1$s" class="button bsh-swing-cta">%2$s</a>',
			esc_url( $product->get_permalink() ),
			esc_html__( 'Customize', 'merakco-furniture-catalog' )
		);
	}

	$slugs = array(
		'sofa-3',
		'sofa-4',
		'sofa-5',
		'sofa-6',
		'sofa-7',
		'sofa-10',
		'sofa-11',
		'sofa-27',
		'sofa-31',
		'swing-chair',
		'double-seater-swing',
		'egg-chair',
	);

	if ( ! in_array( $product->get_slug(), $slugs, true ) || false !== strpos( $link, 'Customize' ) ) {
		return $link;
	}

	$url = $product->get_permalink();

	if ( in_array( $product->get_slug(), array( 'swing-chair', 'double-seater-swing', 'egg-chair' ), true ) ) {
		$url .= '#bsh-swing';
	}

	return sprintf(
		'<a href="%1$s" class="button bsh-swing-cta">%2$s</a>',
		esc_url( $url ),
		esc_html__( 'Customize', 'merakco-furniture-catalog' )
	);
}
add_filter( 'woocommerce_loop_add_to_cart_link', 'merakco_furniture_loop_cta', 20, 2 );

/**
 * Import the catalog once, when the sync URL is opened.
 */
function merakco_furniture_maybe_sync() {
	if ( 'done' === get_option( 'merakco_furniture_catalog_v1' ) ) {
		return;
	}

	if ( ! isset( $_GET['merakco_furniture_sync'] ) || 'b7c1e4' !== $_GET['merakco_furniture_sync'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		status_header( 500 );
		exit( 'WooCommerce is not available.' );
	}

	if ( get_transient( 'merakco_furniture_syncing' ) ) {
		status_header( 409 );
		exit( 'Sync already running.' );
	}

	set_transient( 'merakco_furniture_syncing', '1', 5 * MINUTE_IN_SECONDS );
	set_time_limit( 180 );

	$result = merakco_furniture_sync();

	delete_transient( 'merakco_furniture_syncing' );

	if ( ! empty( $result['ok'] ) ) {
		update_option( 'merakco_furniture_catalog_v1', 'done', false );
	}

	update_option( 'merakco_furniture_catalog_log', $result, false );

	if ( function_exists( 'wc_update_product_lookup_tables' ) ) {
		wc_update_product_lookup_tables();
	}

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	echo wp_json_encode( $result );
	exit;
}
add_action( 'init', 'merakco_furniture_maybe_sync', 20 );

/**
 * Create the missing groups and products.
 *
 * @return array<string, mixed>
 */
function merakco_furniture_sync() {
	$log = array(
		'ok'         => true,
		'categories' => array(),
		'products'   => array(),
	);

	$furniture = merakco_furniture_term( 'furniture', 'Furniture', 0 );

	if ( ! $furniture ) {
		$log['ok'] = false;
		$log['error'] = 'Furniture category could not be created.';
		return $log;
	}

	$terms = array(
		'furniture'   => $furniture,
		'sofas'       => merakco_furniture_term( 'sofas', 'Sofas', $furniture ),
		'armchairs'   => merakco_furniture_term( 'armchairs', 'Armchairs', $furniture ),
		'swing-chair' => merakco_furniture_term( 'swing-chair', 'Swing Chairs', $furniture ),
	);

	foreach ( $terms as $slug => $term_id ) {
		$log['categories'][ $slug ] = $term_id;

		if ( ! $term_id ) {
			$log['ok'] = false;
		}
	}

	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	foreach ( merakco_furniture_products() as $row ) {
		$entry = merakco_furniture_upsert( $row, $terms );
		$log['products'][] = $entry;

		if ( empty( $entry['ok'] ) ) {
			$log['ok'] = false;
		}
	}

	foreach ( array_filter( $terms ) as $term_id ) {
		wp_update_term_count_now( array( (int) $term_id ), 'product_cat' );
	}

	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients();
	}

	return $log;
}

/**
 * Find or create a product category and keep it under Furniture.
 *
 * @param string $slug   Term slug.
 * @param string $name   Term name.
 * @param int    $parent Parent term id.
 * @return int
 */
function merakco_furniture_term( $slug, $name, $parent ) {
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

		return (int) $created['term_id'];
	}

	if ( (int) $parent > 0 && (int) $term->parent !== (int) $parent ) {
		wp_update_term(
			(int) $term->term_id,
			'product_cat',
			array(
				'parent' => (int) $parent,
			)
		);
	}

	if ( $term->name !== $name ) {
		wp_update_term(
			(int) $term->term_id,
			'product_cat',
			array(
				'name' => $name,
			)
		);
	}

	return (int) $term->term_id;
}

/**
 * Create or update one product, including its photos.
 *
 * @param array<string, mixed> $row   Product definition.
 * @param array<string, int>   $terms Category slug to term id.
 * @return array<string, mixed>
 */
function merakco_furniture_upsert( $row, $terms ) {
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

	$ids = array();

	foreach ( (array) $row['categories'] as $category_slug ) {
		if ( ! empty( $terms[ $category_slug ] ) ) {
			$ids[] = (int) $terms[ $category_slug ];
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
	$product->set_category_ids( $ids );
	$product->set_reviews_allowed( true );
	$product_id = $product->save();

	$images = merakco_furniture_images( (int) $product_id, (array) $row['images'] );

	return array(
		'ok'     => $product_id > 0 && empty( $images['error'] ),
		'slug'   => $slug,
		'id'     => (int) $product_id,
		'images' => $images,
	);
}

/**
 * Attach the Bashaer photos when this product does not already have them.
 *
 * @param int      $product_id Product id.
 * @param string[] $urls       Image URLs, featured first.
 * @return array<string, mixed>
 */
function merakco_furniture_images( $product_id, $urls ) {
	$product = wc_get_product( $product_id );

	if ( ! $product instanceof WC_Product ) {
		return array( 'error' => 'Missing product after save.' );
	}

	$stored = (array) get_post_meta( $product_id, '_merakco_furniture_images', true );

	if ( $stored === $urls && $product->get_image_id() ) {
		return array(
			'featured' => (int) $product->get_image_id(),
			'skipped'  => true,
		);
	}

	$ids = array();

	foreach ( $urls as $url ) {
		$attachment_id = media_sideload_image( $url, $product_id, $product->get_name(), 'id' );

		if ( is_wp_error( $attachment_id ) ) {
			return array( 'error' => $attachment_id->get_error_message(), 'url' => $url );
		}

		$ids[] = (int) $attachment_id;
	}

	if ( empty( $ids ) ) {
		return array( 'error' => 'No images.' );
	}

	$product->set_image_id( $ids[0] );
	$product->set_gallery_image_ids( array_slice( $ids, 1 ) );
	$product->save();
	update_post_meta( $product_id, '_merakco_furniture_images', $urls );

	return array(
		'featured' => $ids[0],
		'gallery'  => array_slice( $ids, 1 ),
	);
}
