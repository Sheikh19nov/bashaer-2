<?php
/**
 * Legacy URL redirects and one-time store page fixes.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Request path without the leading or trailing slash.
 *
 * @return string
 */
function bashaer_request_path() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );

	return trim( $path, '/' );
}

/**
 * Published page URL for a title, then for a list of slugs.
 *
 * @param string[] $titles Exact titles.
 * @param string[] $slugs  Slugs to try first.
 * @return string
 */
function bashaer_find_page_url( $titles, $slugs ) {
	foreach ( $slugs as $slug ) {
		$page = get_page_by_path( $slug );

		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			$url = get_permalink( $page );

			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}
	}

	foreach ( $titles as $title ) {
		$pages = get_posts(
			array(
				'post_type'              => 'page',
				'post_status'            => 'publish',
				'title'                  => $title,
				'posts_per_page'         => 1,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		if ( ! empty( $pages[0] ) && $pages[0] instanceof WP_Post ) {
			$url = get_permalink( $pages[0] );

			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}
	}

	return '';
}

/**
 * Rename cart-2 and checkout-2 back to cart and checkout when the short slug is free.
 *
 * WordPress records the previous slug and 301s it to the new one.
 */
function bashaer_rename_cart_pages() {
	if ( '1' === get_option( 'bashaer_cart_slugs_v1' ) ) {
		return;
	}

	$ok = true;

	foreach ( array( 'cart' => 'cart-2', 'checkout' => 'checkout-2' ) as $desired => $current ) {
		$page = get_page_by_path( $current );

		if ( ! $page instanceof WP_Post ) {
			continue;
		}

		$taken = get_page_by_path( $desired );

		if ( $taken instanceof WP_Post && (int) $taken->ID !== (int) $page->ID && 'publish' === $taken->post_status ) {
			$ok = false;
			continue;
		}

		$updated = wp_update_post(
			array(
				'ID'        => $page->ID,
				'post_name' => $desired,
			),
			true
		);

		if ( is_wp_error( $updated ) ) {
			$ok = false;
		}
	}

	if ( $ok ) {
		update_option( 'bashaer_cart_slugs_v1', '1', false );
	}
}
add_action( 'init', 'bashaer_rename_cart_pages', 20 );

/**
 * Turn on My Account registration once. A later manual change is left alone.
 */
function bashaer_enable_account_registration() {
	if ( '1' === get_option( 'bashaer_myaccount_registration_v1' ) ) {
		return;
	}

	update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
	update_option( 'bashaer_myaccount_registration_v1', '1', false );
}
add_action( 'init', 'bashaer_enable_account_registration', 20 );

/**
 * 301 legacy paths onto the current store URLs.
 */
function bashaer_legacy_redirects() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	$path = bashaer_request_path();

	if ( in_array( $path, array( 'form', 'form/simple-contact-form', 'form/newsletter-form' ), true ) ) {
		$contact = bashaer_find_page_url( array( 'Contact Us', 'Contact' ), array( 'contact-us', 'contact' ) );

		wp_safe_redirect( '' !== $contact ? $contact : home_url( '/contact-us/' ), 301 );
		exit;
	}

	if ( is_author() || 'author' === $path || str_starts_with( $path, 'author/' ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	$shop = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '';
	$account = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : '';
	$cart = function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : '';
	$checkout = function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : '';

	$map = array();

	if ( '' !== $shop && 'shop' !== trim( (string) wp_parse_url( $shop, PHP_URL_PATH ), '/' ) ) {
		$map['shop'] = $shop;
	}

	if ( '' !== $account && 'my-account' !== trim( (string) wp_parse_url( $account, PHP_URL_PATH ), '/' ) ) {
		$map['my-account'] = $account;
	}

	if ( '' !== $cart && 'cart-2' !== trim( (string) wp_parse_url( $cart, PHP_URL_PATH ), '/' ) ) {
		$map['cart-2'] = $cart;
	}

	if ( '' !== $checkout && 'checkout-2' !== trim( (string) wp_parse_url( $checkout, PHP_URL_PATH ), '/' ) ) {
		$map['checkout-2'] = $checkout;
	}

	$privacy = bashaer_find_page_url( array( 'Privacy Policy' ), array( 'privacy-policy', 'privacy' ) );
	$about   = bashaer_find_page_url( array( 'About Us', 'About' ), array( 'about-us', 'about' ) );

	if ( '' !== $privacy && 'privacy-policy' !== trim( (string) wp_parse_url( $privacy, PHP_URL_PATH ), '/' ) ) {
		$map['privacy-policy'] = $privacy;
	}

	if ( '' !== $about && 'about' !== trim( (string) wp_parse_url( $about, PHP_URL_PATH ), '/' ) ) {
		$map['about'] = $about;
	}

	$about_page = '' !== $about ? $about : home_url( '/about/' );
	$shipping   = bashaer_find_page_url( array( 'Shipping and delivery', 'Shipping' ), array( 'shipping-delivery', 'shipping' ) );
	$returns    = bashaer_find_page_url( array( 'Exchange and returns', 'Returns' ), array( 'exchange-returns', 'returns' ) );
	$lots       = get_post_type_archive_link( 'wholesale_lot' );

	$map['about-us']        = $about_page;
	$map['shipping-policy'] = '' !== $shipping ? $shipping : home_url( '/shipping-delivery/' );
	$map['returns-policy']  = '' !== $returns ? $returns : home_url( '/exchange-returns/' );
	$map['daily-lots']      = is_string( $lots ) && '' !== $lots ? $lots : home_url( '/lots/' );

	$retired_sofas = array(
		'product/armchair-1-seater'      => 'sofa-4',
		'product/sofa-3-seater'          => 'sofa-3',
		'product/l-sectional-5-seater'   => 'sofa-5',
		'product/long-sofa'              => 'sofa-10',
		'product/u-sectional-7-seater'   => 'sofa-7',
		'product/textured-sofa'          => 'sofa-6',
		'product/teardrop-egg-chair'     => 'teardrop-swing',
		'product/macrame-canopy-swing'   => 'macrame-boho-swing',
		'product/round-egg-chair'        => 'oval-swing',
		'product/teardrop-hanging-swing' => 'teardrop-swing',
		'product/macrame-hoop-swing'     => 'hoop-swing',
		'product/patchwork-egg-chair'    => 'egg-chair',
		'product/open-egg-chair'         => 'egg-chair',
		'product/double-metal-swing'     => 'double-seater-swing',
		'product/carved-crest-armchair'  => 'sofa-4',
		'product/channel-armchair'       => 'sofa-4',
		'product/box-lounge-armchair'    => 'sofa-4',
		'product/two-tone-lounge-chair'  => 'sofa-4',
	);

	if ( isset( $retired_sofas[ $path ] ) ) {
		$target = home_url( '/product/' . $retired_sofas[ $path ] . '/' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public colour query on a retired product URL.
		$color = isset( $_GET['bsc_color'] ) ? sanitize_text_field( wp_unslash( $_GET['bsc_color'] ) ) : '';

		if ( preg_match( '/^[0-9A-Fa-f]{6}$/', $color ) ) {
			$target = add_query_arg( 'bsc_color', strtoupper( $color ), $target );
		}

		wp_safe_redirect( $target, 301 );
		exit;
	}

	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( $map[ $path ], 301 );
		exit;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public legacy permalink, not a form.
	$page_id = isset( $_GET['page_id'] ) ? (string) wp_unslash( $_GET['page_id'] ) : '';

	if ( '3' === $page_id && '' !== $privacy ) {
		wp_safe_redirect( $privacy, 301 );
		exit;
	}
}
add_action( 'template_redirect', 'bashaer_legacy_redirects', 0 );
