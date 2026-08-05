<?php
/**
 * Plugin Name: Rahbar IPG Gateway
 * Description: درگاه پرداخت عمومی و قابل تنظیم برای اتصال ووکامرس به IPG — دریافت توکن، انتقال به صفحه پرداخت، بازگشت کاربر و تأیید (Verify) تراکنش.
 * Version: 1.0.0
 * Author: Rahbar
 * Text Domain: rahbar-ipg-gateway
 * Requires Plugins: woocommerce
 */

defined( 'ABSPATH' ) || exit;

add_action( 'plugins_loaded', 'rahbar_ipg_gateway_init' );

function rahbar_ipg_gateway_init() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>افزونه «Rahbar IPG Gateway» برای کار به ووکامرس نیاز دارد.</p></div>';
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
	}
} );
