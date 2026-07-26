<?php
/**
 * Print selected Elementor widget settings for a post/template.
 *
 * Usage:
 * php docs/tools/elementor-widget-details.php 1271 loop-carousel
 */

$post_id = (int) ($argv[1] ?? 0);
$widget_filter = $argv[2] ?? '';

if (!$post_id) {
    fwrite(STDERR, "Usage: php docs/tools/elementor-widget-details.php <post_id> [widget_type]\n");
    exit(1);
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

$data = get_post_meta($post_id, '_elementor_data', true);
$nodes = json_decode($data ?: '[]', true);
$matches = [];
$visited = 0;

$interesting_keys = [
    'posts_per_page',
    'post_type',
    'query_post_type',
    'source',
    'include',
    'exclude',
    'orderby',
    'order',
    'taxonomy',
    'terms',
    'template_id',
    'selected_loop_template',
    'slides_to_show',
    'slides_to_scroll',
    'autoplay',
    'pagination',
    'skin',
    'menu',
    'dropdown',
    'breakpoint',
    'responsive',
    'hide',
    'display',
    'position',
    'link',
    'url',
    'size',
    'align',
    'title',
    'description',
    'shortcode',
    'html',
    'editor',
    'content',
    'text',
];

$stack = is_array($nodes) ? $nodes : [];

while ($stack) {
    $item = array_pop($stack);
    $visited++;

    if (isset($item['widgetType'])) {
        $type = $item['widgetType'] ?? 'unknown';

        if ($widget_filter === '' || $widget_filter === $type) {
            $settings = $item['settings'] ?? [];
            $picked = [];

            foreach ($settings as $key => $value) {
                foreach ($interesting_keys as $needle) {
                    if ($key === $needle || str_contains($key, $needle)) {
                        $picked[$key] = $value;
                        break;
                    }
                }
            }

            $matches[] = [
                'id' => $item['id'] ?? '',
                'type' => $type,
                'settings' => $picked,
            ];
        }
    }

    foreach (($item['elements'] ?? []) as $child) {
        $stack[] = $child;
    }
}

echo 'Post ID: ' . $post_id . PHP_EOL;
echo 'Title: ' . get_the_title($post_id) . PHP_EOL;
echo 'Filter: ' . wp_json_encode($widget_filter) . PHP_EOL;
echo 'Visited: ' . $visited . PHP_EOL;
echo 'Matches: ' . count($matches) . PHP_EOL;

foreach ($matches as $match) {
    echo PHP_EOL . 'Widget ' . $match['id'] . ' (' . $match['type'] . ')' . PHP_EOL;
    echo wp_json_encode($match['settings'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
