<?php
/**
 * Admin: new wholesale application.
 *
 * @package Bashaer
 */

namespace Bashaer\Emails;

defined( 'ABSPATH' ) || exit;

use Bashaer\Modules\Settings;

/**
 * Email to store staff when someone applies.
 */
class New_Application extends Wholesale_Email {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'bashaer_wholesale_new_application';
		$this->customer_email = false;
		$this->title          = __( 'New wholesale application', 'bashaer' );
		$this->description    = __( 'Sent to staff when a wholesale application is submitted.', 'bashaer' );
		$this->template_html  = 'emails/wholesale-new-application.php';
		$this->template_plain = 'emails/plain/wholesale-new-application.php';
		$this->placeholders   = array(
			'{business_name}'  => '',
			'{contact_person}' => '',
		);

		add_action( 'bashaer/wholesale_application_created', array( $this, 'trigger' ) );

		parent::__construct();

		$fallback        = (string) get_option( Settings::OPTION_WHOLESALE_NOTIFY, '' );
		$fallback        = is_email( $fallback ) ? $fallback : (string) get_option( 'admin_email' );
		$this->recipient = $this->get_option( 'recipient', $fallback );
	}

	/**
	 * @return string
	 */
	public function get_default_subject() {
		return __( '[{site_title}] New wholesale application: {business_name}', 'bashaer' );
	}

	/**
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'New wholesale application', 'bashaer' );
	}

	/**
	 * Add a recipient field so staff can change who is notified.
	 */
	public function init_form_fields() {
		parent::init_form_fields();

		$this->form_fields = array_merge(
			array(
				'enabled'   => $this->form_fields['enabled'],
				'recipient' => array(
					'title'       => __( 'Recipient(s)', 'bashaer' ),
					'type'        => 'text',
					'description' => __( 'Comma-separated. Defaults to the wholesale notification email, then the site admin email.', 'bashaer' ),
					'placeholder' => '',
					'default'     => '',
					'desc_tip'    => true,
				),
			),
			array_diff_key( $this->form_fields, array( 'enabled' => true ) )
		);
	}
}
