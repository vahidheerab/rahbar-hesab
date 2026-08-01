<?php
/**
 * WooCommerce feature compatibility declarations.
 *
 * @package RahbarPaymentBridge
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Infrastructure\WordPress;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

/**
 * Keeps feature declarations behind explicit readiness gates.
 */
final class WooCommerceCompatibility {

	public function __construct(private readonly bool $hpos_ready) {
	}

	public function register_hooks(): void {
		if ( ! $this->hpos_ready ) {
			return;
		}

		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
	}

	public function declare_hpos_compatibility(): void {
		if ( ! class_exists( FeaturesUtil::class ) ) {
			return;
		}

		FeaturesUtil::declare_compatibility( 'custom_order_tables', RPB_PLUGIN_FILE, true );
	}
}

