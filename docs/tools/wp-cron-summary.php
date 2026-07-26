<?php
/**
 * Summarize the WordPress cron option.
 *
 * Usage:
 * php docs/tools/wp-cron-summary.php
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

$cron = _get_cron_array();
$now = time();

if (!is_array($cron)) {
	echo 'cron array: empty' . PHP_EOL;
	exit(0);
}

$timestamps = 0;
$past = 0;
$empty_timestamps = 0;
$hooks = [];

foreach ($cron as $timestamp => $events) {
	if ($timestamp === 'version') {
		continue;
	}

	$timestamps++;
	if ((int) $timestamp < $now) {
		$past++;
	}

	$real_events = array_filter((array) $events);
	if (!$real_events) {
		$empty_timestamps++;
		continue;
	}

	foreach ($real_events as $hook => $instances) {
		$hooks[$hook] = ($hooks[$hook] ?? 0) + count((array) $instances);
	}
}

arsort($hooks);

echo 'now: ' . $now . PHP_EOL;
echo 'timestamps: ' . $timestamps . PHP_EOL;
echo 'past timestamps: ' . $past . PHP_EOL;
echo 'empty timestamps: ' . $empty_timestamps . PHP_EOL;
echo 'hooks: ' . count($hooks) . PHP_EOL;

foreach (array_slice($hooks, 0, 30, true) as $hook => $count) {
	$next = wp_next_scheduled($hook);
	echo $count . 'x | ' . $hook . ' | next=' . ($next ?: 'missing') . PHP_EOL;
}
