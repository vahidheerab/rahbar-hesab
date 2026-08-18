<?php
/**
 * Plugin Name: Rahbar IPG Gateway
 * Description: درگاه پرداخت عمومی و قابل تنظیم برای اتصال ووکامرس به IPG — دریافت توکن، انتقال به صفحه پرداخت، بازگشت کاربر و تأیید (Verify) تراکنش.
 * Version: 1.1.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * WC requires at least: 8.2
 * WC tested up to: 10.8
 * Author: Rahbar
 * Text Domain: rahbar-ipg-gateway
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'RAHBAR_IPG_GATEWAY_VERSION', '1.1.0' );
define( 'RAHBAR_IPG_GATEWAY_FILE', __FILE__ );
define( 'RAHBAR_IPG_GATEWAY_PATH', plugin_dir_path( __FILE__ ) );
define( 'RAHBAR_IPG_GATEWAY_URL', plugin_dir_url( __FILE__ ) );

add_action( 'plugins_loaded', 'rahbar_ipg_gateway_init' );

function rahbar_ipg_gateway_init() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'افزونه «Rahbar IPG Gateway» برای کار به ووکامرس نیاز دارد.', 'rahbar-ipg-gateway' ) . '</p></div>';
		} );
		return;
	}

	require_once __DIR__ . '/includes/class-wc-gateway-rahbar-ipg.php';

	add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
		$gateways[] = 'WC_Gateway_Rahbar_IPG';
		return $gateways;
	} );
}

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

add_action( 'woocommerce_blocks_loaded', 'rahbar_ipg_gateway_blocks_init' );

/**
 * Register the gateway with the WooCommerce Checkout block.
 */
function rahbar_ipg_gateway_blocks_init() {
	if ( ! class_exists( \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class ) ) {
		return;
	}

	require_once RAHBAR_IPG_GATEWAY_PATH . 'includes/class-wc-gateway-rahbar-ipg-blocks-support.php';

	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		function ( $payment_method_registry ) {
			$payment_method_registry->register( new WC_Gateway_Rahbar_IPG_Blocks_Support() );
		}
	);
}
