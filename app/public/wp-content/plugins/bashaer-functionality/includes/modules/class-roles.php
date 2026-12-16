<?php
/**
 * Wholesale role and capabilities.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Creates wholesale_customer (cloned from customer) and grants view_wholesale.
 *
 * Capability changes run only from bashaer_upgrade() / bashaer_activate(), never
 * on a normal page load.
 */
class Roles {

	/**
	 * Role slug.
	 */
	const ROLE = 'wholesale_customer';

	/**
	 * Front-end capability for the wholesale portal.
	 */
	const CAP_VIEW_PORTAL = 'view_wholesale';

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {}

	/**
	 * Create wholesale_customer if missing, cloned from customer, then re-apply caps.
	 *
	 * Idempotent. add_role() is a no-op when the role already exists.
	 */
	public static function create_roles() {
		$slug = self::role_slug();
		$caps = self::customer_capabilities();
		$caps[ self::CAP_VIEW_PORTAL ] = true;

		$existing = get_role( $slug );

		if ( ! $existing ) {
			add_role( $slug, 'Wholesale customer', $caps );
		} else {
			foreach ( $caps as $cap => $grant ) {
				if ( $grant ) {
					$existing->add_cap( $cap );
				}
			}
		}

		self::apply_capabilities();
	}

	/**
	 * Grant view_wholesale to the wholesale role, administrator and shop_manager.
	 *
	 * Also keeps wholesale_lot caps on admin roles. Never removes a role or a user.
	 */
	public static function apply_capabilities() {
		$lot_caps = Cpt_Wholesale_Lot::capabilities();

		$admin_caps = array_merge(
			array_fill_keys( $lot_caps, true ),
			array( self::CAP_VIEW_PORTAL => true )
		);

		self::grant( 'administrator', $admin_caps );
		self::grant( 'shop_manager', $admin_caps );
		self::grant(
			self::role_slug(),
			array( self::CAP_VIEW_PORTAL => true )
		);
	}

	/**
	 * Filterable role slug.
	 *
	 * @return string
	 */
	public static function role_slug() {
		/**
		 * Filter the wholesale customer role slug.
		 *
		 * @param string $role Role slug.
		 */
		$role = apply_filters( 'bashaer/wholesale_role', self::ROLE );

		return is_string( $role ) && '' !== $role ? $role : self::ROLE;
	}

	/**
	 * Capabilities copied from WooCommerce's customer role.
	 *
	 * @return array<string, bool>
	 */
	private static function customer_capabilities() {
		$customer = get_role( 'customer' );

		if ( $customer && is_array( $customer->capabilities ) ) {
			return $customer->capabilities;
		}

		return array( 'read' => true );
	}

	/**
	 * Add capabilities to a role when that role exists.
	 *
	 * @param string $role Role slug.
	 * @param array  $caps Capability => bool.
	 */
	private static function grant( $role, $caps ) {
		$object = get_role( $role );

		if ( ! $object ) {
			return;
		}

		foreach ( $caps as $cap => $grant ) {
			if ( $grant ) {
				$object->add_cap( $cap );
			}
		}
	}
}
