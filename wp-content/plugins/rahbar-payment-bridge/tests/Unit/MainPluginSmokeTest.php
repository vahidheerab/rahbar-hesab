<?php
/**
 * Main plugin file smoke tests.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class MainPluginSmokeTest extends TestCase {

	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_plugin_loads_and_degrades_safely_without_woocommerce(): void {
		rpb_test_reset_state();
		require dirname( __DIR__, 2 ) . '/rahbar-payment-bridge.php';

		do_action( 'plugins_loaded' );

		self::assertArrayHasKey( RPB_PLUGIN_FILE, $GLOBALS['rpb_test_activation_hooks'] );
		self::assertArrayHasKey( RPB_PLUGIN_FILE, $GLOBALS['rpb_test_deactivation_hooks'] );
		self::assertArrayHasKey( 'admin_notices', $GLOBALS['rpb_test_hooks'] );
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_plugin_loads_without_dependency_notice_when_woocommerce_is_compatible(): void {
		rpb_test_reset_state();
		define( 'WC_VERSION', '10.8.1' );
		require dirname( __DIR__, 2 ) . '/rahbar-payment-bridge.php';

		do_action( 'plugins_loaded' );

		self::assertArrayNotHasKey( 'admin_notices', $GLOBALS['rpb_test_hooks'] );
		call_user_func( $GLOBALS['rpb_test_activation_hooks'][ RPB_PLUGIN_FILE ] );
		call_user_func( $GLOBALS['rpb_test_deactivation_hooks'][ RPB_PLUGIN_FILE ] );
		self::assertSame( '0.0.0', $GLOBALS['rpb_test_options']['rpb_db_version'] );
	}
}

