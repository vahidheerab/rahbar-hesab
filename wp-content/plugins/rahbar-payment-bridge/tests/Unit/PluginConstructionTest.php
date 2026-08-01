<?php
/**
 * Composition root tests.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Rahbar\PaymentBridge\Infrastructure\WordPress\EnvironmentChecker;
use Rahbar\PaymentBridge\Infrastructure\WordPress\EnvironmentIssue;
use Rahbar\PaymentBridge\Infrastructure\WordPress\WooCommerceCompatibility;
use Rahbar\PaymentBridge\Plugin;
use Rahbar\PaymentBridge\Presentation\Admin\DependencyNotice;

final class PluginConstructionTest extends TestCase {

	protected function setUp(): void {
		rpb_test_reset_state();
	}

	public function test_constructor_has_no_hook_or_network_side_effect(): void {
		$plugin = $this->create_plugin( '10.8.1' );

		self::assertInstanceOf( Plugin::class, $plugin );
		self::assertSame( array(), $GLOBALS['rpb_test_hooks'] );
	}

	public function test_hook_registration_is_explicit_and_idempotent(): void {
		$plugin = $this->create_plugin( '10.8.1' );

		$plugin->register_hooks();
		$plugin->register_hooks();

		self::assertCount( 1, $GLOBALS['rpb_test_hooks']['plugins_loaded'][20] );
		self::assertCount( 1, $GLOBALS['rpb_test_hooks']['init'][10] );
		self::assertArrayNotHasKey( 'before_woocommerce_init', $GLOBALS['rpb_test_hooks'] );
	}

	public function test_healthy_runtime_becomes_ready_without_admin_notice(): void {
		$plugin = $this->create_plugin( '10.8.1' );

		$plugin->boot();

		self::assertTrue( $plugin->is_ready() );
		self::assertNull( $plugin->blocking_issue() );
		self::assertArrayNotHasKey( 'admin_notices', $GLOBALS['rpb_test_hooks'] );
	}

	public function test_missing_woocommerce_stops_boot_and_registers_actionable_notice(): void {
		$plugin = $this->create_plugin( null );

		$plugin->boot();

		self::assertFalse( $plugin->is_ready() );
		self::assertSame( EnvironmentIssue::WOOCOMMERCE_MISSING, $plugin->blocking_issue() );
		self::assertCount( 1, $GLOBALS['rpb_test_hooks']['admin_notices'][10] );
	}

	private function create_plugin(?string $woocommerce_version): Plugin {
		return new Plugin(
			new EnvironmentChecker( '8.1.32', '7.0.2', $woocommerce_version, '8.1.0', '7.0.0', '10.8.0' ),
			new DependencyNotice(),
			new WooCommerceCompatibility( false )
		);
	}
}

