<?php
/**
 * Show next scheduled time for one WP-Cron hook.
 *
 * Usage:
 * php docs/tools/wp-cron-event-status.php itsec_cron_test
 */

$hook = $argv[1] ?? '';
$root = dirname(__DIR__, 2);

require $root . '/wp-load.php';

if (!$hook) {
	fwrite(STDERR, 'Pass a cron hook.' . PHP_EOL);
	exit(1);
}

$timestamp = wp_next_scheduled($hook);
$matched_args = [];

if (!$timestamp) {
	$cron = _get_cron_array();
	if (is_array($cron)) {
		foreach ($cron as $time => $events) {
			if (isset($events[$hook])) {
				$timestamp = (int) $time;
				$first = reset($events[$hook]);
				$matched_args = is_array($first) && isset($first['args']) ? $first['args'] : [];
				break;
			}
		}
	}
}

echo 'hook: ' . $hook . PHP_EOL;
echo 'now: ' . time() . PHP_EOL;

if (!$timestamp) {
	echo 'next: missing' . PHP_EOL;
	exit(0);
}

echo 'next: ' . $timestamp . PHP_EOL;
echo 'diff_seconds: ' . ($timestamp - time()) . PHP_EOL;
echo 'gmt: ' . gmdate('Y-m-d H:i:s', $timestamp) . PHP_EOL;
echo 'args: ' . json_encode($matched_args) . PHP_EOL;
