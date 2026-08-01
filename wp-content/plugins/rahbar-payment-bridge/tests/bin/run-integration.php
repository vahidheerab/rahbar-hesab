<?php
/**
 * Run integration tests only against an explicitly configured isolated DB.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

$rpb_wp_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( false === $rpb_wp_tests_dir || ! is_dir( $rpb_wp_tests_dir ) ) {
	fwrite( STDERR, "Integration tests skipped: WP_TESTS_DIR is not configured for an isolated test database.\n" );
	exit( 0 );
}

$rpb_phpunit = dirname( __DIR__, 2 ) . '/vendor/bin/phpunit';
if ( PHP_OS_FAMILY === 'Windows' ) {
	$rpb_phpunit .= '.bat';
}

$rpb_command = escapeshellarg( $rpb_phpunit ) . ' --configuration=' . escapeshellarg( dirname( __DIR__, 2 ) . '/phpunit-integration.xml.dist' );
passthru( $rpb_command, $rpb_exit_code );
exit( $rpb_exit_code );

