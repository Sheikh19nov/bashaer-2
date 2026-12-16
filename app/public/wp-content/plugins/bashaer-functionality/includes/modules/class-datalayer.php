<?php
/**
 * Google Tag Manager dataLayer (purchase and later events).
 *
 * The live purchase push still lives in includes/datalayer.php.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the GTM container option. Event logic lands in a later step.
 */
class Datalayer {

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_filter( 'bashaer/gtm_container_id', array( $this, 'filter_container_id' ) );
	}

	/**
	 * Prefer the saved container ID when it is non-empty.
	 *
	 * @param string $container_id Default empty.
	 * @return string
	 */
	public function filter_container_id( $container_id ) {
		$saved = get_option( Settings::OPTION_GTM_CONTAINER_ID, '' );

		if ( is_string( $saved ) && '' !== $saved ) {
			return $saved;
		}

		return $container_id;
	}
}
