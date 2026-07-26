<?php
/**
 * Update autoload for existing options and back up previous autoload values.
 *
 * Usage:
 * php docs/tools/update-option-autoload.php <new_autoload> <note> <option_name> [option_name...]
 */

$new_autoload = $argv[1] ?? '';
$note = $argv[2] ?? '';
$options = array_slice($argv, 3);

if (!$new_autoload || !$note || !$options) {
	fwrite(STDERR, "Usage: php docs/tools/update-option-autoload.php <new_autoload> <note> <option_name> [option_name...]\n");
	exit(1);
}

$allowed = ['yes', 'no', 'on', 'off', 'auto', 'auto-on', 'auto-off'];
if (!in_array($new_autoload, $allowed, true)) {
	fwrite(STDERR, "Invalid autoload value. Allowed: " . implode(', ', $allowed) . "\n");
	exit(1);
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$backup_table = $wpdb->prefix . 'codex_option_autoload_backups';

if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $backup_table)) !== $backup_table) {
	$wpdb->query(
		"CREATE TABLE {$backup_table} (
			id bigint unsigned NOT NULL AUTO_INCREMENT,
			backup_created_at datetime NOT NULL,
			option_name varchar(191) NOT NULL,
			old_autoload varchar(20) NOT NULL,
			option_value longtext NOT NULL,
			note varchar(255) NOT NULL,
			PRIMARY KEY (id),
			KEY option_name (option_name)
		) {$wpdb->get_charset_collate()}"
	);
}

$columns = array_map(
	static fn($row) => $row['Field'],
	$wpdb->get_results("DESCRIBE {$backup_table}", ARRAY_A)
);

$created_column = in_array('created_at', $columns, true) ? 'created_at' : 'backup_created_at';

foreach ($options as $option_name) {
	$row = $wpdb->get_row(
		$wpdb->prepare("SELECT option_name, option_value, autoload FROM {$wpdb->options} WHERE option_name = %s", $option_name),
		ARRAY_A
	);

	if (!$row) {
		echo "Skipped missing option: {$option_name}\n";
		continue;
	}

	if ((string) $row['autoload'] === $new_autoload) {
		echo "No change needed: {$option_name} already {$new_autoload}\n";
		continue;
	}

	$inserted = $wpdb->insert(
		$backup_table,
		[
			'option_name' => $row['option_name'],
			'old_autoload' => $row['autoload'],
			'option_value' => $row['option_value'],
			'note' => $note,
			$created_column => current_time('mysql'),
		],
		['%s', '%s', '%s', '%s', '%s']
	);

	if (!$inserted) {
		fwrite(STDERR, "Backup insert failed for {$option_name}: {$wpdb->last_error}\n");
		exit(1);
	}

	$updated = $wpdb->update(
		$wpdb->options,
		['autoload' => $new_autoload],
		['option_name' => $row['option_name']],
		['%s'],
		['%s']
	);

	if (false === $updated) {
		fwrite(STDERR, "Autoload update failed for {$option_name}: {$wpdb->last_error}\n");
		exit(1);
	}

	wp_cache_delete($row['option_name'], 'options');
	wp_cache_delete('alloptions', 'options');

	echo "Updated {$option_name}: {$row['autoload']} -> {$new_autoload}; backup_id={$wpdb->insert_id}\n";
}
