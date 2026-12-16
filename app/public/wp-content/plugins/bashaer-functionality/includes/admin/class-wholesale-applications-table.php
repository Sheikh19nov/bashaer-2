<?php
/**
 * Pending wholesale applications list table.
 *
 * @package Bashaer
 */

namespace Bashaer\Admin;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

use Bashaer\Modules\Roles;
use Bashaer\Modules\Wholesale_Admin;
use Bashaer\Modules\Wholesale_Registration;

/**
 * WP_List_Table of pending wholesale applicants.
 */
class Wholesale_Applications_Table extends \WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'bashaer_wholesale_application',
				'plural'   => 'bashaer_wholesale_applications',
				'ajax'     => false,
			)
		);
	}

	/**
	 * @return string
	 */
	public function no_items() {
		return __( 'No pending wholesale applications.', 'bashaer' );
	}

	/**
	 * @return array<string, string>
	 */
	public function get_columns() {
		return array(
			'cb'             => '<input type="checkbox" />',
			'business'       => __( 'Business name', 'bashaer' ),
			'contact'        => __( 'Contact person', 'bashaer' ),
			'email'          => __( 'Email', 'bashaer' ),
			'phone'          => __( 'Phone', 'bashaer' ),
			'city'           => __( 'City', 'bashaer' ),
			'type'           => __( 'Business type', 'bashaer' ),
			'ntn'            => __( 'NTN or CNIC', 'bashaer' ),
			'volume'         => __( 'Monthly volume', 'bashaer' ),
			'heard'          => __( 'How they heard', 'bashaer' ),
			'applied'        => __( 'Applied', 'bashaer' ),
		);
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_bulk_actions() {
		return array(
			'approve' => __( 'Approve', 'bashaer' ),
			'reject'  => __( 'Reject', 'bashaer' ),
		);
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="wholesale_users[]" value="%d" />',
			(int) $item->ID
		);
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_business( $item ) {
		$name    = (string) get_user_meta( $item->ID, 'bashaer_business_name', true );
		$approve = '<a href="' . esc_url( Wholesale_Admin::approve_url( $item->ID ) ) . '">' . esc_html__( 'Approve', 'bashaer' ) . '</a>';
		$reject  = '<a href="' . esc_url( Wholesale_Admin::reject_url( $item->ID ) ) . '">' . esc_html__( 'Reject', 'bashaer' ) . '</a>';

		return '<strong>' . esc_html( $name ) . '</strong> ' . $this->row_actions( array( 'approve' => $approve, 'reject' => $reject ) );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_contact( $item ) {
		return esc_html( (string) get_user_meta( $item->ID, 'bashaer_contact_person', true ) );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_email( $item ) {
		return esc_html( $item->user_email );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_phone( $item ) {
		return esc_html( (string) get_user_meta( $item->ID, 'bashaer_phone', true ) );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_city( $item ) {
		return esc_html( (string) get_user_meta( $item->ID, 'bashaer_city', true ) );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_type( $item ) {
		$app = Wholesale_Registration::get_application( $item->ID );

		return esc_html( $app['bashaer_business_type_label'] );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_ntn( $item ) {
		$value = (string) get_user_meta( $item->ID, 'bashaer_ntn_cnic', true );

		return '' === $value ? '—' : esc_html( $value );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_volume( $item ) {
		$app = Wholesale_Registration::get_application( $item->ID );

		return esc_html( $app['bashaer_monthly_volume_label'] );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_heard( $item ) {
		$value = (string) get_user_meta( $item->ID, 'bashaer_heard_about', true );

		return '' === $value ? '—' : esc_html( $value );
	}

	/**
	 * @param \WP_User $item User.
	 * @return string
	 */
	protected function column_applied( $item ) {
		$stamp = (int) get_user_meta( $item->ID, Wholesale_Registration::APPLIED_META, true );

		if ( $stamp <= 0 ) {
			return '—';
		}

		return esc_html( wp_date( 'd M Y', $stamp ) );
	}

	/**
	 * Query pending applicants and run bulk actions.
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->process_bulk_action();

		$per_page = 20;
		$paged    = $this->get_pagenum();

		$query = new \WP_User_Query(
			array(
				'role'       => Roles::role_slug(),
				'meta_key'   => Wholesale_Registration::STATUS_META,
				'meta_value' => Wholesale_Registration::STATUS_PENDING,
				'number'     => $per_page,
				'paged'      => $paged,
				'orderby'    => 'registered',
				'order'      => 'DESC',
			)
		);

		$this->items = $query->get_results();
		$total       = (int) $query->get_total();

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total / $per_page ),
			)
		);
	}

	/**
	 * Bulk approve / reject.
	 */
	protected function process_bulk_action() {
		$action = $this->current_action();

		if ( ! in_array( $action, array( 'approve', 'reject' ), true ) ) {
			return;
		}

		check_admin_referer( 'bulk-' . $this->_args['plural'] );

		if ( ! current_user_can( 'edit_users' ) ) {
			return;
		}

		$ids = isset( $_POST['wholesale_users'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['wholesale_users'] ) ) : array();
		$ids = array_filter( $ids );
		$n   = 0;

		foreach ( $ids as $user_id ) {
			if ( Wholesale_Admin::set_status( $user_id, $action ) ) {
				++$n;
			}
		}

		if ( $n > 0 ) {
			Wholesale_Admin::redirect_after_status( $action, $n );
		}
	}
}
