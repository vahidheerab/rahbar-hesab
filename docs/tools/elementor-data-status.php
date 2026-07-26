<?php
/**
 * Inspect Elementor data and local Codex backups for one post.
 *
 * Usage:
 * php docs/tools/elementor-data-status.php <post_id>
 */

$post_id = (int) ($argv[1] ?? 0);

if (!$post_id) {
	fwrite(STDERR, "Usage: php docs/tools/elementor-data-status.php <post_id>\n");
	exit(1);
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$data = get_post_meta($post_id, '_elementor_data', true);
$decoded = json_decode($data ?: '', true);

echo 'Post ID: ' . $post_id . PHP_EOL;
echo 'Title: ' . get_the_title($post_id) . PHP_EOL;
echo '_elementor_data bytes: ' . strlen((string) $data) . PHP_EOL;
echo 'JSON valid: ' . (is_array($decoded) ? 'yes' : 'no') . PHP_EOL;
echo 'JSON error: ' . json_last_error_msg() . PHP_EOL;

$table = $wpdb->prefix . 'codex_postmeta_backups';

if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
	echo 'Backup table: missing' . PHP_EOL;
	exit(0);
}

echo PHP_EOL . 'Backup table columns:' . PHP_EOL;
foreach ($wpdb->get_results("DESCRIBE {$table}", ARRAY_A) as $row) {
	echo $row['Field'] . ' | ' . $row['Type'] . PHP_EOL;
}

echo PHP_EOL . 'Recent backups:' . PHP_EOL;
$columns = array_map(
	static fn($row) => $row['Field'],
	$wpdb->get_results("DESCRIBE {$table}", ARRAY_A)
);
$id_column = in_array('backup_id', $columns, true) ? 'backup_id' : 'id';
$created_column = in_array('created_at', $columns, true) ? 'created_at' : 'backup_created_at';

$rows = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT * FROM {$table} WHERE post_id = %d AND meta_key = %s ORDER BY {$id_column} DESC LIMIT 5",
		$post_id,
		'_elementor_data'
	),
	ARRAY_A
);

foreach ($rows as $row) {
	$backup_data = $row['meta_value'] ?? $row['old_value'] ?? '';
	json_decode((string) $backup_data, true);
	$valid = JSON_ERROR_NONE === json_last_error() ? 'yes' : 'no';
	echo 'backup_id=' . ($row[$id_column] ?? '?')
		. ' | created=' . ($row[$created_column] ?? '')
		. ' | bytes=' . strlen((string) $backup_data)
		. ' | valid=' . $valid
		. ' | note=' . ($row['note'] ?? '')
		. PHP_EOL;
}
