<?php
/**
 * Email approved buyers when a new lot is published.
 *
 * @package Bashaer
 */

namespace Bashaer\Emails;

defined( 'ABSPATH' ) || exit;

use Bashaer\Modules\Cpt_Wholesale_Lot;
use Bashaer\Modules\Lot_Ops;

/**
 * Batched new-lot notice.
 */
class New_Lot extends Wholesale_Email {

	/**
	 * Lot being announced.
	 *
	 * @var \WP_Post|null
	 */
	protected $lot = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'bashaer_wholesale_new_lot';
		$this->customer_email = true;
		$this->title          = __( 'New daily lot', 'bashaer' );
		$this->description    = __( 'Sent to approved wholesale customers when a lot is published with “Email approved buyers” checked. Sent in batches of 50.', 'bashaer' );
		$this->template_html  = 'emails/wholesale-new-lot.php';
		$this->template_plain = 'emails/plain/wholesale-new-lot.php';
		$this->placeholders   = array(
			'{business_name}'  => '',
			'{contact_person}' => '',
			'{lot_title}'      => '',
			'{lot_ref}'        => '',
		);

		parent::__construct();
	}

	/**
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'New lot: {lot_title}', 'bashaer' );
	}

	/**
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'A new lot is up', 'bashaer' );
	}

	/**
	 * @param int $user_id User ID.
	 * @param int $lot_id  Lot post ID.
	 */
	public function trigger( $user_id, $lot_id = 0 ) {
		$lot = get_post( (int) $lot_id );

		if ( ! $lot instanceof \WP_Post || Cpt_Wholesale_Lot::POST_TYPE !== $lot->post_type ) {
			return;
		}

		$this->lot = $lot;
		$this->placeholders['{lot_title}'] = $lot->post_title;
		$this->placeholders['{lot_ref}']   = (string) get_post_meta( $lot->ID, Cpt_Wholesale_Lot::META_REF, true );

		parent::trigger( $user_id );
	}

	/**
	 * @param bool $plain Plain text.
	 * @return array
	 */
	protected function template_args( $plain ) {
		$args = parent::template_args( $plain );
		$lot  = $this->lot;
		$user = $this->object instanceof \WP_User ? $this->object : null;

		$args['lot']             = $lot;
		$args['lot_url']         = $lot ? get_permalink( $lot ) : '';
		$args['lot_ref']         = $lot ? (string) get_post_meta( $lot->ID, Cpt_Wholesale_Lot::META_REF, true ) : '';
		$args['lot_price']       = $lot ? get_post_meta( $lot->ID, Cpt_Wholesale_Lot::META_PRICE, true ) : '';
		$args['lot_quantity']    = $lot ? get_post_meta( $lot->ID, Cpt_Wholesale_Lot::META_QUANTITY, true ) : '';
		$args['unsubscribe_url'] = $user ? Lot_Ops::unsub_url( $user->ID ) : '';

		return $args;
	}
}
