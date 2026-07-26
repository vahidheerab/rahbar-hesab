<?php
/**
 * Restore one postmeta value from wp_codex_postmeta_backups.
 *
 * Usage:
 * php docs/tools/elementor-restore-postmeta-backup.php <backup_id>
 */

$backup_id = (int) ($argv[1] ?? 0);

if (!$backup_id) {
	fwrite(STDERR, "Usage: php docs/tools/elementor-restore-postmeta-backup.php <backup_id>\n");
	exit(1);
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$table = $wpdb->prefix . 'codex_postmeta_backups';
$id_column = null;

foreach ($wpdb->get_results("DESCRIBE {$table}", ARRAY_A) as $row) {
	if (in_array($row['Field'], ['backup_id', 'id'], true)) {
		$id_column = $row['Field'];
		break;
	}
}

if (!$id_column) {
	fwrite(STDERR, "No backup id column found in {$table}\n");
	exit(1);
}

$row = $wpdb->get_row(
	$wpdb->prepare("SELECT * FROM {$table} WHERE {$id_column} = %d", $backup_id),
	ARRAY_A
);

if (!$row) {
	fwrite(STDERR, "Backup {$backup_id} not found\n");
	exit(1);
}

$post_id = (int) $row['post_id'];
$meta_key = $row['meta_key'];
$meta_value = $row['meta_value'];

if ('_elementor_data' === $meta_key) {
	json_decode((string) $meta_value, true);

	if (JSON_ERROR_NONE !== json_last_error()) {
		fwrite(STDERR, "Backup {$backup_id} contains invalid Elementor JSON: " . json_last_error_msg() . "\n");
		exit(1);
	}
}

$updated = $wpdb->update(
	$wpdb->postmeta,
	['meta_value' => $meta_value],
	[
		'post_id' => $post_id,
		'meta_key' => $meta_key,
	],
	['%s'],
	['%d', '%s']
);

if (false === $updated) {
	fwrite(STDERR, "Restore failed: {$wpdb->last_error}\n");
	exit(1);
}

if (0 === $updated) {
	$inserted = $wpdb->insert(
		$wpdb->postmeta,
		[
			'post_id' => $post_id,
			'meta_key' => $meta_key,
			'meta_value' => $meta_value,
		],
		['%d', '%s', '%s']
	);

	if (!$inserted) {
		fwrite(STDERR, "Restore insert failed: {$wpdb->last_error}\n");
		exit(1);
	}
}

wp_cache_delete($post_id, 'post_meta');
delete_post_meta($post_id, '_elementor_element_cache');
delete_post_meta($post_id, '_elementor_css');
delete_post_meta($post_id, '_elementor_page_assets');

echo "Restored {$meta_key} for post {$post_id} from backup {$backup_id}\n";
