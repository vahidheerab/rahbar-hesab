<?php
/**
 * Simulate a frontend request and summarize single option lookups with callers.
 *
 * Usage:
 * php docs/tools/query-option-summary.php /lastrahbar/
 * php docs/tools/query-option-summary.php /lastrahbar/ --limit=30
 */

$uri = $argv[1] ?? '/';
$limit = 25;

foreach ($argv as $arg) {
	if (preg_match('/^--limit=([0-9]+)$/', $arg, $m)) {
		$limit = max(1, (int) $m[1]);
	}
}

$root = dirname(__DIR__, 2);
$parts = parse_url($uri);

define('SAVEQUERIES', true);
define('WP_USE_THEMES', true);

$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['QUERY_STRING'] = $parts['query'] ?? '';
$_SERVER['SCRIPT_NAME'] = '/lastrahbar/index.php';
$_SERVER['PHP_SELF'] = '/lastrahbar/index.php';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'CodexOptionSummary/1.0';
$_SERVER['HTTP_ACCEPT'] = 'text/html';

ob_start();
require $root . '/wp-blog-header.php';
$html = ob_get_clean();

global $wpdb;

$options = [];
$total_time = 0.0;

foreach (($wpdb->queries ?? []) as $entry) {
	$sql = (string) ($entry[0] ?? '');
	$time = (float) ($entry[1] ?? 0);
	$total_time += $time;

	if (!preg_match("/SELECT option_value FROM {$wpdb->options} WHERE option_name = '([^']+)' LIMIT 1/", $sql, $match)) {
		continue;
	}

	$name = $match[1];
	if (!isset($options[$name])) {
		$options[$name] = [
			'count' => 0,
			'time' => 0.0,
			'callers' => [],
		];
	}

	$options[$name]['count']++;
	$options[$name]['time'] += $time;
	$caller = short_caller((string) ($entry[2] ?? ''));
	$options[$name]['callers'][$caller] = ($options[$name]['callers'][$caller] ?? 0) + 1;
}

uasort(
	$options,
	static function ($a, $b) {
		if ($a['count'] === $b['count']) {
			return $b['time'] <=> $a['time'];
		}
		return $b['count'] <=> $a['count'];
	}
);

$option_meta = [];
if ($options) {
	$placeholders = implode(',', array_fill(0, count($options), '%s'));
	$sql = $wpdb->prepare(
		"SELECT option_name, autoload, CHAR_LENGTH(option_value) AS bytes, option_value FROM {$wpdb->options} WHERE option_name IN ($placeholders)",
		array_keys($options)
	);

	foreach ($wpdb->get_results($sql, ARRAY_A) as $row) {
		$option_meta[$row['option_name']] = [
			'autoload' => $row['autoload'],
			'bytes' => (int) $row['bytes'],
			'value' => value_preview((string) $row['option_value']),
		];
	}
}

echo 'URI: ' . $uri . PHP_EOL;
echo 'HTML bytes: ' . strlen($html) . PHP_EOL;
echo 'Queries: ' . count($wpdb->queries ?? []) . PHP_EOL;
echo 'DB time ms: ' . round($total_time * 1000, 2) . PHP_EOL;
echo 'Single option lookup names: ' . count($options) . PHP_EOL;

foreach (array_slice($options, 0, $limit, true) as $name => $stats) {
	$meta = $option_meta[$name] ?? [
		'autoload' => 'missing',
		'bytes' => 0,
		'value' => '',
	];

	echo PHP_EOL . $stats['count'] . 'x | ' . round($stats['time'] * 1000, 2) . 'ms | ' . $name . ' | autoload=' . $meta['autoload'] . ' | bytes=' . $meta['bytes'];
	if ($meta['value'] !== '') {
		echo ' | value=' . $meta['value'];
	}
	echo PHP_EOL;

	arsort($stats['callers']);
	foreach (array_slice($stats['callers'], 0, 3, true) as $caller => $count) {
		echo '  caller ' . $count . 'x | ' . $caller . PHP_EOL;
	}
}

function short_caller($caller) {
	$parts = array_filter(array_map('trim', explode(',', $caller)));
	$interesting = array_slice($parts, -6);
	return implode(' <- ', $interesting);
}

function value_preview($value) {
	$value = preg_replace('/\s+/', ' ', $value);
	if (strlen($value) > 80) {
		$value = substr($value, 0, 77) . '...';
	}

	return $value;
}
