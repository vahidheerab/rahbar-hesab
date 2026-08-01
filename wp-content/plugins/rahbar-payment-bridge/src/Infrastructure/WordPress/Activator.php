<?php
/**
 * Activation lifecycle handler.
 *
 * @package RahbarPaymentBridge
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Infrastructure\WordPress;

/**
 * Runs idempotent setup only.
 */
final class Activator {

	public function __construct(private readonly Migrations $migrations) {
	}

	public function activate(): void {
		$this->migrations->run();
	}
}

