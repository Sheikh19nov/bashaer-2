<?php
/**
 * WhatsApp number supplied to the theme via filters.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the stored WhatsApp number and hands it to theme helpers.
 */
class Whatsapp {

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_filter( 'bashaer/whatsapp_number', array( $this, 'filter_number' ) );
		add_filter( 'bashaer/whatsapp_enabled', array( $this, 'filter_enabled' ) );
	}

	/**
	 * Prefer the saved option when it is non-empty.
	 *
	 * @param string $number Default E.164 digits from the theme.
	 * @return string
	 */
	public function filter_number( $number ) {
		$saved = get_option( Settings::OPTION_WHATSAPP_NUMBER, '' );

		if ( is_string( $saved ) && '' !== $saved ) {
			return $saved;
		}

		return $number;
	}

	/**
	 * Whether the floating widget should render.
	 *
	 * @param bool $enabled Default true.
	 * @return bool
	 */
	public function filter_enabled( $enabled ) {
		$saved = get_option( Settings::OPTION_WHATSAPP_ENABLED, 'yes' );

		if ( 'yes' === $saved ) {
			return true;
		}

		if ( 'no' === $saved ) {
			return false;
		}

		return (bool) $enabled;
	}
}
