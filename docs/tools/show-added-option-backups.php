<?php
/**
 * Show recent records created by add-missing-default-options.php.
 *
 * Usage:
 * php docs/tools/show-added-option-backups.php [limit]
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$limit = max(1, (int) ($argv[1] ?? 10));
$table = $wpdb->prefix . 'codex_added_option_backups';

if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
	echo 'Backup table not found: ' . $table . PHP_EOL;
	exit(0);
}

$rows = $wpdb->get_results(
	$wpdb->prepare("SELECT id, created_at, option_name, option_value, autoload, note FROM `{$table}` ORDER BY id DESC LIMIT %d", $limit),
	ARRAY_A
);

foreach ($rows as $row) {
	$value = preg_replace('/\s+/', ' ', (string) $row['option_value']);
	if (strlen($value) > 140) {
		$value = substr($value, 0, 137) . '...';
	}

	echo $row['id'] . ' | ' . $row['created_at'] . ' | ' . $row['option_name']
		. ' | autoload=' . $row['autoload']
		. ' | value=' . $value
		. ' | ' . $row['note'] . PHP_EOL;
}
