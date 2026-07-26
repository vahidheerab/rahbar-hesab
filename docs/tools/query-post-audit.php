<?php
/**
 * Simulate a frontend request and summarize post/postmeta query targets.
 *
 * Usage:
 * php -d display_errors=0 -d error_reporting=22527 docs/tools/query-post-audit.php /lastrahbar/
 */

$uri = $argv[1] ?? '/';

$root = dirname(__DIR__, 2);
$parts = parse_url($uri);

define('SAVEQUERIES', true);
define('WP_USE_THEMES', true);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['QUERY_STRING'] = $parts['query'] ?? '';
$_SERVER['SCRIPT_NAME'] = '/lastrahbar/index.php';
$_SERVER['PHP_SELF'] = '/lastrahbar/index.php';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'CodexPostQueryAudit/1.0';
$_SERVER['HTTP_ACCEPT'] = 'text/html';

ob_start();
require $root . '/wp-blog-header.php';
$html = ob_get_clean();

global $wpdb;

$post_ids = [];
$meta_batches = [];
$meta_batch_callers = [];
$single_meta_ids = [];
$revision_parent_ids = [];
$revision_callers = [];

foreach ($wpdb->queries as $entry) {
	$sql = $entry[0] ?? '';

	if (preg_match('/SELECT \* FROM .*posts WHERE ID = ([0-9]+) LIMIT 1/i', $sql, $m)) {
		$post_ids[(int) $m[1]] = true;
	}

	if (preg_match('/post_id IN \(([^)]+)\)/i', $sql, $m)) {
		$ids = array_values(array_filter(array_map('intval', preg_split('/\s*,\s*/', $m[1]))));
		if ($ids) {
			$meta_batches[] = $ids;
			$key = implode(',', $ids);
			$caller = (string) ($entry[2] ?? '');
			if (!isset($meta_batch_callers[$key])) {
				$meta_batch_callers[$key] = [];
			}
			$meta_batch_callers[$key][$caller] = ($meta_batch_callers[$key][$caller] ?? 0) + 1;
			foreach ($ids as $id) {
				$single_meta_ids[$id] = true;
			}
		}
	}

	if (preg_match('/post_parent = ([0-9]+).*post_type = \'revision\'/i', $sql, $m)) {
		$revision_parent_ids[(int) $m[1]] = true;
		$caller = (string) ($entry[2] ?? '');
		$revision_callers[$caller] = ($revision_callers[$caller] ?? 0) + 1;
	}
}

$all_ids = array_keys($post_ids + $single_meta_ids + $revision_parent_ids);
sort($all_ids);

function post_row_for_id($id) {
	$post = get_post($id);

	if (!$post) {
		return [
			'id' => $id,
			'type' => 'missing',
			'status' => '',
			'title' => '',
		];
	}

	return [
		'id' => $id,
		'type' => $post->post_type,
		'status' => $post->post_status,
		'title' => get_the_title($post),
	];
}

$rows = array_map('post_row_for_id', $all_ids);

echo 'URI: ' . $uri . PHP_EOL;
echo 'HTML bytes: ' . strlen($html) . PHP_EOL;
echo 'Queries: ' . count($wpdb->queries) . PHP_EOL;
echo 'Single post lookup IDs: ' . count($post_ids) . PHP_EOL;
echo 'Meta batch queries: ' . count($meta_batches) . PHP_EOL;
echo 'Unique meta IDs: ' . count($single_meta_ids) . PHP_EOL;
echo 'Revision parent IDs: ' . count($revision_parent_ids) . PHP_EOL;

echo PHP_EOL . 'Meta batches:' . PHP_EOL;
$batch_counts = [];
foreach ($meta_batches as $ids) {
	$key = implode(',', $ids);
	$batch_counts[$key] = ($batch_counts[$key] ?? 0) + 1;
}

arsort($batch_counts);
foreach ($batch_counts as $key => $count) {
	$ids = array_map('intval', explode(',', $key));
	echo $count . ' calls | ' . count($ids) . ' IDs | ' . $key . PHP_EOL;

	foreach (array_slice($meta_batch_callers[$key] ?? [], 0, 3) as $caller => $caller_count) {
		echo '  caller ' . $caller_count . 'x | ' . $caller . PHP_EOL;
	}
}

echo PHP_EOL . 'Revision lookup callers:' . PHP_EOL;
arsort($revision_callers);
foreach (array_slice($revision_callers, 0, 10) as $caller => $count) {
	echo $count . 'x | ' . $caller . PHP_EOL;
}

echo PHP_EOL . 'ID map:' . PHP_EOL;
foreach ($rows as $row) {
	echo $row['id'] . ' | ' . $row['type'] . ' | ' . $row['status'] . ' | ' . $row['title'] . PHP_EOL;
}
