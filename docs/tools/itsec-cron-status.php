<?php
/**
 * Show Solid Security cron-related global settings.
 *
 * Usage:
 * php docs/tools/itsec-cron-status.php
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

$storage = get_option('itsec-storage');

if (!is_array($storage)) {
	echo 'itsec-storage is not an array.' . PHP_EOL;
	exit(0);
}

$global = $storage['global'] ?? [];
$keys = [
	'use_cron',
	'cron_status',
	'cron_test_time',
	'proxy',
	'build',
];

foreach ($keys as $key) {
	$value = $global[$key] ?? null;
	if (is_bool($value)) {
		$value = $value ? 'true' : 'false';
	} elseif (is_array($value)) {
		$value = json_encode($value);
	} elseif ($value === null) {
		$value = 'null';
	}

	echo $key . ': ' . $value . PHP_EOL;
}

echo 'current_time_gmt: ' . time() . PHP_EOL;

$lock = get_option('itsec-lock-cron_test_fail_safe', '__missing__');
echo 'lock_option: ' . ($lock === '__missing__' ? 'missing' : $lock) . PHP_EOL;
