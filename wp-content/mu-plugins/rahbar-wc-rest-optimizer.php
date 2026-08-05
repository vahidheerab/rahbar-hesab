<?php
/**
 * Plugin Name: Rahbar WooCommerce REST Optimizer
 * Description: Prevents frontend-only plugins from loading during WooCommerce REST requests.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detect WooCommerce REST API requests before normal plugins load.
 */
function rahbar_is_woocommerce_rest_request(): bool {
	$request_uri = $_SERVER['REQUEST_URI'] ?? '';
	$path        = parse_url( $request_uri, PHP_URL_PATH );

	if (
		is_string( $path ) &&
		false !== strpos( $path, '/wp-json/wc/' )
	) {
		return true;
	}

	// Support non-pretty REST URLs:
	// example.com/?rest_route=/wc/v3/products
	$rest_route = $_GET['rest_route'] ?? '';

	return (
		is_string( $rest_route ) &&
		0 === strpos( ltrim( $rest_route, '/' ), 'wc/' )
	);
}

/**
 * Remove frontend-only plugins from WooCommerce REST requests.
 */
function rahbar_optimize_woocommerce_rest_plugins( $plugins ) {
	if (
		! is_array( $plugins ) ||
		! rahbar_is_woocommerce_rest_request()
	) {
		return $plugins;
	}

	$excluded_plugins = [
		'elementor/elementor.php',
		'elementor-pro/elementor-pro.php',
	];

	return array_values(
		array_diff( $plugins, $excluded_plugins )
	);
}

add_filter(
	'option_active_plugins',
	'rahbar_optimize_woocommerce_rest_plugins',
	PHP_INT_MIN
);