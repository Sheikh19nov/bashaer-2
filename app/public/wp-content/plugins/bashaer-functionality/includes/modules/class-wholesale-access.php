<?php
/**
 * Front-end access rules for wholesale pages and login.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules {

defined( 'ABSPATH' ) || exit;

/**
 * Login gate, lot teaser gate, nav, cache and My Account wholesale tab.
 */
class Wholesale_Access {

	const ACCOUNT_ENDPOINT = 'wholesale';
	const APPROVED_AT_META = 'bashaer_wholesale_approved_at';

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		require_once BASHAER_FUNCTIONALITY_PATH . 'includes/lot-template-tags.php';

		add_filter( 'wp_authenticate_user', array( $this, 'gate_login' ), 10, 2 );
		add_action( 'init', array( $this, 'register_endpoint' ) );
		add_action( 'send_headers', array( $this, 'send_headers' ) );
		add_action( 'template_redirect', array( $this, 'maybe_restrict' ) );
		add_filter( 'wp_robots', array( $this, 'gated_noindex' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'wp_nav_menu_objects', array( $this, 'filter_nav_menu_objects' ), 10, 2 );
		add_filter( 'litespeed_cache_is_cacheable', array( $this, 'litespeed_is_cacheable' ) );
		add_action( 'litespeed_init', array( $this, 'litespeed_append_excludes' ) );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'account_query_var' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'account_menu_items' ) );
		add_action( 'woocommerce_account_' . self::ACCOUNT_ENDPOINT . '_endpoint', array( $this, 'account_content' ) );
	}

	/**
	 * WooCommerce My Account rewrite. Flush lives on plugin activation only.
	 */
	public static function register_endpoint() {
		// EP_PAGES only. EP_ROOT also claims /wholesale/ and 404s the hub page.
		add_rewrite_endpoint( self::ACCOUNT_ENDPOINT, EP_PAGES );
	}

	/**
	 * Block pending and rejected wholesale customers from signing in.
	 *
	 * @param \WP_User|\WP_Error $user     User or error from earlier callbacks.
	 * @param string             $password Submitted password.
	 * @return \WP_User|\WP_Error
	 */
	public function gate_login( $user, $password ) {
		unset( $password );

		if ( is_wp_error( $user ) || ! $user instanceof \WP_User ) {
			return $user;
		}

		if ( ! in_array( Roles::role_slug(), (array) $user->roles, true ) ) {
			return $user;
		}

		$status = (string) get_user_meta( $user->ID, Wholesale_Registration::STATUS_META, true );

		if ( Wholesale_Registration::STATUS_APPROVED === $status ) {
			return $user;
		}

		$contact = Wholesale_Registration::contact_url();
		$link    = '<a href="' . esc_url( $contact ) . '">' . esc_html__( 'WhatsApp', 'bashaer' ) . '</a>';

		if ( Wholesale_Registration::STATUS_REJECTED === $status ) {
			return new \WP_Error(
				'bashaer_wholesale_rejected',
				sprintf(
					/* translators: %s: WhatsApp link. */
					__( 'This account cannot be used to sign in. If you need help, contact us on %s.', 'bashaer' ),
					$link
				)
			);
		}

		return new \WP_Error(
			'bashaer_wholesale_pending',
			sprintf(
				/* translators: %s: WhatsApp link. */
				__( 'Your wholesale account is awaiting approval. We review applications within one business day. Message us on %s.', 'bashaer' ),
				$link
			)
		);
	}

	/**
	 * Alias of bashaer_can_view_wholesale(). Do not copy the rule here.
	 *
	 * @param int|null $user_id User ID or null for the current user.
	 * @return bool
	 */
	public static function can_view_lots( $user_id = null ) {
		return bashaer_can_view_wholesale( $user_id );
	}

	/**
	 * Cache headers. Lot screens stay 200 — never 404, never redirect.
	 */
	public function send_headers() {
		if ( is_admin() ) {
			return;
		}

		if ( self::is_gated_lot_view() ) {
			header( 'Cache-Control: private, no-store', true );
			return;
		}

		if ( self::is_wholesale_front() ) {
			header( 'Cache-Control: private', true );
		}
	}

	/**
	 * Exclude wholesale HTML from public cache. Do not redirect lots.
	 */
	public function maybe_restrict() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( ! self::is_wholesale_front() ) {
			return;
		}

		self::nocache();
	}

	/**
	 * Gated lot views must not be indexed. Approved users keep the real page.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public function gated_noindex( $robots ) {
		if ( ! self::is_gated_lot_view() ) {
			return $robots;
		}

		$robots['noindex'] = true;

		return $robots;
	}

	/**
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		if ( self::is_gated_lot_view() ) {
			$classes[] = 'bsh-lot-gated';
		}

		return $classes;
	}

	/**
	 * Hide wholesale lot URLs from users who fail the check.
	 * Logged-out visitors keep a portal item, relabelled to apply.
	 *
	 * @param array     $items Menu items.
	 * @param \stdClass $args  wp_nav_menu args.
	 * @return array
	 */
	public function filter_nav_menu_objects( $items, $args ) {
		unset( $args );

		if ( bashaer_can_view_wholesale() ) {
			return $items;
		}

		$register = Wholesale_Registration::register_url();
		$kept     = array();

		foreach ( $items as $item ) {
			if ( ! $item instanceof \WP_Post ) {
				continue;
			}

			$is_lots   = self::url_is_lots( $item->url );
			$is_portal = self::url_is_portal( $item );

			if ( $is_lots ) {
				continue;
			}

			if ( $is_portal ) {
				if ( is_user_logged_in() ) {
					continue;
				}

				$item->title = __( 'Apply for wholesale', 'bashaer' );
				$item->url   = $register;
			}

			$kept[] = $item;
		}

		return $kept;
	}

	/**
	 * Force LiteSpeed to skip wholesale HTML.
	 *
	 * @param bool $cacheable Whether the response is cacheable.
	 * @return bool
	 */
	public function litespeed_is_cacheable( $cacheable ) {
		if ( self::is_wholesale_front() ) {
			return false;
		}

		return $cacheable;
	}

	/**
	 * Append Do Not Cache URIs when LiteSpeed Cache is active.
	 */
	public function litespeed_append_excludes() {
		foreach ( self::litespeed_exclude_uris() as $uri ) {
			do_action( 'litespeed_conf_append', 'cache-exc', $uri );
		}
	}

	/**
	 * Paths LiteSpeed must not store as public HTML.
	 *
	 * @return string[]
	 */
	public static function litespeed_exclude_uris() {
		return array(
			'/lots/',
			'/lot-category/',
			'/lot-tag/',
			'/wholesale/',
			'/wholesale-register/',
			'/wholesale-terms/',
			'/my-account/wholesale/',
		);
	}

	/**
	 * @param array $vars WooCommerce query vars.
	 * @return array
	 */
	public function account_query_var( $vars ) {
		$vars[ self::ACCOUNT_ENDPOINT ] = self::ACCOUNT_ENDPOINT;

		return $vars;
	}

	/**
	 * Wholesale tab for approved users only.
	 *
	 * @param array<string, string> $items Menu items.
	 * @return array<string, string>
	 */
	public function account_menu_items( $items ) {
		if ( ! bashaer_can_view_wholesale() ) {
			return $items;
		}

		$label = __( 'Wholesale', 'bashaer' );
		$out   = array();

		foreach ( $items as $key => $text ) {
			if ( 'customer-logout' === $key ) {
				$out[ self::ACCOUNT_ENDPOINT ] = $label;
			}

			$out[ $key ] = $text;
		}

		if ( ! isset( $out[ self::ACCOUNT_ENDPOINT ] ) ) {
			$out[ self::ACCOUNT_ENDPOINT ] = $label;
		}

		return $out;
	}

	/**
	 * My Account > Wholesale.
	 */
	public function account_content() {
		if ( ! bashaer_can_view_wholesale() ) {
			return;
		}

		$theme = locate_template( array( 'woocommerce/myaccount/wholesale.php' ) );
		$file    = $theme ? $theme : BASHAER_FUNCTIONALITY_PATH . 'templates/myaccount/wholesale.php';

		if ( ! is_readable( $file ) ) {
			return;
		}

		include $file;
	}

	/**
	 * Lot archive/single/tax and the visitor fails the wholesale rule.
	 *
	 * @return bool
	 */
	public static function is_gated_lot_view() {
		return Cpt_Wholesale_Lot::is_lot_view() && ! bashaer_can_view_wholesale();
	}

	/**
	 * Front requests that must not enter the public cache.
	 *
	 * @return bool
	 */
	public static function is_wholesale_front() {
		if ( Cpt_Wholesale_Lot::is_lot_view() ) {
			return true;
		}

		if ( function_exists( 'is_account_page' ) && is_account_page() && get_query_var( self::ACCOUNT_ENDPOINT, false ) !== false ) {
			return true;
		}

		$page_id = (int) get_queried_object_id();

		if ( $page_id <= 0 ) {
			return false;
		}

		$watch = array(
			(int) get_option( Wholesale_Registration::PAGE_OPTION, 0 ),
			(int) get_option( Wholesale_Registration::REGISTER_PAGE_OPTION, 0 ),
			(int) get_option( Wholesale_Registration::TERMS_PAGE_OPTION, 0 ),
		);

		return in_array( $page_id, $watch, true );
	}

	/**
	 * REST/AJAX lock for lot payloads. 403 when the rule fails.
	 *
	 * @return \WP_Error|null
	 */
	public static function rest_forbidden() {
		if ( bashaer_can_view_wholesale() ) {
			return null;
		}

		return new \WP_Error(
			'bashaer_wholesale_forbidden',
			__( 'You cannot view wholesale lots.', 'bashaer' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Current URL for login redirect.
	 *
	 * @return string
	 */
	public static function current_url() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';

		return wp_validate_redirect( home_url( $uri ), home_url( '/' ) );
	}

	/**
	 * @param string $url Menu item URL.
	 * @return bool
	 */
	public static function url_is_lots( $url ) {
		$url = self::normalise_url( $url );

		if ( '' === $url ) {
			return false;
		}

		$prefixes = array(
			get_post_type_archive_link( Cpt_Wholesale_Lot::POST_TYPE ),
			home_url( '/lots/' ),
			home_url( '/lot-category/' ),
			home_url( '/lot-tag/' ),
		);

		foreach ( $prefixes as $prefix ) {
			$prefix = self::normalise_url( (string) $prefix );

			if ( '' === $prefix ) {
				continue;
			}

			if ( $url === $prefix || 0 === strpos( $url, $prefix . '/' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param \WP_Post $item Menu item.
	 * @return bool
	 */
	public static function url_is_portal( $item ) {
		$portal_id = (int) get_option( Wholesale_Registration::PAGE_OPTION, 0 );

		if ( $portal_id > 0 && 'page' === $item->object && (int) $item->object_id === $portal_id ) {
			return true;
		}

		$title = is_string( $item->title ) ? strtolower( $item->title ) : '';

		if ( 'wholesale portal' === $title ) {
			return true;
		}

		$portal = $portal_id ? get_permalink( $portal_id ) : home_url( '/wholesale/' );
		$url    = self::normalise_url( $item->url );
		$portal = self::normalise_url( (string) $portal );

		return '' !== $url && $url === $portal;
	}

	/**
	 * @param string $url URL.
	 * @return string
	 */
	private static function normalise_url( $url ) {
		$url = strtok( (string) $url, '?' );
		$url = untrailingslashit( $url );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * LiteSpeed + WordPress page cache off.
	 */
	private static function nocache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		nocache_headers();

		if ( has_action( 'litespeed_control_set_nocache' ) ) {
			do_action( 'litespeed_control_set_nocache', 'bashaer wholesale' );
		}
	}
}

}

namespace {

defined( 'ABSPATH' ) || exit;

/**
 * Whether a user may see wholesale pricing and lot internals.
 *
 * Logged in AND view_wholesale AND bashaer_wholesale_status === approved.
 * Use this everywhere. Do not copy the condition.
 *
 * @param int|null $user_id User ID. Null = current user.
 * @return bool
 */
function bashaer_can_view_wholesale( $user_id = null ): bool {
	$user_id = null === $user_id ? get_current_user_id() : absint( $user_id );

	if ( $user_id <= 0 ) {
		return false;
	}

	if ( ! user_can( $user_id, \Bashaer\Modules\Roles::CAP_VIEW_PORTAL ) ) {
		return false;
	}

	$status = (string) get_user_meta( $user_id, \Bashaer\Modules\Wholesale_Registration::STATUS_META, true );

	return \Bashaer\Modules\Wholesale_Registration::STATUS_APPROVED === $status;
}

function bashaer_wholesale_register_url(): string {
	return \Bashaer\Modules\Wholesale_Registration::register_url();
}

}
