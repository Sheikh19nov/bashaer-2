<?php
/**
 * Shared wholesale WooCommerce email.
 *
 * @package Bashaer
 */

namespace Bashaer\Emails;

defined( 'ABSPATH' ) || exit;

use Bashaer\Modules\Wholesale_Admin;
use Bashaer\Modules\Wholesale_Registration;

/**
 * Base class: store template header/footer, send from orders@bashaer.pk.
 */
abstract class Wholesale_Email extends \WC_Email {

	const FROM_ADDRESS = 'orders@bashaer.pk';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->template_base = BASHAER_FUNCTIONALITY_PATH . 'templates/';
		parent::__construct();
	}

	/**
	 * @param string $from_email Unused store default.
	 * @return string
	 */
	public function get_from_address( $from_email = '' ) {
		unset( $from_email );

		return self::FROM_ADDRESS;
	}

	/**
	 * Send to a wholesale applicant (or the admin recipient for staff emails).
	 *
	 * @param int $user_id User ID.
	 */
	public function trigger( $user_id ) {
		$this->setup_locale();

		$user = get_userdata( (int) $user_id );

		if ( ! $user instanceof \WP_User ) {
			$this->restore_locale();
			return;
		}

		$this->object = $user;

		$app = Wholesale_Registration::get_application( $user->ID );
		$this->placeholders['{business_name}']  = $app['bashaer_business_name'];
		$this->placeholders['{contact_person}'] = $app['bashaer_contact_person'];

		if ( $this->customer_email ) {
			$this->recipient = $user->user_email;
		}

		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send(
				$this->get_recipient(),
				$this->get_subject(),
				$this->get_content(),
				$this->get_headers(),
				$this->get_attachments()
			);
		}

		$this->restore_locale();
	}

	/**
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			$this->template_args( false ),
			'',
			$this->template_base
		);
	}

	/**
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			$this->template_args( true ),
			'',
			$this->template_base
		);
	}

	/**
	 * @param bool $plain Plain text.
	 * @return array
	 */
	protected function template_args( $plain ) {
		$user = $this->object instanceof \WP_User ? $this->object : null;

		return array(
			'user'               => $user,
			'fields'             => $user ? Wholesale_Registration::get_application( $user->ID ) : array(),
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'sent_to_admin'      => ! $this->customer_email,
			'plain_text'         => $plain,
			'email'              => $this,
			'approve_url'        => $user ? Wholesale_Admin::approve_url( $user->ID ) : '',
			'login_url'          => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url(),
			'lots_url'           => Wholesale_Registration::lots_url(),
			'contact_url'        => Wholesale_Registration::contact_url(),
		);
	}
}
