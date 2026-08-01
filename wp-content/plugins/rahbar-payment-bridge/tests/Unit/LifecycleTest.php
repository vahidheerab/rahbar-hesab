<?php
/**
 * Plugin lifecycle tests.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Rahbar\PaymentBridge\Infrastructure\WordPress\Activator;
use Rahbar\PaymentBridge\Infrastructure\WordPress\Deactivator;
use Rahbar\PaymentBridge\Infrastructure\WordPress\Migrations;

final class LifecycleTest extends TestCase {

	protected function setUp(): void {
		rpb_test_reset_state();
		if ( ! defined( 'RPB_DB_VERSION_OPTION' ) ) {
			define( 'RPB_DB_VERSION_OPTION', 'rpb_db_version' );
		}
	}

	public function test_activation_is_idempotent(): void {
		$activator = new Activator( new Migrations() );

		$activator->activate();
		$activator->activate();

		self::assertSame( Migrations::SCHEMA_VERSION, $GLOBALS['rpb_test_options']['rpb_db_version'] );
		self::assertCount( 1, $GLOBALS['rpb_test_options'] );
	}

	public function test_deactivation_preserves_persistent_data(): void {
		$GLOBALS['rpb_test_options']['rpb_db_version'] = Migrations::SCHEMA_VERSION;

		( new Deactivator() )->deactivate();

		self::assertArrayHasKey( 'rpb_db_version', $GLOBALS['rpb_test_options'] );
	}
}

