<?php
/**
 * Plugin Name:       Bashaer Functionality
 * Plugin URI:        https://bashaer.pk/
 * Description:       Business logic for the Bashaer store: endpoints, WooCommerce hooks, roles and admin behaviour. Survives a theme switch.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Requires Plugins:  woocommerce
 * Author:            Bashaer
 * Author URI:        https://bashaer.pk/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bashaer
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.1.1
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

define( 'BASHAER_FUNCTIONALITY_VERSION', '1.1.0' );
define( 'BASHAER_FUNCTIONALITY_DB_VERSION', 5 );
define( 'BASHAER_FUNCTIONALITY_FILE', __FILE__ );
define( 'BASHAER_FUNCTIONALITY_PATH', plugin_dir_path( __FILE__ ) );
define( 'BASHAER_FUNCTIONALITY_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 *
 * Must run on before_woocommerce_init or WooCommerce ignores it.
 */
function bashaer_declare_woocommerce_compatibility() {
	if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		return;
	}

	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
		'custom_order_tables',
		BASHAER_FUNCTIONALITY_FILE,
		true
	);
	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
		'cart_checkout_blocks',
		BASHAER_FUNCTIONALITY_FILE,
		false // we deliberately use the classic shortcode checkout
	);
}
add_action( 'before_woocommerce_init', 'bashaer_declare_woocommerce_compatibility' );

/**
 * Load every include. Safe to call more than once (require_once).
 */
function bashaer_require_files() {
	$dir = BASHAER_FUNCTIONALITY_PATH . 'includes/';

	require_once $dir . 'performance.php';

	require_once $dir . 'cart-count.php';
	require_once $dir . 'category-grid.php';
	require_once $dir . 'home-catalog.php';
	require_once $dir . 'products-rest.php';
	require_once $dir . 'buy-now.php';
	require_once $dir . 'checkout.php';
	require_once $dir . 'discount-badge.php';
	require_once $dir . 'quick-view.php';
	require_once $dir . 'datalayer.php';
	require_once $dir . 'seo.php';
	require_once $dir . 'redirects.php';
	require_once $dir . 'storefront.php';
	require_once $dir . 'catalog.php';
	require_once $dir . 'cli-catalog.php';
	require_once $dir . 'security.php';
	require_once $dir . 'swing-chair/selection.php';
	require_once $dir . 'swing-chair/config.php';
	require_once $dir . 'swing-chair/cart.php';
	require_once $dir . 'swing-chair/products.php';

	require_once $dir . 'modules/class-roles.php';
	require_once $dir . 'modules/class-cpt-wholesale-lot.php';
	require_once $dir . 'modules/class-acf-fields.php';
	require_once $dir . 'modules/class-wholesale-registration.php';
	require_once $dir . 'modules/class-site-pages.php';
	require_once $dir . 'modules/class-wholesale-access.php';
	require_once $dir . 'modules/class-wholesale-admin.php';
	require_once $dir . 'modules/class-lot-ops.php';
	require_once $dir . 'modules/class-emails.php';
	require_once $dir . 'modules/class-shortcodes.php';
	require_once $dir . 'modules/class-rest.php';
	require_once $dir . 'modules/class-whatsapp.php';
	require_once $dir . 'modules/class-datalayer.php';
	require_once $dir . 'modules/class-settings.php';
	require_once $dir . 'modules/class-assets.php';
}

/**
 * Whether WooCommerce is installed and active.
 *
 * @return bool
 */
function bashaer_woocommerce_is_active() {
	if ( class_exists( 'WooCommerce', false ) ) {
		return true;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	return is_plugin_active( 'woocommerce/woocommerce.php' );
}

/**
 * Whether Advanced Custom Fields is available.
 *
 * @return bool
 */
function bashaer_acf_is_active() {
	return class_exists( 'ACF' ) || function_exists( 'acf_add_local_field_group' );
}

/**
 * Warn that ACF field groups are skipped. Other modules still load.
 */
function bashaer_missing_acf_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>'
		. esc_html__( 'Bashaer Functionality: Advanced Custom Fields is not active. Wholesale lot field groups are skipped; everything else still loads.', 'bashaer' )
		. '</p></div>';
}

/**
 * Admin notice when WooCommerce is missing.
 */
function bashaer_missing_woocommerce_notice() {
	echo '<div class="notice notice-error"><p>'
		. esc_html__( 'Bashaer Functionality requires WooCommerce to be active.', 'bashaer' )
		. '</p></div>';
}

/**
 * Idempotent role, capability and page setup.
 */
function bashaer_reapply_schema() {
	\Bashaer\Modules\Roles::create_roles();
	\Bashaer\Modules\Roles::apply_capabilities();
	\Bashaer\Modules\Wholesale_Registration::create_pages();
}

/**
 * Bring stored schema up to BASHAER_FUNCTIONALITY_DB_VERSION.
 *
 * Version-keyed, idempotent, never deletes user data, never flushes
 * rewrite rules. Safe to call on every request when the stored version
 * is behind.
 */
function bashaer_upgrade() {
	$stored = (int) get_option( 'bashaer_db_version', 0 );

	for ( $version = 1; $version <= BASHAER_FUNCTIONALITY_DB_VERSION; $version++ ) {
		if ( $stored >= $version ) {
			continue;
		}

		bashaer_reapply_schema();
		$stored = $version;
		update_option( 'bashaer_db_version', $stored );
	}
}

/**
 * Boot modules. Only if WooCommerce is actually active.
 */
function bashaer_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'bashaer_missing_woocommerce_notice' );
		return;
	}

	bashaer_require_files();

	if ( ! bashaer_acf_is_active() ) {
		add_action( 'admin_notices', 'bashaer_missing_acf_notice' );
	}

	$modules = array(
		new \Bashaer\Modules\Roles(),
		new \Bashaer\Modules\Cpt_Wholesale_Lot(),
		new \Bashaer\Modules\Wholesale_Registration(),
		new \Bashaer\Modules\Site_Pages(),
		new \Bashaer\Modules\Wholesale_Access(),
		new \Bashaer\Modules\Wholesale_Admin(),
		new \Bashaer\Modules\Lot_Ops(),
		new \Bashaer\Modules\Emails(),
		new \Bashaer\Modules\Shortcodes(),
		new \Bashaer\Modules\Rest(),
		new \Bashaer\Modules\Whatsapp(),
		new \Bashaer\Modules\Datalayer(),
		new \Bashaer\Modules\Settings(),
		new \Bashaer\Modules\Assets(),
	);

	if ( bashaer_acf_is_active() ) {
		$modules[] = new \Bashaer\Modules\Acf_Fields();
	}

	foreach ( $modules as $module ) {
		$module->hooks();
	}

	$GLOBALS['bashaer_modules'] = $modules;

	if ( (int) get_option( 'bashaer_db_version', 0 ) < BASHAER_FUNCTIONALITY_DB_VERSION ) {
		bashaer_upgrade();
	}
}
add_action( 'plugins_loaded', 'bashaer_boot', 5 );

/**
 * Translations. Modules must not call __() or esc_html__() before init.
 */
function bashaer_load_textdomain() {
	load_plugin_textdomain( 'bashaer', false, dirname( plugin_basename( BASHAER_FUNCTIONALITY_FILE ) ) . '/languages' );
}
add_action( 'init', 'bashaer_load_textdomain' );

/**
 * Run on plugin activation.
 */
function bashaer_activate() {
	if ( ! bashaer_woocommerce_is_active() ) {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		deactivate_plugins( plugin_basename( BASHAER_FUNCTIONALITY_FILE ) );

		wp_die(
			esc_html__( 'Bashaer Functionality requires WooCommerce to be installed and active. Activate WooCommerce first, then try again.', 'bashaer' ),
			esc_html__( 'Plugin activation failed', 'bashaer' ),
			array( 'back_link' => true )
		);
	}

	bashaer_require_files();
	\Bashaer\Modules\Roles::create_roles();
	\Bashaer\Modules\Cpt_Wholesale_Lot::register();
	\Bashaer\Modules\Wholesale_Access::register_endpoint();
	flush_rewrite_rules();
	\Bashaer\Modules\Wholesale_Registration::create_pages();
	bashaer_upgrade();
}

/**
 * Run on plugin deactivation.
 *
 * Leaves stored data in place. Unschedules lot cron and flushes rewrite rules.
 */
function bashaer_deactivate() {
	bashaer_require_files();
	\Bashaer\Modules\Lot_Ops::unschedule();
	flush_rewrite_rules();
}

register_activation_hook( BASHAER_FUNCTIONALITY_FILE, 'bashaer_activate' );
register_deactivation_hook( BASHAER_FUNCTIONALITY_FILE, 'bashaer_deactivate' );

/**
 * Shared logger.
 *
 * @param string $message Log message.
 * @param string $level   wc_get_logger level.
 */
if ( ! function_exists( 'bashaer_log' ) ) {
	function bashaer_log( $message, $level = 'info' ) {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log( $level, $message, array( 'source' => 'bashaer' ) );
		}
	}
}
