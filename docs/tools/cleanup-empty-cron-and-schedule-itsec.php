<?php
/**
 * Remove empty WP-Cron timestamps and reschedule Solid Security's cron test.
 *
 * Only timestamps with no real events are removed. Existing scheduled events
 * are preserved. The raw cron option is backed up before any change.
 *
 * Usage:
 * php docs/tools/cleanup-empty-cron-and-schedule-itsec.php
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$backup_table = $wpdb->prefix . 'codex_option_value_backups';
$wpdb->query(
	"CREATE TABLE IF NOT EXISTS `{$backup_table}` (
		`id` bigint unsigned NOT NULL AUTO_INCREMENT,
		`created_at` datetime NOT NULL,
		`option_name` varchar(191) NOT NULL,
		`option_value` longtext NOT NULL,
		`note` varchar(255) NOT NULL,
		PRIMARY KEY (`id`),
		KEY `option_name` (`option_name`)
	) {$wpdb->get_charset_collate()}"
);

$raw_cron = $wpdb->get_var($wpdb->prepare(
	"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
	'cron'
));

$wpdb->insert(
	$backup_table,
	[
		'created_at' => current_time('mysql'),
		'option_name' => 'cron',
		'option_value' => (string) $raw_cron,
		'note' => 'before cleanup empty cron timestamps and schedule itsec_cron_test',
	],
	['%s', '%s', '%s', '%s']
);

$backup_id = (int) $wpdb->insert_id;

$cron = _get_cron_array();
if (!is_array($cron)) {
	echo 'Cron array is empty; backup_id=' . $backup_id . PHP_EOL;
	exit(0);
}

$before_timestamps = count($cron);
$removed = 0;

foreach ($cron as $timestamp => $events) {
	$real_events = array_filter((array) $events);
	if (!$real_events) {
		unset($cron[$timestamp]);
		$removed++;
	}
}

_set_cron_array($cron);

if (class_exists('ITSEC_Lib') && method_exists('ITSEC_Lib', 'schedule_cron_test')) {
	ITSEC_Lib::schedule_cron_test();
}

wp_cache_flush();

$after = _get_cron_array();
$next_itsec = wp_next_scheduled('itsec_cron_test');

echo 'backup_id=' . $backup_id . PHP_EOL;
echo 'timestamps_before=' . $before_timestamps . PHP_EOL;
echo 'empty_timestamps_removed=' . $removed . PHP_EOL;
echo 'timestamps_after=' . (is_array($after) ? count($after) : 0) . PHP_EOL;
echo 'itsec_cron_test_next=' . ($next_itsec ?: 'missing') . PHP_EOL;
if ($next_itsec) {
	echo 'itsec_cron_test_gmt=' . gmdate('Y-m-d H:i:s', $next_itsec) . PHP_EOL;
}
