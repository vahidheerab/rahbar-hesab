<?php
/**
 * List callbacks attached to selected WordPress hooks after plugins load.
 *
 * Usage:
 * php docs/tools/hook-callback-summary.php plugins_loaded init wp_head
 */

$hooks = array_slice($argv, 1);

if (!$hooks) {
	$hooks = [
		'plugins_loaded',
		'setup_theme',
		'after_setup_theme',
		'init',
		'wp_loaded',
		'parse_request',
		'send_headers',
		'wp',
		'template_redirect',
		'wp_head',
		'wp_body_open',
	];
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wp_filter;

foreach ($hooks as $hook) {
	echo PHP_EOL . 'HOOK ' . $hook . PHP_EOL;

	if (empty($wp_filter[$hook]) || empty($wp_filter[$hook]->callbacks)) {
		echo "none\n";
		continue;
	}

	foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
		foreach ($callbacks as $callback) {
			echo $priority . ' | ' . codex_callback_label($callback['function']) . PHP_EOL;
		}
	}
}

function codex_callback_label($callback) {
	if (is_string($callback)) {
		return $callback;
	}

	if ($callback instanceof Closure) {
		$reflection = new ReflectionFunction($callback);
		$file = $reflection->getFileName();
		return 'Closure @ ' . ($file ? str_replace(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR, '', $file) : 'unknown') . ':' . $reflection->getStartLine();
	}

	if (is_array($callback) && isset($callback[0], $callback[1])) {
		$class = is_object($callback[0]) ? get_class($callback[0]) : $callback[0];
		return $class . '::' . $callback[1];
	}

	return 'callable';
}
