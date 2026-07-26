<?php
/**
 * Update one Elementor widget setting and back up the previous _elementor_data.
 *
 * Usage:
 * php docs/tools/elementor-update-widget-setting.php <post_id> <widget_id> <setting_key> <new_value> <note>
 */

$post_id = (int) ($argv[1] ?? 0);
$widget_id = $argv[2] ?? '';
$setting_key = $argv[3] ?? '';
$new_value = $argv[4] ?? null;
$note = $argv[5] ?? '';

if (!$post_id || !$widget_id || !$setting_key || null === $new_value || !$note) {
	fwrite(STDERR, "Usage: php docs/tools/elementor-update-widget-setting.php <post_id> <widget_id> <setting_key> <new_value> <note>\n");
	exit(1);
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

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

$id_column = in_array('backup_id', $columns, true) ? 'backup_id' : 'id';
$created_column = in_array('created_at', $columns, true) ? 'created_at' : 'backup_created_at';

$meta_key = '_elementor_data';
$data = get_post_meta($post_id, $meta_key, true);

if (!$data) {
	fwrite(STDERR, "No _elementor_data found for post {$post_id}\n");
	exit(1);
}

$nodes = json_decode($data, true);

if (!is_array($nodes)) {
	fwrite(STDERR, "Invalid _elementor_data JSON for post {$post_id}\n");
	exit(1);
}

$old_value = null;
$updated = false;

$walk = static function (&$items) use (&$walk, $widget_id, $setting_key, $new_value, &$old_value, &$updated) {
	foreach ($items as &$item) {
		if (($item['id'] ?? '') === $widget_id) {
			if (!isset($item['settings']) || !is_array($item['settings'])) {
				$item['settings'] = [];
			}

			$old_value = $item['settings'][$setting_key] ?? null;
			$item['settings'][$setting_key] = $new_value;
			$updated = true;
			return;
		}

		if (!empty($item['elements']) && is_array($item['elements'])) {
			$walk($item['elements']);

			if ($updated) {
				return;
			}
		}
	}
};

$walk($nodes);

if (!$updated) {
	fwrite(STDERR, "Widget {$widget_id} not found in post {$post_id}\n");
	exit(1);
}

if ((string) $old_value === (string) $new_value) {
	echo "No change needed; {$setting_key} is already {$new_value}\n";
	exit(0);
}

$inserted = $wpdb->insert(
	$table,
	[
		'post_id' => $post_id,
		'meta_key' => $meta_key,
		'meta_value' => $data,
		'note' => $note,
		$created_column => current_time('mysql'),
	],
	['%d', '%s', '%s', '%s', '%s']
);

if (!$inserted) {
	fwrite(STDERR, "Backup insert failed: {$wpdb->last_error}\n");
	exit(1);
}

$backup_id = (int) $wpdb->insert_id;
$new_data = wp_json_encode($nodes, JSON_UNESCAPED_UNICODE);

update_post_meta($post_id, $meta_key, wp_slash($new_data));
delete_post_meta($post_id, '_elementor_element_cache');
delete_post_meta($post_id, '_elementor_css');
delete_post_meta($post_id, '_elementor_page_assets');

echo "Updated post {$post_id} widget {$widget_id} setting {$setting_key}: {$old_value} -> {$new_value}\n";
echo "Backup ID ({$id_column}): {$backup_id}\n";
