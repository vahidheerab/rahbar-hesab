<?php
/**
 * Show selected WordPress options.
 *
 * Usage:
 * php docs/tools/show-options.php option_a option_b
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$names = array_slice($argv, 1);

if (!$names) {
	fwrite(STDERR, 'Pass at least one option name.' . PHP_EOL);
	exit(1);
}

$placeholders = implode(',', array_fill(0, count($names), '%s'));
$sql = $wpdb->prepare(
	"SELECT option_name, option_value, autoload, CHAR_LENGTH(option_value) AS bytes FROM {$wpdb->options} WHERE option_name IN ($placeholders) ORDER BY option_name",
	$names
);

$found = [];
foreach ($wpdb->get_results($sql) as $row) {
	$found[$row->option_name] = true;
	$value = preg_replace('/\s+/', ' ', (string) $row->option_value);
	if (strlen($value) > 140) {
		$value = substr($value, 0, 137) . '...';
	}

	echo $row->option_name . ' | autoload=' . $row->autoload . ' | bytes=' . $row->bytes . ' | value=' . $value . PHP_EOL;
}

foreach ($names as $name) {
	if (empty($found[$name])) {
		echo $name . ' | missing' . PHP_EOL;
	}
}
