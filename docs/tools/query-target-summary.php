<?php
/**
 * Simulate a frontend request and print a compact summary of post/postmeta targets.
 *
 * Usage:
 * php -d display_errors=0 -d error_reporting=22527 docs/tools/query-target-summary.php /lastrahbar/
 * php -d display_errors=0 -d error_reporting=22527 docs/tools/query-target-summary.php /lastrahbar/ --user=1
 */

$uri = $argv[1] ?? '/';
$limit = 12;
$user_id = 0;

foreach ($argv as $arg) {
	if (preg_match('/^--limit=([0-9]+)$/', $arg, $m)) {
		$limit = max(1, (int) $m[1]);
	}

	if (preg_match('/^--user=([0-9]+)$/', $arg, $m)) {
		$user_id = (int) $m[1];
	}
}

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
$_SERVER['HTTP_USER_AGENT'] = 'CodexQueryTargetSummary/1.0';
$_SERVER['HTTP_ACCEPT'] = 'text/html';

ob_start();
require $root . '/wp-load.php';

if ($user_id > 0) {
	wp_set_current_user($user_id);
}

wp();
require ABSPATH . WPINC . '/template-loader.php';
$html = ob_get_clean();

global $wpdb;

$single_post_ids = [];
$meta_batches = [];
$revision_parent_counts = [];
$revision_callers = [];
$post_parent_revision_count = 0;
$meta_query_count = 0;

foreach ($wpdb->queries as $entry) {
	$sql = $entry[0] ?? '';

	if (preg_match('/SELECT \* FROM .*posts WHERE ID = ([0-9]+) LIMIT 1/i', $sql, $m)) {
		$single_post_ids[(int) $m[1]] = ($single_post_ids[(int) $m[1]] ?? 0) + 1;
	}

	if (preg_match('/post_id IN \(([^)]+)\)/i', $sql, $m)) {
		$ids = array_values(array_filter(array_map('intval', preg_split('/\s*,\s*/', $m[1]))));
		if ($ids) {
			$meta_query_count++;
			$key = implode(',', $ids);
			if (!isset($meta_batches[$key])) {
				$meta_batches[$key] = [
					'ids' => $ids,
					'count' => 0,
					'time' => 0.0,
					'callers' => [],
				];
			}
			$meta_batches[$key]['count']++;
			$meta_batches[$key]['time'] += (float) ($entry[1] ?? 0);
			$caller = short_caller((string) ($entry[2] ?? ''));
			$meta_batches[$key]['callers'][$caller] = ($meta_batches[$key]['callers'][$caller] ?? 0) + 1;
		}
	}

	if (preg_match('/post_parent = ([0-9]+).*post_type = \'revision\'/i', $sql, $m)) {
		$post_parent_revision_count++;
		$id = (int) $m[1];
		$revision_parent_counts[$id] = ($revision_parent_counts[$id] ?? 0) + 1;
		$caller = short_caller((string) ($entry[2] ?? ''));
		$revision_callers[$caller] = ($revision_callers[$caller] ?? 0) + 1;
	}
}

uasort(
	$meta_batches,
	static function ($a, $b) {
		if ($a['count'] === $b['count']) {
			return $b['time'] <=> $a['time'];
		}
		return $b['count'] <=> $a['count'];
	}
);

arsort($single_post_ids);
arsort($revision_parent_counts);
arsort($revision_callers);

echo 'URI: ' . $uri . PHP_EOL;
echo 'Status: ' . (http_response_code() ?: 200) . PHP_EOL;
echo 'HTML bytes: ' . strlen($html) . PHP_EOL;
echo 'Queries: ' . count($wpdb->queries) . PHP_EOL;
echo 'DB time ms: ' . round(array_sum(array_column($wpdb->queries, 1)) * 1000, 2) . PHP_EOL;
echo 'Single post lookup queries: ' . array_sum($single_post_ids) . ' | unique IDs: ' . count($single_post_ids) . PHP_EOL;
echo 'Meta batch queries: ' . $meta_query_count . ' | unique batches: ' . count($meta_batches) . PHP_EOL;
echo 'Revision lookup queries: ' . $post_parent_revision_count . ' | unique parents: ' . count($revision_parent_counts) . PHP_EOL;

echo PHP_EOL . 'Top meta batches:' . PHP_EOL;
foreach (array_slice($meta_batches, 0, $limit, true) as $batch) {
	$titles = array_map('post_label', array_slice($batch['ids'], 0, 6));
	$more = count($batch['ids']) > 6 ? ' ... +' . (count($batch['ids']) - 6) : '';
	arsort($batch['callers']);
	$caller = key($batch['callers']);
	echo $batch['count'] . 'x | ' . count($batch['ids']) . ' IDs | ' . round($batch['time'] * 1000, 2) . 'ms | ' . implode(' ; ', $titles) . $more . PHP_EOL;
	echo '  caller: ' . $caller . PHP_EOL;
}

echo PHP_EOL . 'Top single post lookups:' . PHP_EOL;
foreach (array_slice($single_post_ids, 0, $limit, true) as $id => $count) {
	echo $count . 'x | ' . post_label((int) $id) . PHP_EOL;
}

echo PHP_EOL . 'Top revision parents:' . PHP_EOL;
foreach (array_slice($revision_parent_counts, 0, $limit, true) as $id => $count) {
	echo $count . 'x | ' . post_label((int) $id) . PHP_EOL;
}

echo PHP_EOL . 'Top revision callers:' . PHP_EOL;
foreach (array_slice($revision_callers, 0, $limit, true) as $caller => $count) {
	echo $count . 'x | ' . $caller . PHP_EOL;
}

function post_label($id) {
	$post = get_post($id);
	if (!$post) {
		return $id . ' | missing';
	}

	$title = get_the_title($post);
	$title = preg_replace('/\s+/', ' ', wp_strip_all_tags($title));
	if (mb_strlen($title) > 60) {
		$title = mb_substr($title, 0, 57) . '...';
	}

	return $id . ' | ' . $post->post_type . ' | ' . $post->post_status . ' | ' . $title;
}

function short_caller($caller) {
	$parts = array_filter(array_map('trim', explode(',', $caller)));
	$interesting = array_slice($parts, -5);
	return implode(' <- ', $interesting);
}
