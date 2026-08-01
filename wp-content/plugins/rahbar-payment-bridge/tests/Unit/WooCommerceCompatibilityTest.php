<?php
/**
 * WooCommerce feature declaration tests.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Rahbar\PaymentBridge\Infrastructure\WordPress\WooCommerceCompatibility;

final class WooCommerceCompatibilityTest extends TestCase {

	protected function setUp(): void {
		rpb_test_reset_state();
	}

	public function test_hpos_declaration_is_not_registered_before_readiness_gate(): void {
		$compatibility = new WooCommerceCompatibility( false );

		$compatibility->register_hooks();

		self::assertArrayNotHasKey( 'before_woocommerce_init', $GLOBALS['rpb_test_hooks'] );
	}

	public function test_ready_flag_registers_only_the_declaration_hook(): void {
		$compatibility = new WooCommerceCompatibility( true );

		$compatibility->register_hooks();

		self::assertCount( 1, $GLOBALS['rpb_test_hooks']['before_woocommerce_init'][10] );
	}
}

