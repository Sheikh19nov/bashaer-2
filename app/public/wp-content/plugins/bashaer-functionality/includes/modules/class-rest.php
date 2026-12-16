<?php
/**
 * REST routes owned by this plugin.
 *
 * Cart count, load more and quick view still live in the procedural includes.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Registers additional REST routes.
 */
class Rest {

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register routes. Endpoints themselves land in a later step.
	 */
	public function register_routes() {}
}
