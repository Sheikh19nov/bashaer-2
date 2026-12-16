<?php
/**
 * Admin and front-end assets.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues CSS and JS with a filemtime() version string.
 */
class Assets {

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_front' ) );
	}

	/**
	 * Load admin CSS/JS on Bashaer screens and the users list.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_admin( $hook_suffix ) {
		/**
		 * Filter the admin page hooks that receive Bashaer assets.
		 *
		 * @param string[] $hooks Hook suffixes.
		 */
		$hooks = (array) apply_filters(
			'bashaer/admin_asset_hooks',
			array(
				'woocommerce_page_bashaer',
				'woocommerce_page_bashaer-wholesale-applications',
				'users.php',
				'user-edit.php',
				'index.php',
			)
		);

		$screen        = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_lots_admin = $screen && Cpt_Wholesale_Lot::POST_TYPE === $screen->post_type;
		$is_lot_edit   = $is_lots_admin && in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true );

		if ( ! $is_lots_admin && ! in_array( $hook_suffix, $hooks, true ) ) {
			return;
		}

		$css_rel = 'assets/admin/admin.css';
		$js_rel  = 'assets/admin/admin.js';
		$css     = BASHAER_FUNCTIONALITY_PATH . $css_rel;
		$js      = BASHAER_FUNCTIONALITY_PATH . $js_rel;

		if ( is_readable( $css ) ) {
			wp_enqueue_style(
				'bashaer-admin',
				BASHAER_FUNCTIONALITY_URL . $css_rel,
				array(),
				(string) filemtime( $css )
			);
		}

		if ( $is_lot_edit ) {
			$edit_rel = 'assets/admin/lot-edit.css';
			$edit_css = BASHAER_FUNCTIONALITY_PATH . $edit_rel;

			if ( is_readable( $edit_css ) ) {
				wp_enqueue_style(
					'bashaer-lot-edit',
					BASHAER_FUNCTIONALITY_URL . $edit_rel,
					array( 'bashaer-admin' ),
					(string) filemtime( $edit_css )
				);
			}
		}

		if ( is_readable( $js ) ) {
			$deps = ( $is_lots_admin && 'edit.php' === $hook_suffix ) ? array( 'inline-edit-post' ) : array();

			wp_enqueue_script(
				'bashaer-admin',
				BASHAER_FUNCTIONALITY_URL . $js_rel,
				$deps,
				(string) filemtime( $js ),
				true
			);
		}
	}

	/**
	 * Front-end styles for registration and daily lots.
	 */
	public function enqueue_front() {
		$this->enqueue_register_css();
		$this->enqueue_lots_css();
	}

	/**
	 * Load the registration form stylesheet when the shortcode is on the page.
	 */
	private function enqueue_register_css() {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_post();

		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$register_id = (int) get_option( Wholesale_Registration::REGISTER_PAGE_OPTION, 0 );
		$has_form    = has_shortcode( $post->post_content, 'bashaer_wholesale_register' );

		if ( ! $has_form && $register_id !== (int) $post->ID ) {
			return;
		}

		$css_rel = 'assets/css/wholesale-register.css';
		$css     = BASHAER_FUNCTIONALITY_PATH . $css_rel;

		if ( ! is_readable( $css ) ) {
			return;
		}

		wp_enqueue_style(
			'bashaer-wholesale-register',
			BASHAER_FUNCTIONALITY_URL . $css_rel,
			array(),
			(string) filemtime( $css )
		);
	}

	/**
	 * Lots CSS on archive, taxonomy and single lot screens.
	 */
	private function enqueue_lots_css() {
		$on_account = function_exists( 'is_account_page' )
			&& is_account_page()
			&& false !== get_query_var( Wholesale_Access::ACCOUNT_ENDPOINT, false );

		if ( ! Cpt_Wholesale_Lot::is_lot_view() && ! $on_account ) {
			return;
		}

		$css_rel = 'assets/css/lots.css';
		$css     = BASHAER_FUNCTIONALITY_PATH . $css_rel;

		if ( ! is_readable( $css ) ) {
			return;
		}

		wp_enqueue_style(
			'bashaer-lots',
			BASHAER_FUNCTIONALITY_URL . $css_rel,
			array(),
			(string) filemtime( $css )
		);
	}
}
