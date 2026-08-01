<?php
/**
 * Plugin Name: Rahbar Payment Bridge
 * Plugin URI: https://lastrahbar.ir/
 * Description: Connects WooCommerce to the Rahbar partner payment intermediary.
 * Version: 0.1.0
 * Requires at least: 7.0
 * Requires PHP: 8.1
 * Author: Rahbar
 * Text Domain: rahbar-payment-bridge
 * Domain Path: /languages
 * WC requires at least: 10.8
 * WC tested up to: 10.8
 *
 * @package RahbarPaymentBridge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RPB_VERSION', '0.1.0' );
define( 'RPB_MIN_PHP_VERSION', '8.1.0' );
define( 'RPB_MIN_WORDPRESS_VERSION', '7.0.0' );
define( 'RPB_MIN_WOOCOMMERCE_VERSION', '10.8.0' );
define( 'RPB_PLUGIN_FILE', __FILE__ );
define( 'RPB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RPB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RPB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'RPB_DB_VERSION_OPTION', 'rpb_db_version' );

if ( version_compare( PHP_VERSION, RPB_MIN_PHP_VERSION, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'Rahbar Payment Bridge requires PHP 8.1 or newer.', 'rahbar-payment-bridge' )
			);
		}
	);

	return;
}

$rpb_autoloader = RPB_PLUGIN_DIR . 'vendor/autoload.php';

if ( ! is_readable( $rpb_autoloader ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'Rahbar Payment Bridge is incomplete: the Composer autoloader is missing.', 'rahbar-payment-bridge' )
			);
		}
	);

	return;
}

require_once $rpb_autoloader;

$rpb_migrations = new Rahbar\PaymentBridge\Infrastructure\WordPress\Migrations();
$rpb_activator  = new Rahbar\PaymentBridge\Infrastructure\WordPress\Activator( $rpb_migrations );
$rpb_deactivator = new Rahbar\PaymentBridge\Infrastructure\WordPress\Deactivator();

register_activation_hook( RPB_PLUGIN_FILE, array( $rpb_activator, 'activate' ) );
register_deactivation_hook( RPB_PLUGIN_FILE, array( $rpb_deactivator, 'deactivate' ) );

( static function () {
	$plugin = Rahbar\PaymentBridge\Plugin::create();
	$plugin->register_hooks();
} )();

