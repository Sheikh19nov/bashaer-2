<?php
/**
 * Uninstall. Draft products are left in place so a deactivate cannot delete the catalogue.
 *
 * @package Bashaer_Sofa
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'bashaer_sofa_seed_stamp' );
delete_option( 'bashaer_sofa_seed_ok' );
