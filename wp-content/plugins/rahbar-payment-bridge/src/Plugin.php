<?php
/**
 * Plugin composition root.
 *
 * @package RahbarPaymentBridge
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge;

use Rahbar\PaymentBridge\Infrastructure\WordPress\EnvironmentChecker;
use Rahbar\PaymentBridge\Infrastructure\WordPress\EnvironmentIssue;
use Rahbar\PaymentBridge\Infrastructure\WordPress\WooCommerceCompatibility;
use Rahbar\PaymentBridge\Presentation\Admin\DependencyNotice;

/**
 * Creates and registers the plugin's top-level components.
 */
final class Plugin {

	private bool $hooks_registered = false;

	private bool $ready = false;

	private ?EnvironmentIssue $blocking_issue = null;

	public function __construct(
		private readonly EnvironmentChecker $environment_checker,
		private readonly DependencyNotice $dependency_notice,
		private readonly WooCommerceCompatibility $woocommerce_compatibility
	) {
	}

	/**
	 * Build the production object graph without registering hooks.
	 */
	public static function create(): self {
		return new self(
			EnvironmentChecker::from_runtime(),
			new DependencyNotice(),
			new WooCommerceCompatibility( false )
		);
	}

	/**
	 * Register WordPress hooks exactly once.
	 */
	public function register_hooks(): void {
		if ( $this->hooks_registered ) {
			return;
		}

		add_action( 'plugins_loaded', array( $this, 'boot' ), 20 );
		add_action( 'init', array( $this, 'load_textdomain' ) );
		$this->woocommerce_compatibility->register_hooks();

		$this->hooks_registered = true;
	}

	/**
	 * Reserved registration boundary for versioned REST controllers.
	 *
	 * Phase 1 intentionally registers no public route.
	 */
	public function register_routes(): void {
		return;
	}

	/**
	 * Validate runtime dependencies before future payment components boot.
	 */
	public function boot(): void {
		$this->blocking_issue = $this->environment_checker->blocking_issue();

		if ( null !== $this->blocking_issue ) {
			$this->dependency_notice->show_for( $this->blocking_issue );
			add_action( 'admin_notices', array( $this->dependency_notice, 'render' ) );
			return;
		}

		$this->ready = true;
	}

	/**
	 * Load translations for this private plugin.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'rahbar-payment-bridge',
			false,
			dirname( RPB_PLUGIN_BASENAME ) . '/languages'
		);
	}

	public function is_ready(): bool {
		return $this->ready;
	}

	public function blocking_issue(): ?EnvironmentIssue {
		return $this->blocking_issue;
	}
}

