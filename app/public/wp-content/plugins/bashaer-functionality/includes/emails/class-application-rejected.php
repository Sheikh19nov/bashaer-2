<?php
/**
 * Applicant: application not approved.
 *
 * @package Bashaer
 */

namespace Bashaer\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Neutral rejection email. No reason is given.
 */
class Application_Rejected extends Wholesale_Email {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'bashaer_wholesale_application_rejected';
		$this->customer_email = true;
		$this->title          = __( 'Wholesale application not approved', 'bashaer' );
		$this->description    = __( 'Sent to the applicant when their wholesale account is not approved.', 'bashaer' );
		$this->template_html  = 'emails/wholesale-application-rejected.php';
		$this->template_plain = 'emails/plain/wholesale-application-rejected.php';
		$this->placeholders   = array(
			'{business_name}'  => '',
			'{contact_person}' => '',
		);

		add_action( 'bashaer/wholesale_application_rejected', array( $this, 'trigger' ) );

		parent::__construct();
	}

	/**
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Update on your wholesale application', 'bashaer' );
	}

	/**
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Application update', 'bashaer' );
	}
}
