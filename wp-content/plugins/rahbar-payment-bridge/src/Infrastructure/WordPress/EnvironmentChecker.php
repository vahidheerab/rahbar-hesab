<?php
/**
 * Runtime dependency health checks.
 *
 * @package RahbarPaymentBridge
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Infrastructure\WordPress;

/**
 * Performs deterministic, network-free dependency checks.
 */
final class EnvironmentChecker {

	public function __construct(
		private readonly string $php_version,
		private readonly string $wordpress_version,
		private readonly ?string $woocommerce_version,
		private readonly string $minimum_php_version,
		private readonly string $minimum_wordpress_version,
		private readonly string $minimum_woocommerce_version
	) {
	}

	/**
	 * Create a checker from the current WordPress runtime.
	 */
	public static function from_runtime(): self {
		$woocommerce_version = defined( 'WC_VERSION' ) ? (string) WC_VERSION : null;

		return new self(
			PHP_VERSION,
			(string) get_bloginfo( 'version' ),
			$woocommerce_version,
			RPB_MIN_PHP_VERSION,
			RPB_MIN_WORDPRESS_VERSION,
			RPB_MIN_WOOCOMMERCE_VERSION
		);
	}

	public function blocking_issue(): ?EnvironmentIssue {
		if ( version_compare( $this->php_version, $this->minimum_php_version, '<' ) ) {
			return EnvironmentIssue::PHP_VERSION;
		}

		if ( version_compare( $this->wordpress_version, $this->minimum_wordpress_version, '<' ) ) {
			return EnvironmentIssue::WORDPRESS_VERSION;
		}

		if ( null === $this->woocommerce_version ) {
			return EnvironmentIssue::WOOCOMMERCE_MISSING;
		}

		if ( version_compare( $this->woocommerce_version, $this->minimum_woocommerce_version, '<' ) ) {
			return EnvironmentIssue::WOOCOMMERCE_VERSION;
		}

		return null;
	}

	/**
	 * Return a non-sensitive status snapshot for later health UI use.
	 *
	 * @return array<string, string|null>
	 */
	public function snapshot(): array {
		return array(
			'php_version'                 => $this->php_version,
			'wordpress_version'           => $this->wordpress_version,
			'woocommerce_version'         => $this->woocommerce_version,
			'minimum_php_version'         => $this->minimum_php_version,
			'minimum_wordpress_version'   => $this->minimum_wordpress_version,
			'minimum_woocommerce_version' => $this->minimum_woocommerce_version,
		);
	}
}

