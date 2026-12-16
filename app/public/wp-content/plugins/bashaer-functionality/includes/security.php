<?php
/**
 * Security headers, generator removal, REST lockdown and consent gating.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * HSTS, frame, and content-type headers.
 *
 * A Content-Security-Policy is already sent elsewhere. These three are the
 * ones that were missing. header() replaces an earlier value of the same name.
 */
function bashaer_send_security_headers() {
	if ( headers_sent() ) {
		return;
	}

	header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-Content-Type-Options: nosniff' );
}
add_action( 'send_headers', 'bashaer_send_security_headers' );

/**
 * Stop WordPress, WooCommerce and feeds from advertising their versions.
 */
function bashaer_remove_generator_tags() {
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wc_generator_tag' );

	add_filter( 'the_generator', '__return_empty_string' );
	add_filter( 'googlesitekit_generator', '__return_false' );
}
add_action( 'init', 'bashaer_remove_generator_tags' );

/**
 * SureCookie is installed and can record a marketing choice.
 *
 * @return bool
 */
function bashaer_surecookie_is_active() {
	$active = get_option( 'active_plugins', array() );

	if ( ! is_array( $active ) ) {
		return false;
	}

	foreach ( $active as $plugin ) {
		if ( is_string( $plugin ) && str_contains( $plugin, 'surecookie/' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Capture wp_head so leftover generator tags and ungated pixels can be rewritten.
 */
function bashaer_head_buffer_start() {
	if ( is_admin() ) {
		return;
	}

	ob_start( 'bashaer_filter_head_html' );
}
add_action( 'wp_head', 'bashaer_head_buffer_start', 0 );

/**
 * Flush the head buffer after every other wp_head callback.
 */
function bashaer_head_buffer_end() {
	if ( is_admin() || ob_get_level() < 1 ) {
		return;
	}

	ob_end_flush();
}
add_action( 'wp_head', 'bashaer_head_buffer_end', PHP_INT_MAX );

/**
 * Hold footer pixels the same way. PixelYourSite and the Facebook helpers print there.
 */
function bashaer_footer_buffer_start() {
	if ( is_admin() || ! bashaer_surecookie_is_active() ) {
		return;
	}

	ob_start( 'bashaer_filter_footer_html' );
}
add_action( 'wp_footer', 'bashaer_footer_buffer_start', 0 );

/**
 * Flush the footer buffer after enqueued scripts have printed.
 */
function bashaer_footer_buffer_end() {
	if ( is_admin() || ! bashaer_surecookie_is_active() || ob_get_level() < 1 ) {
		return;
	}

	ob_end_flush();
}
add_action( 'wp_footer', 'bashaer_footer_buffer_end', PHP_INT_MAX );

/**
 * Strip generator meta tags and hold marketing pixels until SureCookie consent.
 *
 * @param string $html Head HTML.
 * @return string
 */
function bashaer_filter_head_html( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	$html = (string) preg_replace( '/<meta\s+name=["\']generator["\'][^>]*>\s*/i', '', $html );

	if ( ! bashaer_surecookie_is_active() ) {
		return $html;
	}

	return bashaer_hold_tracking_scripts( $html );
}

/**
 * Hold marketing scripts printed in the footer.
 *
 * @param string $html Footer HTML.
 * @return string
 */
function bashaer_filter_footer_html( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	return bashaer_hold_tracking_scripts( $html );
}

/**
 * Rewrite tracking script tags so they do not run on parse.
 *
 * @param string $html HTML fragment.
 * @return string
 */
function bashaer_hold_tracking_scripts( $html ) {
	$filtered = preg_replace_callback(
		'/<script\b([^>]*)>(.*?)<\/script>/is',
		'bashaer_gate_tracking_script',
		$html
	);

	return is_string( $filtered ) ? $filtered : $html;
}

/**
 * Mark a tracking script so it waits for SureCookie's consent event.
 *
 * SureCookie already stops the Facebook base snippet. PixelYourSite's public
 * script still writes _fbp and pys_* cookies, the WooCommerce Facebook helper
 * calls clientParamBuilder, and order attribution calls sbjs.init(). Those
 * stay type=text/plain until consent-pixels.js hears surecookie_applied.
 *
 * @param array $matches Script tag matches.
 * @return string
 */
function bashaer_gate_tracking_script( $matches ) {
	$open = isset( $matches[1] ) ? (string) $matches[1] : '';
	$body = isset( $matches[2] ) ? (string) $matches[2] : '';
	$full = isset( $matches[0] ) ? (string) $matches[0] : '';

	if ( str_contains( $open, 'data-surecookie-category' ) || str_contains( $open, 'data-bsh-consent' ) ) {
		return $full;
	}

	if ( ! bashaer_is_marketing_script( $open, $body ) ) {
		return $full;
	}

	return bashaer_hold_script_markup( $open, $body );
}

/**
 * Whether this script initialises Facebook Pixel, PixelYourSite, or Sourcebuster.
 *
 * @param string $open Opening tag attributes.
 * @param string $body Script body.
 * @return bool
 */
function bashaer_is_marketing_script( $open, $body ) {
	$id = '';

	if ( preg_match( '/\bid=["\']([^"\']+)/i', $open, $id_match ) ) {
		$id = strtolower( (string) $id_match[1] );
	}

	$open_l = strtolower( $open );

	// SureCookie's own guard lists fbevents.js. Holding that script would
	// stop the banner from blocking anything else.
	if ( str_contains( $open_l, 'surecookie' ) || str_contains( strtolower( $body ), 'surecookie' ) ) {
		return false;
	}

	$sources = array(
		'pixelyoursite/dist/scripts/public.js',
		'order-attribution.min.js',
		'order-attribution.js',
		'facebook-for-woocommerce',
		'fbevents.js',
		'connect.facebook.net',
	);

	foreach ( $sources as $source ) {
		if ( str_contains( $open_l, $source ) ) {
			return true;
		}
	}

	$ids = array(
		'pys-js',
		'wc-order-attribution-js',
		'wc-facebook-signals-js',
		'wc-facebook-pixel-events-js',
		'facebook-for-woocommerce-inline-js',
	);

	if ( in_array( $id, $ids, true ) ) {
		return true;
	}

	return str_contains( $body, 'FacebookSignals' )
		|| str_contains( $body, 'fbevents.js' )
		|| str_contains( $body, 'fbq(' )
		|| str_contains( $body, 'processAndCollectAllParams' )
		|| str_contains( $body, 'processAndCollectParams' )
		|| str_contains( $body, 'sbjs.init' );
}

/**
 * Hold one script tag without dropping its source or body.
 *
 * @param string $open Opening tag attributes.
 * @param string $body Script body.
 * @return string
 */
function bashaer_hold_script_markup( $open, $body ) {
	$original = 'text/javascript';

	if ( preg_match( '/\stype=(["\'])(.*?)\1/i', $open, $type_match ) ) {
		$original = (string) $type_match[2];
	}

	$open = (string) preg_replace( '/\stype=(["\']).*?\1/i', '', $open );

	return '<script type="text/plain" data-bsh-consent="marketing" data-bsh-original-type="' . esc_attr( $original ) . '"' . $open . '>' . $body . '</script>';
}

/**
 * Hold enqueued pixel scripts. Inline config (pysOptions, wc_order_attribution) stays.
 *
 * @param string $tag    Script tag.
 * @param string $handle Script handle.
 * @param string $src    Script URL.
 * @return string
 */
function bashaer_gate_tracking_script_tag( $tag, $handle, $src ) {
	if ( is_admin() || ! bashaer_surecookie_is_active() || ! is_string( $tag ) ) {
		return $tag;
	}

	if ( str_contains( $tag, 'data-bsh-consent' ) || str_contains( $tag, 'data-surecookie-category' ) ) {
		return $tag;
	}

	$handle = (string) $handle;
	$src    = strtolower( (string) $src );
	$holds  = array(
		'pys',
		'wc-order-attribution',
		'wc-facebook-signals',
		'wc-facebook-pixel-events',
		'facebook-for-woocommerce',
	);

	$by_src = str_contains( $src, 'pixelyoursite/dist/scripts/public.js' )
		|| str_contains( $src, 'order-attribution' )
		|| str_contains( $src, 'facebook-for-woocommerce' );

	if ( ! in_array( $handle, $holds, true ) && ! $by_src ) {
		return $tag;
	}

	if ( ! preg_match( '/<script\b([^>]*)>(.*?)<\/script>/is', $tag, $matches ) ) {
		return $tag;
	}

	return bashaer_hold_script_markup( (string) $matches[1], (string) $matches[2] );
}
add_filter( 'script_loader_tag', 'bashaer_gate_tracking_script_tag', 20, 3 );

/**
 * Hold inline pixel bootstraps printed with wp_add_inline_script.
 *
 * @param array  $attributes Script attributes.
 * @param string $data       Inline source.
 * @return array
 */
function bashaer_gate_inline_script_attributes( $attributes, $data ) {
	if ( is_admin() || ! bashaer_surecookie_is_active() || ! is_string( $data ) ) {
		return $attributes;
	}

	if ( ! is_array( $attributes ) ) {
		$attributes = array();
	}

	if ( isset( $attributes['data-surecookie-category'] ) || isset( $attributes['data-bsh-consent'] ) ) {
		return $attributes;
	}

	if ( ! bashaer_is_marketing_script( '', $data ) ) {
		return $attributes;
	}

	$original = isset( $attributes['type'] ) ? (string) $attributes['type'] : 'text/javascript';

	$attributes['type']                  = 'text/plain';
	$attributes['data-bsh-consent']      = 'marketing';
	$attributes['data-bsh-original-type'] = $original;

	return $attributes;
}
add_filter( 'wp_inline_script_attributes', 'bashaer_gate_inline_script_attributes', 20, 2 );

/**
 * Listen for SureCookie consent and then run the held pixel scripts.
 */
function bashaer_enqueue_consent_pixels() {
	if ( is_admin() || ! bashaer_surecookie_is_active() ) {
		return;
	}

	$relative = 'assets/js/consent-pixels.js';
	$path     = BASHAER_FUNCTIONALITY_PATH . $relative;
	$version  = file_exists( $path ) ? (string) filemtime( $path ) : BASHAER_FUNCTIONALITY_VERSION;

	wp_enqueue_script(
		'bashaer-consent-pixels',
		plugins_url( $relative, BASHAER_FUNCTIONALITY_FILE ),
		array(),
		$version,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'bashaer_enqueue_consent_pixels', 1 );

/**
 * Require a logged-in administrator.
 *
 * @return bool
 */
function bashaer_rest_require_admin() {
	return current_user_can( 'manage_options' );
}

/**
 * Close the open "mcp" REST namespace. Other public routes are only reported.
 *
 * @param array $endpoints Registered routes.
 * @return array
 */
function bashaer_lock_mcp_routes( $endpoints ) {
	if ( ! is_array( $endpoints ) ) {
		return $endpoints;
	}

	foreach ( $endpoints as $route => $handlers ) {
		if ( ! is_string( $route ) || ! preg_match( '#(^|/)mcp(/|$)#', $route ) || ! is_array( $handlers ) ) {
			continue;
		}

		foreach ( $handlers as $key => $handler ) {
			if ( ! is_array( $handler ) || ! isset( $handler['callback'] ) ) {
				continue;
			}

			$endpoints[ $route ][ $key ]['permission_callback'] = 'bashaer_rest_require_admin';
		}
	}

	return $endpoints;
}
add_filter( 'rest_endpoints', 'bashaer_lock_mcp_routes' );

/**
 * List REST routes whose permission callback is __return_true.
 *
 * Open /wp-admin/?bashaer_rest_audit=1 while logged in as an administrator.
 */
function bashaer_rest_audit_notice() {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only audit flag for an administrator.
	if ( ! isset( $_GET['bashaer_rest_audit'] ) ) {
		return;
	}

	$routes = rest_get_server()->get_routes();
	$open   = array();

	foreach ( $routes as $route => $handlers ) {
		if ( ! is_array( $handlers ) ) {
			continue;
		}

		foreach ( $handlers as $handler ) {
			if ( ! is_array( $handler ) ) {
				continue;
			}

			if ( isset( $handler['permission_callback'] ) && '__return_true' === $handler['permission_callback'] ) {
				$open[] = (string) $route;
				break;
			}
		}
	}

	$open = array_values( array_unique( $open ) );
	sort( $open );

	$flagged = array();

	foreach ( $open as $route ) {
		if ( preg_match( '#mcp|pys|pixelyoursite|openai|surecookie|elementor#i', $route ) ) {
			$flagged[] = $route;
		}
	}

	echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Public REST routes (permission_callback is __return_true).', 'bashaer' ) . '</strong></p>';

	if ( $flagged ) {
		echo '<p>' . esc_html__( 'These look like they expose plugin data without an auth check. Review before leaving them public:', 'bashaer' ) . '</p><p><code>' . esc_html( implode( ', ', $flagged ) ) . '</code></p>';
	} else {
		echo '<p>' . esc_html__( 'No mcp, PixelYourSite, OpenAI, SureCookie or Elementor route is currently public under that callback. The mcp namespace is forced to administrators.', 'bashaer' ) . '</p>';
	}

	echo '<p>' . esc_html( sprintf(
		/* translators: %d: number of public routes. */
		__( '%d routes are public in total, including WooCommerce store routes that are meant to be public.', 'bashaer' ),
		count( $open )
	) ) . '</p></div>';
}
add_action( 'admin_notices', 'bashaer_rest_audit_notice' );
