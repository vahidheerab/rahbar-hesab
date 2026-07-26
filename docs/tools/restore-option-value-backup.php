<?php
/**
 * Restore one raw option backup from wp_codex_option_value_backups.
 *
 * Usage:
 * php docs/tools/restore-option-value-backup.php 1
 */

$backup_id = (int) ($argv[1] ?? 0);
$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

if (!$backup_id) {
	fwrite(STDERR, 'Pass a backup id.' . PHP_EOL);
	exit(1);
}

$table = $wpdb->prefix . 'codex_option_value_backups';
$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE id = %d", $backup_id), ARRAY_A);

if (!$row) {
	fwrite(STDERR, 'Backup not found: ' . $backup_id . PHP_EOL);
	exit(1);
}

$updated = $wpdb->update(
	$wpdb->options,
	['option_value' => $row['option_value']],
	['option_name' => $row['option_name']],
	['%s'],
	['%s']
);

if ($updated === false) {
	fwrite(STDERR, 'Restore failed for option: ' . $row['option_name'] . PHP_EOL);
	exit(1);
}

wp_cache_flush();

echo 'restored backup_id=' . $backup_id . ' option=' . $row['option_name'] . PHP_EOL;
