<?php
/**
 * Lightweight WordPress query audit runner.
 *
 * Usage:
 * php docs/tools/query-audit.php /lastrahbar/
 * php docs/tools/query-audit.php /lastrahbar/ --all-options
 * php docs/tools/query-audit.php /lastrahbar/ --user=1
 * php docs/tools/query-audit.php /lastrahbar/tax-consulting-services/lan-pricingoffancialprojects/
 */

$uri = $argv[1] ?? '/';
$show_all_options = in_array('--all-options', $argv, true);
$user_id = 0;

foreach ($argv as $arg) {
    if (preg_match('/^--user=([0-9]+)$/', $arg, $match)) {
        $user_id = (int) $match[1];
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
$_SERVER['HTTP_USER_AGENT'] = 'CodexQueryAudit/1.0';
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

$queries = $wpdb->queries ?? [];
$total_time = 0.0;
$groups = [];
$option_reads = [];
$top = [];

foreach ($queries as $query) {
    $sql = (string) ($query[0] ?? '');
    $time = (float) ($query[1] ?? 0);
    $total_time += $time;

    $normalized = preg_replace('/\s+/', ' ', trim($sql));
    $normalized = preg_replace("/'(?:''|[^'])*'/", "'?'", $normalized);
    $normalized = preg_replace('/\b\d+\b/', '?', $normalized);
    $key = substr($normalized, 0, 240);

    if (!isset($groups[$key])) {
        $groups[$key] = ['count' => 0, 'time' => 0.0, 'sample' => $key];
    }

    $groups[$key]['count']++;
    $groups[$key]['time'] += $time;

    if (preg_match("/SELECT option_value FROM wp_options WHERE option_name = '([^']+)' LIMIT 1/", $sql, $match)) {
        $name = $match[1];

        if (!isset($option_reads[$name])) {
            $option_reads[$name] = ['count' => 0, 'time' => 0.0];
        }

        $option_reads[$name]['count']++;
        $option_reads[$name]['time'] += $time;
    }

    $top[] = [
        'time' => $time,
        'sql' => substr(preg_replace('/\s+/', ' ', trim($sql)), 0, 260),
    ];
}

usort($groups, static fn($a, $b) => $b['time'] <=> $a['time']);
uasort($option_reads, static fn($a, $b) => $b['time'] <=> $a['time']);
usort($top, static fn($a, $b) => $b['time'] <=> $a['time']);

$option_meta = [];

if ($option_reads) {
    $placeholders = implode(',', array_fill(0, count($option_reads), '%s'));
    $sql = $wpdb->prepare(
        "SELECT option_name, autoload, CHAR_LENGTH(option_value) AS bytes FROM {$wpdb->options} WHERE option_name IN ($placeholders)",
        array_keys($option_reads)
    );

    foreach ($wpdb->get_results($sql, ARRAY_A) as $row) {
        $option_meta[$row['option_name']] = [
            'autoload' => $row['autoload'],
            'bytes' => (int) $row['bytes'],
        ];
    }
}

echo "URI: {$uri}\n";
echo 'Status: ' . http_response_code() . "\n";
echo 'HTML bytes: ' . strlen($html) . "\n";
echo 'Queries: ' . count($queries) . "\n";
echo 'DB time ms: ' . round($total_time * 1000, 2) . "\n";

echo "\nTop normalized groups:\n";
foreach (array_slice($groups, 0, 12) as $group) {
    echo $group['count'] . 'x ' . round($group['time'] * 1000, 2) . 'ms | ' . $group['sample'] . "\n";
}

echo "\nTop option reads:\n";
$option_limit = $show_all_options ? count($option_reads) : 20;
foreach (array_slice($option_reads, 0, $option_limit) as $name => $stats) {
    $meta = $option_meta[$name] ?? ['autoload' => 'missing', 'bytes' => 0];
    echo $stats['count'] . 'x '
        . round($stats['time'] * 1000, 2) . 'ms | '
        . $name . ' | autoload=' . $meta['autoload']
        . ' | bytes=' . $meta['bytes'] . "\n";
}

echo "\nTop individual queries:\n";
foreach (array_slice($top, 0, 10) as $query) {
    echo round($query['time'] * 1000, 2) . 'ms | ' . $query['sql'] . "\n";
}
