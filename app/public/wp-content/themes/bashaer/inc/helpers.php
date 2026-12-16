<?php
/**
 * Front-end helpers for URLs and contact details.
 *
 * Every value is filterable so the real details can be supplied from the
 * functionality plugin without touching templates.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart URL, safe to call when WooCommerce is inactive.
 *
 * @return string
 */
function bashaer_cart_url() {
	if ( function_exists( 'wc_get_cart_url' ) ) {
		return wc_get_cart_url();
	}

	return home_url( '/' );
}

/**
 * Shop URL, safe to call when WooCommerce is inactive.
 *
 * @return string
 */
function bashaer_shop_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );

		if ( $url ) {
			return $url;
		}
	}

	return home_url( '/' );
}

/**
 * My Account URL, falling back to the WordPress login screen.
 *
 * @return string
 */
function bashaer_account_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'myaccount' );

		if ( $url ) {
			return $url;
		}
	}

	return wp_login_url();
}

/**
 * Wholesale portal URL.
 *
 * @return string
 */
function bashaer_wholesale_url() {
	return (string) apply_filters( 'bashaer/wholesale_url', home_url( '/wholesale/' ) );
}

/**
 * WhatsApp number in E.164 form without the leading plus, e.g. 92XXXXXXXXXX.
 *
 * @return string
 */
function bashaer_whatsapp_number() {
	$saved = get_theme_mod( 'bashaer_whatsapp_number', '923338357036' );

	if ( '923001234567' === $saved ) {
		$saved = '923338357036';
	}

	return (string) apply_filters( 'bashaer/whatsapp_number', $saved );
}

/**
 * Click-to-chat WhatsApp URL.
 *
 * @return string
 */
function bashaer_whatsapp_url( $text = null ) {
	$number = preg_replace( '/\D/', '', bashaer_whatsapp_number() );
	$url    = 'https://wa.me/' . $number;

	if ( null === $text ) {
		$text = bashaer_whatsapp_prefill();
	}

	if ( is_string( $text ) && '' !== $text ) {
		$url .= '?text=' . rawurlencode( $text );
	}

	return $url;
}

/**
 * Prefill for the WhatsApp click-to-chat, including the product title on a PDP.
 *
 * @return string
 */
function bashaer_whatsapp_prefill() {
	$text = '';

	if ( function_exists( 'is_product' ) && is_product() && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( get_queried_object_id() );

		if ( $product instanceof WC_Product ) {
			$text = sprintf(
				/* translators: %s: product name. */
				__( 'Hi, I am interested in %s', 'bashaer' ),
				$product->get_name()
			);
		}
	}

	return (string) apply_filters( 'bashaer/whatsapp_prefill', $text );
}

/**
 * Whether an address is safe to print on the public site.
 *
 * @param string $email Email address.
 * @return bool
 */
function bashaer_email_is_public( $email ) {
	if ( ! is_string( $email ) || ! is_email( $email ) ) {
		return false;
	}

	$email = strtolower( $email );
	$host  = substr( (string) strrchr( $email, '@' ), 1 );

	if ( '' === $host || str_ends_with( $host, '.local' ) || str_ends_with( $host, '.test' ) ) {
		return false;
	}

	$blocked = array( 'localhost', 'example.com', 'example.org', 'wpengine.local' );

	if ( in_array( $host, $blocked, true ) || str_starts_with( $email, 'dev-email@' ) ) {
		return false;
	}

	if ( 0 === strcasecmp( $email, 'idanishi001@gmail.com' ) ) {
		return false;
	}

	return true;
}

/**
 * Public shop email. A saved address wins; otherwise a real WordPress admin email.
 *
 * Local placeholders such as dev-email@wpengine.local are not printed on the site.
 *
 * @return string
 */
function bashaer_store_email() {
	$saved = get_option( 'bashaer_public_email', '' );
	$email = is_string( $saved ) && bashaer_email_is_public( $saved ) ? $saved : '';

	if ( '' === $email ) {
		$admin = get_option( 'admin_email' );
		$email = is_string( $admin ) && bashaer_email_is_public( $admin ) ? $admin : '';
	}

	if ( '' === $email ) {
		$email = 'info@bashaer.pk';
	}

	$filtered = apply_filters( 'bashaer/store_email', $email );

	if ( is_string( $filtered ) && 0 === strcasecmp( $filtered, 'idanishi001@gmail.com' ) ) {
		$filtered = 'info@bashaer.pk';
	}

	return is_string( $filtered ) && bashaer_email_is_public( $filtered ) ? $filtered : 'info@bashaer.pk';
}

/**
 * Local display form of the shop phone, e.g. 03XXXXXXXXX.
 *
 * @return string
 */
function bashaer_phone_display() {
	$phone = preg_replace( '/\D/', '', bashaer_whatsapp_number() );

	if ( ! is_string( $phone ) || '' === $phone ) {
		return '';
	}

	if ( str_starts_with( $phone, '92' ) && strlen( $phone ) > 2 ) {
		return '0' . substr( $phone, 2 );
	}

	return $phone;
}

/**
 * tel: target for the shop phone, with a leading plus.
 *
 * @return string
 */
function bashaer_phone_tel() {
	$phone = preg_replace( '/\D/', '', bashaer_whatsapp_number() );

	return is_string( $phone ) && '' !== $phone ? '+' . $phone : '';
}

/**
 * Store address, rendered as lines.
 *
 * @return string[]
 */
function bashaer_store_address() {
	$address = array(
		__( 'Bashaer', 'bashaer' ),
		__( 'Tariq Road, Karachi', 'bashaer' ),
		__( 'Sindh, Pakistan', 'bashaer' ),
	);

	return (array) apply_filters( 'bashaer/store_address', $address );
}

/**
 * Social profile links.
 *
 * @return array<string, array{label: string, url: string}>
 */
function bashaer_social_links() {
	$links = array(
		'facebook'  => array(
			'label' => __( 'Facebook', 'bashaer' ),
			'url'   => 'https://www.facebook.com/bashaer.pk',
		),
		'instagram' => array(
			'label' => __( 'Instagram', 'bashaer' ),
			'url'   => 'https://www.instagram.com/bashaer.pk',
		),
		'tiktok'    => array(
			'label' => __( 'TikTok', 'bashaer' ),
			'url'   => 'https://www.tiktok.com/@bashaer.pk',
		),
	);

	return (array) apply_filters( 'bashaer/social_links', $links );
}

/**
 * Payment marks shown in the footer.
 *
 * Visa, Mastercard, JazzCash and Easypaisa are not checkout gateways.
 * Only bank transfer and cash on delivery are offered. Do not put those
 * marks back unless a matching payment gateway plugin is installed.
 *
 * @return string[]
 */
function bashaer_payment_marks() {
	return (array) apply_filters( 'bashaer/payment_marks', array( 'COD' ) );
}

/**
 * Courier marks shown in the footer.
 *
 * @return string[]
 */
function bashaer_courier_marks() {
	return (array) apply_filters( 'bashaer/courier_marks', array( 'TCS', 'LEOPARDS', 'M&P' ) );
}

/**
 * Print the cart count element.
 *
 * The count itself is never rendered here. The functionality plugin owns the
 * markup so the initial element and the fragment that replaces it stay
 * identical; this falls back to an inert placeholder if the plugin is off.
 */
function bashaer_cart_count() {
	if ( function_exists( 'bashaer_cart_count_markup' ) ) {
		echo bashaer_cart_count_markup( 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the plugin.
		return;
	}

	echo '<span class="bsh-cart-count-wrap" data-bsh-cart-count data-count="0"><span class="bsh-cart-count" hidden aria-hidden="true"></span><span class="screen-reader-text" data-bsh-cart-label></span></span>';
}

/**
 * Product tags that are real brands, not model-number leftovers.
 *
 * These stay indexable even when only one or two pairs are in stock.
 *
 * @return string[]
 */
function bashaer_brand_tag_slugs() {
	$slugs = array(
		'nike',
		'puma',
		'new-balance',
		'vans',
		'zara',
		'reebok',
		'under-armour',
		'adidas',
		'converse',
		'asics',
		'fila',
		'skechers',
		'lacoste',
		'timberland',
		'jordan',
		'kappa',
	);

	return array_values( array_unique( (array) apply_filters( 'bashaer/brand_tag_slugs', $slugs ) ) );
}

/**
 * Whether the current query is a brand tag archive.
 *
 * @return bool
 */
function bashaer_is_brand_archive() {
	if ( ! function_exists( 'is_product_tag' ) || ! is_product_tag() ) {
		return false;
	}

	$term = get_queried_object();

	return $term instanceof WP_Term && in_array( $term->slug, bashaer_brand_tag_slugs(), true );
}

/**
 * Whether a category should stay off shopper-facing navigation until it has stock.
 *
 * @param mixed $term Term, or anything else.
 * @return bool
 */
function bashaer_is_empty_storefront_category( $term ) {
	if ( function_exists( 'bashaer_plugin_is_empty_storefront_category' ) ) {
		return bashaer_plugin_is_empty_storefront_category( $term );
	}

	if ( ! $term instanceof WP_Term ) {
		return true;
	}

	if ( 'uncategorized' === $term->slug ) {
		return true;
	}

	return (int) $term->count < 1;
}

/**
 * Subtle Arabic micro-copy that sits next to English chrome.
 *
 * Not a full translation. Keys stay stable so a later language pack can replace them.
 *
 * @param string $key Copy key.
 * @return string
 */
function bashaer_ar( $key ) {
	$map = array(
		'original_cod'      => '',
		'hero_sub'          => '',
		'shop_by_category'  => '',
		'cod'               => '',
		'original'          => '',
		'delivery'          => '',
		'exchange'          => '',
		'whatsapp'          => '',
		'personal'          => '',
		'cta_title'         => '',
		'footer_tagline'    => '',
		'cod_short'         => '',
		'exchange_short'    => '',
		'original_short'    => '',
		'contact_short'     => '',
		'shoes'             => '',
		'furniture'         => '',
		'household'         => '',
		'women'             => '',
		'clothing'          => '',
	);

	$map = (array) apply_filters( 'bashaer/arabic_microcopy', $map );

	return isset( $map[ $key ] ) ? (string) $map[ $key ] : '';
}

/**
 * Arabic label for a product category, when we have one.
 *
 * @param string $slug Category slug.
 * @return string
 */
function bashaer_category_ar_name( $slug ) {
	$known = array( 'shoes', 'furniture', 'household', 'women', 'clothing' );

	return in_array( $slug, $known, true ) ? bashaer_ar( $slug ) : '';
}

/**
 * Print a small Arabic line under English UI chrome.
 *
 * @param string $key   Copy key for bashaer_ar().
 * @param string $class Extra class names.
 */
function bashaer_micro_ar( $key, $class = 'bsh-micro-ar' ) {
	$text = bashaer_ar( $key );

	if ( '' === $text ) {
		return;
	}

	printf(
		'<span class="%1$s" lang="ar" dir="rtl">%2$s</span>',
		esc_attr( $class ),
		esc_html( $text )
	);
}
