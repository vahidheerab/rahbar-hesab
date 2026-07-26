<?php
/**
 * Explain Elementor's autosave lookup for one post ID.
 *
 * Usage:
 * php docs/tools/explain-elementor-autosave-query.php 1271
 */

$post_id = (int) ($argv[1] ?? 0);
$root = dirname(__DIR__, 2);

require $root . '/wp-load.php';

global $wpdb;

$post = get_post($post_id);

if (!$post) {
	fwrite(STDERR, 'Post not found: ' . $post_id . PHP_EOL);
	exit(1);
}

$sql = $wpdb->prepare(
	"SELECT * FROM $wpdb->posts WHERE post_parent = %d AND post_name LIKE %s AND post_modified_gmt > %s AND post_type = 'revision'",
	$post_id,
	$post_id . '-autosave%',
	$post->post_modified_gmt
);

echo 'Post: ' . $post_id . ' | ' . $post->post_type . ' | ' . $post->post_status . ' | ' . get_the_title($post) . PHP_EOL;
echo $sql . PHP_EOL . PHP_EOL;

$rows = $wpdb->get_results('EXPLAIN ' . $sql, ARRAY_A);

foreach ($rows as $row) {
	foreach ($row as $key => $value) {
		echo $key . '=' . (is_null($value) ? 'NULL' : $value) . ' | ';
	}
	echo PHP_EOL;
}
