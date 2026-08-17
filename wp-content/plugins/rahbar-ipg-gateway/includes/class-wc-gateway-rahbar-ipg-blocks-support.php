<?php

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Checkout Block integration for Rahbar IPG.
 */
final class WC_Gateway_Rahbar_IPG_Blocks_Support extends AbstractPaymentMethodType {

	/** @var string */
	protected $name = 'rahbar_ipg';

	/**
	 * Load the gateway settings.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_rahbar_ipg_settings', array() );
	}

	/**
	 * Only register an enabled and fully configured gateway.
	 *
	 * @return bool
	 */
	public function is_active() {
		$gateway = $this->get_gateway();
		return $gateway instanceof WC_Gateway_Rahbar_IPG && $gateway->is_available();
	}

	/**
	 * Register the dependency-free browser integration.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles() {
		$relative_path = 'assets/js/checkout-block.js';
		$absolute_path = RAHBAR_IPG_GATEWAY_PATH . $relative_path;

		wp_register_script(
			'wc-rahbar-ipg-blocks',
			RAHBAR_IPG_GATEWAY_URL . $relative_path,
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			file_exists( $absolute_path ) ? (string) filemtime( $absolute_path ) : RAHBAR_IPG_GATEWAY_VERSION,
			true
		);

		return array( 'wc-rahbar-ipg-blocks' );
	}

	/**
	 * Expose only presentation data to the browser.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		$gateway = $this->get_gateway();
		if ( ! $gateway instanceof WC_Gateway_Rahbar_IPG ) {
			return array();
		}

		return array(
			'title'       => wp_strip_all_tags( $gateway->get_title() ),
			'description' => wp_strip_all_tags( $gateway->get_description() ),
			'supports'    => array_values( array_filter( $gateway->supports, array( $gateway, 'supports' ) ) ),
		);
	}

	/**
	 * Get the already-registered classic gateway instance.
	 *
	 * @return WC_Gateway_Rahbar_IPG|null
	 */
	private function get_gateway() {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return null;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		return isset( $gateways[ $this->name ] ) ? $gateways[ $this->name ] : null;
	}
}
