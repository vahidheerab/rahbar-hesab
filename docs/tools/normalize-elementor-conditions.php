<?php
/**
 * Remove duplicate Elementor display conditions for a post and back up the old meta value.
 *
 * Usage:
 * php docs/tools/normalize-elementor-conditions.php <post_id> <note>
 */

$post_id = (int) ($argv[1] ?? 0);
$note = $argv[2] ?? '';

if (!$post_id || !$note) {
	fwrite(STDERR, "Usage: php docs/tools/normalize-elementor-conditions.php <post_id> <note>\n");
	exit(1);
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$meta_key = '_elementor_conditions';
$value = get_post_meta($post_id, $meta_key, true);

if ('' === $value || null === $value) {
	fwrite(STDERR, "No {$meta_key} found for post {$post_id}\n");
	exit(1);
}

if (!is_array($value)) {
	fwrite(STDERR, "{$meta_key} is not an array for post {$post_id}\n");
	exit(1);
}

$normalized = array_values(array_unique($value));

if ($normalized === array_values($value)) {
	echo "No change needed; conditions are already unique for post {$post_id}\n";
	exit(0);
}

$table = $wpdb->prefix . 'codex_postmeta_backups';

if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
	$wpdb->query(
		"CREATE TABLE {$table} (
			id bigint unsigned NOT NULL AUTO_INCREMENT,
			backup_created_at datetime NOT NULL,
			post_id bigint unsigned NOT NULL,
			meta_key varchar(191) NOT NULL,
			meta_value longtext NOT NULL,
			note varchar(255) NOT NULL,
			PRIMARY KEY (id),
			KEY post_meta_key (post_id, meta_key)
		) {$wpdb->get_charset_collate()}"
	);
}

$columns = array_map(
	static fn($row) => $row['Field'],
	$wpdb->get_results("DESCRIBE {$table}", ARRAY_A)
);

$created_column = in_array('created_at', $columns, true) ? 'created_at' : 'backup_created_at';
$raw_value = maybe_serialize($value);

$inserted = $wpdb->insert(
	$table,
	[
		'post_id' => $post_id,
		'meta_key' => $meta_key,
		'meta_value' => $raw_value,
		'note' => $note,
		$created_column => current_time('mysql'),
	],
	['%d', '%s', '%s', '%s', '%s']
);

if (!$inserted) {
	fwrite(STDERR, "Backup insert failed: {$wpdb->last_error}\n");
	exit(1);
}

update_post_meta($post_id, $meta_key, $normalized);
delete_post_meta($post_id, '_elementor_element_cache');
delete_post_meta($post_id, '_elementor_css');
delete_post_meta($post_id, '_elementor_page_assets');

echo "Normalized {$meta_key} for post {$post_id}: " . count($value) . ' -> ' . count($normalized) . " conditions\n";
echo "Old raw bytes: " . strlen((string) $raw_value) . "\n";
echo "Backup ID: {$wpdb->insert_id}\n";
