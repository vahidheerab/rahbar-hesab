<?php
/**
 * Simulate a frontend request and summarize database writes.
 *
 * Usage:
 * php docs/tools/query-write-summary.php /lastrahbar/rahbardesk-2/
 */

$uri = $argv[1] ?? '/';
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
$_SERVER['HTTP_USER_AGENT'] = 'CodexWriteSummary/1.0';
$_SERVER['HTTP_ACCEPT'] = 'text/html';

ob_start();
require $root . '/wp-blog-header.php';
$html = ob_get_clean();

global $wpdb;

$writes = [];
$total_write_time = 0.0;

foreach (($wpdb->queries ?? []) as $entry) {
	$sql = trim((string) ($entry[0] ?? ''));
	$time = (float) ($entry[1] ?? 0);

	if (!preg_match('/^(INSERT|UPDATE|DELETE|REPLACE|ALTER|CREATE|DROP)\b/i', $sql, $m)) {
		continue;
	}

	$table = table_name($sql);
	$name = target_name($sql);
	$key = strtoupper($m[1]) . ' | ' . $table . ' | ' . $name;

	if (!isset($writes[$key])) {
		$writes[$key] = [
			'count' => 0,
			'time' => 0.0,
			'sample' => substr(preg_replace('/\s+/', ' ', $sql), 0, 260),
			'callers' => [],
		];
	}

	$writes[$key]['count']++;
	$writes[$key]['time'] += $time;
	$total_write_time += $time;
	$caller = short_caller((string) ($entry[2] ?? ''));
	$writes[$key]['callers'][$caller] = ($writes[$key]['callers'][$caller] ?? 0) + 1;
}

uasort(
	$writes,
	static function ($a, $b) {
		if ($a['count'] === $b['count']) {
			return $b['time'] <=> $a['time'];
		}
		return $b['count'] <=> $a['count'];
	}
);

echo 'URI: ' . $uri . PHP_EOL;
echo 'HTML bytes: ' . strlen($html) . PHP_EOL;
echo 'Queries: ' . count($wpdb->queries ?? []) . PHP_EOL;
echo 'Writes: ' . array_sum(array_column($writes, 'count')) . PHP_EOL;
echo 'Write time ms: ' . round($total_write_time * 1000, 2) . PHP_EOL;

foreach ($writes as $key => $write) {
	echo PHP_EOL . $write['count'] . 'x | ' . round($write['time'] * 1000, 2) . 'ms | ' . $key . PHP_EOL;
	echo '  sample: ' . $write['sample'] . PHP_EOL;
	arsort($write['callers']);
	foreach (array_slice($write['callers'], 0, 3, true) as $caller => $count) {
		echo '  caller ' . $count . 'x | ' . $caller . PHP_EOL;
	}
}

function table_name($sql) {
	if (preg_match('/^(?:INSERT(?: IGNORE)? INTO|UPDATE|DELETE FROM|REPLACE INTO|ALTER TABLE|CREATE TABLE|DROP TABLE)\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
		return $m[1];
	}

	return 'unknown';
}

function target_name($sql) {
	if (preg_match("/option_name`\s*=\s*'([^']+)'/i", $sql, $m)) {
		return $m[1];
	}
	if (preg_match("/option_name\s*=\s*'([^']+)'/i", $sql, $m)) {
		return $m[1];
	}
	if (preg_match("/`option_name`\)\s+VALUES\s+\('([^']+)'/i", $sql, $m)) {
		return $m[1];
	}
	if (preg_match("/meta_key`\s*=\s*'([^']+)'/i", $sql, $m)) {
		return $m[1];
	}
	if (preg_match("/`meta_key`,\s*`meta_value`\)\s+VALUES\s+\([0-9]+,\s*'([^']+)'/i", $sql, $m)) {
		return $m[1];
	}

	return '';
}

function short_caller($caller) {
	$parts = array_filter(array_map('trim', explode(',', $caller)));
	$interesting = array_slice($parts, -7);
	return implode(' <- ', $interesting);
}
