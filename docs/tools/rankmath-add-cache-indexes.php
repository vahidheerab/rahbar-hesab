<?php
/**
 * Add safe frontend lookup indexes to Rank Math redirections cache.
 *
 * Usage:
 * php docs/tools/rankmath-add-cache-indexes.php
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$table = $wpdb->prefix . 'rank_math_redirections_cache';

if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
	fwrite(STDERR, "{$table} does not exist\n");
	exit(1);
}

$existing = [];
foreach ($wpdb->get_results("SHOW INDEX FROM {$table}", ARRAY_A) as $index) {
	$existing[$index['Key_name']] = true;
}

$indexes = [
	'idx_codex_rm_cache_object' => "ALTER TABLE {$table} ADD INDEX idx_codex_rm_cache_object (object_id, object_type)",
	'idx_codex_rm_cache_from_url' => "ALTER TABLE {$table} ADD INDEX idx_codex_rm_cache_from_url (from_url(191))",
];

foreach ($indexes as $name => $sql) {
	if (isset($existing[$name])) {
		echo "{$name}: already exists" . PHP_EOL;
		continue;
	}

	$result = $wpdb->query($sql);

	if (false === $result) {
		fwrite(STDERR, "{$name}: failed - {$wpdb->last_error}\n");
		exit(1);
	}

	echo "{$name}: added" . PHP_EOL;
}
