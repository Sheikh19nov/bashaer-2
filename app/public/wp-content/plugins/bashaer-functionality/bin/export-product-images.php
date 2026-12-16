<?php
/**
 * One-off export of published product images.
 *
 * Run from the site root with Local's PHP, not from a browser:
 *
 * php wp-content/plugins/bashaer-functionality/bin/export-product-images.php > product-images.csv
 *
 * @package Bashaer_Functionality
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$wp_load = dirname( __DIR__, 4 ) . '/wp-load.php';

if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "Could not find wp-load.php\n" );
	exit( 1 );
}

require $wp_load;

if ( ! function_exists( 'wc_get_products' ) ) {
	fwrite( STDERR, "WooCommerce is not active\n" );
	exit( 1 );
}

$out = fopen( 'php://output', 'wb' );

fputcsv(
	$out,
	array( 'product_id', 'title', 'role', 'filename', 'alt' )
);

$page = 1;

do {
	$products = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => 50,
			'page'   => $page,
			'return' => 'objects',
		)
	);

	foreach ( $products as $product ) {
		$images = array();
		$featured = (int) $product->get_image_id();

		if ( $featured > 0 ) {
			$images[] = array( 'featured', $featured );
		}

		foreach ( $product->get_gallery_image_ids() as $attachment_id ) {
			$images[] = array( 'gallery', (int) $attachment_id );
		}

		if ( empty( $images ) ) {
			fputcsv(
				$out,
				array( $product->get_id(), $product->get_name(), '', '', '' )
			);
			continue;
		}

		foreach ( $images as $image ) {
			$path = get_attached_file( $image[1] );
			fputcsv(
				$out,
				array(
					$product->get_id(),
					$product->get_name(),
					$image[0],
					$path ? wp_basename( $path ) : '',
					(string) get_post_meta( $image[1], '_wp_attachment_image_alt', true ),
				)
			);
		}
	}

	$page++;
} while ( count( $products ) === 50 );

fclose( $out );
