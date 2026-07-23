<?php
/**
 * Plugin Name: لاگین ایکس
 * Description: LoginX قدرتمند ترین افزونه ورود و عضویت شماره موبایل در وردپرس که بصورت رایگان و با عشق فراوان تقدیم جامعه وب فارسی میشود.
 * Plugin URI: https://loginx.ir
 * Author: زرین مستر
 * Version: 1.4
 * Author URI: https://www.zarinmaster.com/product/loginx-wordpress-plugin/
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: loginx
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;


define( 'LOGINX_FILE', __FILE__ );
define( 'LOGINX_PLUGIN_BASE', plugin_basename( LOGINX_FILE ) );
define( 'LOGINX_PATH', plugin_dir_path( LOGINX_FILE ) );
define( 'LOGINX_URL', plugins_url( '/', LOGINX_FILE ) );

const LOGINX_VERSION    = '1.4';
const LOGINX_MIN_STATIC = true;
const LOGINX_DB_VERSION = 1;

require_once LOGINX_PATH . 'autoloader.php';
\LoginX\Autoloader::register();

add_action( 'plugins_loaded', 'loginx_loaded' );

function loginx_loaded()
{
	do_action( 'loginx/before_load_textdomain' );
	load_plugin_textdomain(
		'loginx',
		false,
		apply_filters( 'loginx/textdomain_path', dirname( LOGINX_PLUGIN_BASE ) . '/languages' ),
	);
	do_action( 'loginx/after_load_textdomain' );
	do_action( 'loginx_loaded' );
}

if ( ! version_compare( PHP_VERSION, '7.4', '>=' ) ) {
	add_action( 'admin_notices', 'loginx_fail_php_version' );
} elseif ( ! version_compare( get_bloginfo( 'version' ), '6', '>=' ) ) {
	add_action( 'admin_notices', 'loginx_fail_wp_version' );
} elseif ( ! extension_loaded( 'ionCube Loader' ) ) {
	add_action( 'admin_notices', 'loginx_fail_ioncube_loader' );
} else {
	/* LoginX plugin does not support multi-site WordPress */
	if ( ! is_multisite() ) {
		register_activation_hook( LOGINX_FILE, 'loginx_activation_hook' );
		register_deactivation_hook( LOGINX_FILE, 'loginx_deactivation_hook' );
		include_once LOGINX_PATH . 'platform.php';
		include_once LOGINX_PATH . 'plugin.php';
		do_action( 'loginx_init' );
	}
}

function loginx_activation_hook()
{
	require_once LOGINX_PATH . 'activation.php';
	do_action( 'loginx_activation' );
}

function loginx_deactivation_hook()
{
	require_once LOGINX_PATH . 'deactivation.php';
	do_action( 'loginx_deactivation' );
}

function loginx_fail_php_version()
{
	echo wp_kses_post( sprintf( '<div class="error"><strong>%s</strong></div>', wpautop( __( 'لاگین ایکس اجرا نشد؛ برای اجرای افزونه لازم است نسخه PHP سرور شما حداقل 7.4 باشد. لطفا نسخه PHP سرور خود را ارتقا دهید.', 'loginx' ) ) ) );
}

function loginx_fail_wp_version()
{
	echo wp_kses_post( sprintf( '<div class="error"><strong>%s</strong></div>', wpautop( __( 'لاگین ایکس اجرا نشد؛ برای اجرای افزونه لازم است نسخه وردپرس شما حداقل 6.0 باشد. لطفا وردپرس را بروزرسانی کنید..', 'loginx' ) ) ) );
}

function loginx_fail_ioncube_loader()
{
	echo wp_kses_post( sprintf( '<div class="error"><strong>%s</strong></div>', wpautop( __( 'لاگین ایکس اجرا نشد؛ برای اجرای افزونه لازم است ماژول ioncube loader روی سرور شما فعال باشد.', 'loginx' ) ) ) );
}