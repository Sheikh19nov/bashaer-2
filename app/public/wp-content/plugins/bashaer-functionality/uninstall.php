<?php
/**
 * Uninstall handler.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// We deliberately preserve all data on uninstall.
// Roles, wholesale lots, pages, options, user meta and capabilities stay
// in the database so a reinstall does not wipe the wholesale portal.
