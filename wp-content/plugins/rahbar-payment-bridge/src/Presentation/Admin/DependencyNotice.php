<?php
/**
 * Admin notice for blocking dependency failures.
 *
 * @package RahbarPaymentBridge
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Presentation\Admin;

use Rahbar\PaymentBridge\Infrastructure\WordPress\EnvironmentIssue;

/**
 * Renders one actionable, escaped notice for authorized administrators.
 */
final class DependencyNotice {

	private ?EnvironmentIssue $issue = null;

	public function show_for(EnvironmentIssue $issue): void {
		$this->issue = $issue;
	}

	public function render(): void {
		if ( null === $this->issue || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$message = match ( $this->issue ) {
			EnvironmentIssue::PHP_VERSION => __( 'Rahbar Payment Bridge requires PHP 8.1 or newer.', 'rahbar-payment-bridge' ),
			EnvironmentIssue::WORDPRESS_VERSION => __( 'Rahbar Payment Bridge requires WordPress 7.0 or newer.', 'rahbar-payment-bridge' ),
			EnvironmentIssue::WOOCOMMERCE_MISSING => __( 'Rahbar Payment Bridge is inactive because WooCommerce is not active.', 'rahbar-payment-bridge' ),
			EnvironmentIssue::WOOCOMMERCE_VERSION => __( 'Rahbar Payment Bridge requires WooCommerce 10.8 or newer.', 'rahbar-payment-bridge' ),
		};

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( $message )
		);
	}
}

