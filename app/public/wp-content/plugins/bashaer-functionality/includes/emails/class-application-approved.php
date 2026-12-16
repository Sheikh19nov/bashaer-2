<?php
/**
 * Applicant: application approved.
 *
 * @package Bashaer
 */

namespace Bashaer\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Approval email with login and lots links.
 */
class Application_Approved extends Wholesale_Email {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'bashaer_wholesale_application_approved';
		$this->customer_email = true;
		$this->title          = __( 'Wholesale application approved', 'bashaer' );
		$this->description    = __( 'Sent to the applicant when their wholesale account is approved.', 'bashaer' );
		$this->template_html  = 'emails/wholesale-application-approved.php';
		$this->template_plain = 'emails/plain/wholesale-application-approved.php';
		$this->placeholders   = array(
			'{business_name}'  => '',
			'{contact_person}' => '',
		);

		add_action( 'bashaer/wholesale_application_approved', array( $this, 'trigger' ) );

		parent::__construct();
	}

	/**
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Your wholesale account is approved', 'bashaer' );
	}

	/**
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'You are approved', 'bashaer' );
	}
}
