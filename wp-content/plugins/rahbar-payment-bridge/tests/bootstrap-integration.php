<?php
/**
 * WordPress/WooCommerce integration-test bootstrap.
 *
 * This file must only target an isolated test database.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

$rpb_wp_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( false === $rpb_wp_tests_dir || ! is_dir( $rpb_wp_tests_dir ) ) {
	throw new RuntimeException( 'WP_TESTS_DIR must point to an isolated WordPress test library.' );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills' );

require_once $rpb_wp_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		$woocommerce_file = getenv( 'RPB_WOOCOMMERCE_PLUGIN_FILE' );
		if ( false !== $woocommerce_file && is_readable( $woocommerce_file ) ) {
			require_once $woocommerce_file;
		}

		require_once dirname( __DIR__ ) . '/rahbar-payment-bridge.php';
	}
);

require $rpb_wp_tests_dir . '/includes/bootstrap.php';

