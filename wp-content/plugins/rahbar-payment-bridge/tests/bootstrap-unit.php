<?php
/**
 * Isolated unit-test bootstrap with minimal WordPress function doubles.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__, 4 ) . DIRECTORY_SEPARATOR );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

/**
 * Reset all WordPress test-double state.
 */
function rpb_test_reset_state(): void {
	$GLOBALS['rpb_test_hooks']              = array();
	$GLOBALS['rpb_test_activation_hooks']   = array();
	$GLOBALS['rpb_test_deactivation_hooks'] = array();
	$GLOBALS['rpb_test_options']            = array();
	$GLOBALS['rpb_test_wp_version']         = '7.0.2';
	$GLOBALS['rpb_test_can_activate']        = true;
	$GLOBALS['rpb_test_textdomain_loaded']   = false;
}

rpb_test_reset_state();

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * Store a WordPress action registration.
	 *
	 * @param string   $hook          Hook name.
	 * @param callable $callback      Callback.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted arguments.
	 */
	function add_action(string $hook, callable $callback, int $priority = 10, int $accepted_args = 1): bool {
		$GLOBALS['rpb_test_hooks'][ $hook ][ $priority ][] = array(
			'callback'      => $callback,
			'accepted_args' => $accepted_args,
		);
		return true;
	}
}

if ( ! function_exists( 'do_action' ) ) {
	/**
	 * Execute callbacks stored by the action double.
	 *
	 * @param string $hook Hook name.
	 * @param mixed  ...$arguments Hook arguments.
	 */
	function do_action(string $hook, ...$arguments): void {
		$priorities = $GLOBALS['rpb_test_hooks'][ $hook ] ?? array();
		ksort( $priorities );

		foreach ( $priorities as $callbacks ) {
			foreach ( $callbacks as $registration ) {
				call_user_func_array(
					$registration['callback'],
					array_slice( $arguments, 0, $registration['accepted_args'] )
				);
			}
		}
	}
}

if ( ! function_exists( 'register_activation_hook' ) ) {
	function register_activation_hook(string $file, callable $callback): void {
		$GLOBALS['rpb_test_activation_hooks'][ $file ] = $callback;
	}
}

if ( ! function_exists( 'register_deactivation_hook' ) ) {
	function register_deactivation_hook(string $file, callable $callback): void {
		$GLOBALS['rpb_test_deactivation_hooks'][ $file ] = $callback;
	}
}

if ( ! function_exists( 'plugin_dir_path' ) ) {
	function plugin_dir_path(string $file): string {
		return trailingslashit( dirname( $file ) );
	}
}

if ( ! function_exists( 'plugin_dir_url' ) ) {
	function plugin_dir_url(string $file): string {
		return 'https://store.example/wp-content/plugins/' . basename( dirname( $file ) ) . '/';
	}
}

if ( ! function_exists( 'plugin_basename' ) ) {
	function plugin_basename(string $file): string {
		return basename( dirname( $file ) ) . '/' . basename( $file );
	}
}

if ( ! function_exists( 'trailingslashit' ) ) {
	function trailingslashit(string $value): string {
		return rtrim( $value, '/\\' ) . DIRECTORY_SEPARATOR;
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo(string $show = ''): string {
		return 'version' === $show ? (string) $GLOBALS['rpb_test_wp_version'] : '';
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can(string $capability): bool {
		return 'activate_plugins' === $capability && true === $GLOBALS['rpb_test_can_activate'];
	}
}

if ( ! function_exists( '__' ) ) {
	function __(string $text, string $domain = 'default'): string {
		return $text;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html(string $text): string {
		return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__(string $text, string $domain = 'default'): string {
		return esc_html( __( $text, $domain ) );
	}
}

if ( ! function_exists( 'load_plugin_textdomain' ) ) {
	function load_plugin_textdomain(string $domain, bool $deprecated = false, string $plugin_rel_path = ''): bool {
		$GLOBALS['rpb_test_textdomain_loaded'] = true;
		return true;
	}
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Read a test option.
	 *
	 * @param string $option  Option name.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	function get_option(string $option, $default = false) {
		return $GLOBALS['rpb_test_options'][ $option ] ?? $default;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	/**
	 * Add a test option once.
	 *
	 * @param mixed $value Option value.
	 */
	function add_option(string $option, $value = '', string $deprecated = '', bool $autoload = true): bool {
		if ( array_key_exists( $option, $GLOBALS['rpb_test_options'] ) ) {
			return false;
		}
		$GLOBALS['rpb_test_options'][ $option ] = $value;
		return true;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * Update a test option.
	 *
	 * @param mixed $value Option value.
	 */
	function update_option(string $option, $value, ?bool $autoload = null): bool {
		$GLOBALS['rpb_test_options'][ $option ] = $value;
		return true;
	}
}

