<?php
/**
 * Environment issue identifiers.
 *
 * @package RahbarPaymentBridge
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Infrastructure\WordPress;

/**
 * Stable codes for runtime dependency failures.
 */
enum EnvironmentIssue: string {
	case PHP_VERSION = 'php_version';
	case WORDPRESS_VERSION = 'wordpress_version';
	case WOOCOMMERCE_MISSING = 'woocommerce_missing';
	case WOOCOMMERCE_VERSION = 'woocommerce_version';
}

