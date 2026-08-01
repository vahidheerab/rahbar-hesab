<?php
/**
 * Uninstall policy for Rahbar Payment Bridge.
 *
 * Financial and integration data is deliberately retained by default.
 * Destructive cleanup requires an explicit product decision and ADR.
 *
 * @package RahbarPaymentBridge
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Intentionally preserve all options and future payment/audit tables.

