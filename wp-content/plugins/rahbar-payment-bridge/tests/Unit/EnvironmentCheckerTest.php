<?php
/**
 * Environment checker tests.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rahbar\PaymentBridge\Infrastructure\WordPress\EnvironmentChecker;
use Rahbar\PaymentBridge\Infrastructure\WordPress\EnvironmentIssue;

final class EnvironmentCheckerTest extends TestCase {

	/**
	 * @return array<string, array{string, string, string|null, EnvironmentIssue|null}>
	 */
	public static function issue_provider(): array {
		return array(
			'healthy' => array( '8.1.32', '7.0.2', '10.8.1', null ),
			'old php' => array( '8.0.30', '7.0.2', '10.8.1', EnvironmentIssue::PHP_VERSION ),
			'old wordpress' => array( '8.1.32', '6.9.9', '10.8.1', EnvironmentIssue::WORDPRESS_VERSION ),
			'woocommerce missing' => array( '8.1.32', '7.0.2', null, EnvironmentIssue::WOOCOMMERCE_MISSING ),
			'old woocommerce' => array( '8.1.32', '7.0.2', '10.7.9', EnvironmentIssue::WOOCOMMERCE_VERSION ),
		);
	}

	#[DataProvider( 'issue_provider' )]
	public function test_detects_the_first_blocking_issue(
		string $php_version,
		string $wordpress_version,
		?string $woocommerce_version,
		?EnvironmentIssue $expected
	): void {
		$checker = new EnvironmentChecker(
			$php_version,
			$wordpress_version,
			$woocommerce_version,
			'8.1.0',
			'7.0.0',
			'10.8.0'
		);

		self::assertSame( $expected, $checker->blocking_issue() );
	}

	public function test_snapshot_contains_only_version_health_data(): void {
		$checker = new EnvironmentChecker( '8.1.32', '7.0.2', '10.8.1', '8.1.0', '7.0.0', '10.8.0' );

		self::assertSame(
			array(
				'php_version'                 => '8.1.32',
				'wordpress_version'           => '7.0.2',
				'woocommerce_version'         => '10.8.1',
				'minimum_php_version'         => '8.1.0',
				'minimum_wordpress_version'   => '7.0.0',
				'minimum_woocommerce_version' => '10.8.0',
			),
			$checker->snapshot()
		);
	}
}

