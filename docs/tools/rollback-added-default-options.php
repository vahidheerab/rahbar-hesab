<?php
/**
 * Roll back options created by add-missing-default-options.php.
 *
 * It deletes an option only when the current value still matches the recorded
 * value, so later admin changes are preserved.
 *
 * Usage:
 * php docs/tools/rollback-added-default-options.php
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$table = $wpdb->prefix . 'codex_added_option_backups';
$exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));

if ($exists !== $table) {
	echo 'Backup table not found: ' . $table . PHP_EOL;
	exit(0);
}

$rows = $wpdb->get_results("SELECT * FROM `{$table}` ORDER BY id DESC", ARRAY_A);

$deleted = 0;
$skipped = 0;

foreach ($rows as $row) {
	$name = $row['option_name'];
	$recorded_value = maybe_unserialize($row['option_value']);
	$current_value = get_option($name, '__codex_missing__');

	if ($current_value === '__codex_missing__') {
		echo 'skip missing | backup_id=' . $row['id'] . ' | ' . $name . PHP_EOL;
		$skipped++;
		continue;
	}

	if ((string) $current_value !== (string) $recorded_value) {
		echo 'skip changed | backup_id=' . $row['id'] . ' | ' . $name . PHP_EOL;
		$skipped++;
		continue;
	}

	delete_option($name);
	echo 'deleted | backup_id=' . $row['id'] . ' | ' . $name . PHP_EOL;
	$deleted++;
}

wp_cache_flush();

echo 'Deleted: ' . $deleted . PHP_EOL;
echo 'Skipped: ' . $skipped . PHP_EOL;
