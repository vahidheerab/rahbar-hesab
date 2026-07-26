<?php
/**
 * List public URLs for selected post types.
 *
 * Usage:
 * php docs/tools/list-public-urls.php product 10
 * php docs/tools/list-public-urls.php page 20
 */

$post_type = $argv[1] ?? 'page';
$limit = max(1, (int) ($argv[2] ?? 10));

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

$posts = get_posts([
	'post_type' => $post_type,
	'post_status' => 'publish',
	'posts_per_page' => $limit,
	'orderby' => 'date',
	'order' => 'DESC',
]);

echo 'Post type: ' . $post_type . PHP_EOL;
echo 'Count: ' . count($posts) . PHP_EOL;

foreach ($posts as $post) {
	echo $post->ID . ' | ' . get_the_title($post) . ' | ' . wp_make_link_relative(get_permalink($post)) . PHP_EOL;
}
