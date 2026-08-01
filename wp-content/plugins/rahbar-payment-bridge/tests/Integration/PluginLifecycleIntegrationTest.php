<?php
/**
 * Isolated WordPress lifecycle integration test.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Tests\Integration;

use Rahbar\PaymentBridge\Infrastructure\WordPress\Activator;
use Rahbar\PaymentBridge\Infrastructure\WordPress\Deactivator;
use Rahbar\PaymentBridge\Infrastructure\WordPress\Migrations;
use WP_UnitTestCase;

final class PluginLifecycleIntegrationTest extends WP_UnitTestCase {

	public function test_activation_and_deactivation_preserve_schema_state(): void {
		$activator = new Activator( new Migrations() );
		$activator->activate();
		( new Deactivator() )->deactivate();

		self::assertSame( Migrations::SCHEMA_VERSION, get_option( RPB_DB_VERSION_OPTION ) );
	}
}

