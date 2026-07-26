<?php
/**
 * Count Elementor widgets used by a post/template.
 *
 * Usage:
 * php docs/tools/elementor-widgets.php 1271
 */

$post_id = (int) ($argv[1] ?? 0);

if (!$post_id) {
    fwrite(STDERR, "Usage: php docs/tools/elementor-widgets.php <post_id>\n");
    exit(1);
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

$data = get_post_meta($post_id, '_elementor_data', true);
$nodes = json_decode($data ?: '[]', true);
$widgets = [];

$walk = static function ($items) use (&$walk, &$widgets) {
    foreach ($items as $item) {
        if (($item['elType'] ?? '') === 'widget') {
            $type = $item['widgetType'] ?? 'unknown';
            $widgets[$type] = ($widgets[$type] ?? 0) + 1;
        }

        if (!empty($item['elements'])) {
            $walk($item['elements']);
        }
    }
};

$walk(is_array($nodes) ? $nodes : []);
arsort($widgets);

echo 'Post ID: ' . $post_id . PHP_EOL;
echo 'Title: ' . get_the_title($post_id) . PHP_EOL;
echo 'Widgets:' . PHP_EOL;

foreach ($widgets as $type => $count) {
    echo $count . 'x ' . $type . PHP_EOL;
}
