<?php
/**
 * Deactivation lifecycle handler.
 *
 * @package RahbarPaymentBridge
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Infrastructure\WordPress;

/**
 * Preserves all persistent integration and financial data.
 */
final class Deactivator {

	public function deactivate(): void {
		// Phase 1 schedules no recurring actions and has nothing transient to clear.
	}
}

