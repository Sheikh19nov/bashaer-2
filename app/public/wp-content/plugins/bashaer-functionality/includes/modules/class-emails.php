<?php
/**
 * WooCommerce emails for wholesale registration.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

use Bashaer\Emails\Application_Approved;
use Bashaer\Emails\Application_Received;
use Bashaer\Emails\Application_Rejected;
use Bashaer\Emails\New_Application;
use Bashaer\Emails\New_Lot;

/**
 * Registers custom WooCommerce email classes.
 */
class Emails {

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_filter( 'woocommerce_email_classes', array( $this, 'register_emails' ) );
	}

	/**
	 * Add Bashaer email classes.
	 *
	 * @param array $emails WooCommerce email class map.
	 * @return array
	 */
	public function register_emails( $emails ) {
		if ( ! is_array( $emails ) ) {
			$emails = array();
		}

		if ( isset( $emails['bashaer_wholesale_new_application'] ) ) {
			return $emails;
		}

		$base = BASHAER_FUNCTIONALITY_PATH . 'includes/emails/';
		require_once $base . 'class-wholesale-email.php';
		require_once $base . 'class-new-application.php';
		require_once $base . 'class-application-received.php';
		require_once $base . 'class-application-approved.php';
		require_once $base . 'class-application-rejected.php';
		require_once $base . 'class-new-lot.php';

		$emails['bashaer_wholesale_new_application']      = new New_Application();
		$emails['bashaer_wholesale_application_received'] = new Application_Received();
		$emails['bashaer_wholesale_application_approved'] = new Application_Approved();
		$emails['bashaer_wholesale_application_rejected'] = new Application_Rejected();
		$emails['bashaer_wholesale_new_lot']              = new New_Lot();

		return $emails;
	}
}
