<?php
/**
 * Applicant: application received.
 *
 * @package Bashaer
 */

namespace Bashaer\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Confirmation email to the applicant.
 */
class Application_Received extends Wholesale_Email {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'bashaer_wholesale_application_received';
		$this->customer_email = true;
		$this->title          = __( 'Wholesale application received', 'bashaer' );
		$this->description    = __( 'Sent to the applicant after they submit a wholesale application.', 'bashaer' );
		$this->template_html  = 'emails/wholesale-application-received.php';
		$this->template_plain = 'emails/plain/wholesale-application-received.php';
		$this->placeholders   = array(
			'{business_name}'  => '',
			'{contact_person}' => '',
		);

		add_action( 'bashaer/wholesale_application_created', array( $this, 'trigger' ) );

		parent::__construct();
	}

	/**
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'We received your wholesale application', 'bashaer' );
	}

	/**
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Application received', 'bashaer' );
	}
}
