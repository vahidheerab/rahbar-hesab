<?php
/**
 * Schedule Solid Security's cron test and sync the stored test timestamp.
 *
 * Usage:
 * php docs/tools/schedule-itsec-cron-test.php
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

$raw_storage = $wpdb->get_var($wpdb->prepare(
	"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
	'itsec-storage'
));

$wpdb->insert(
	$backup_table,
	[
		'created_at' => current_time('mysql'),
		'option_name' => 'itsec-storage',
		'option_value' => (string) $raw_storage,
		'note' => 'before scheduling itsec_cron_test and syncing cron_test_time',
	],
	['%s', '%s', '%s', '%s']
);

$backup_id = (int) $wpdb->insert_id;
$storage = get_option('itsec-storage');

if (!is_array($storage)) {
	fwrite(STDERR, 'itsec-storage is not an array.' . PHP_EOL);
	exit(1);
}

$time = time() + (12 * HOUR_IN_SECONDS);
$cron = _get_cron_array();
if (is_array($cron)) {
	foreach ($cron as $timestamp => $events) {
		if (isset($events['itsec_cron_test'])) {
			unset($cron[$timestamp]['itsec_cron_test']);
			if (!$cron[$timestamp]) {
				unset($cron[$timestamp]);
			}
		}
	}
	_set_cron_array($cron);
}

$scheduled = wp_schedule_single_event($time, 'itsec_cron_test', [$time], true);

if (is_wp_error($scheduled)) {
	fwrite(STDERR, 'schedule error: ' . $scheduled->get_error_message() . PHP_EOL);
	exit(1);
}

$storage['global']['cron_test_time'] = $time;
$storage['global']['cron_status'] = 1;
$storage['global']['use_cron'] = true;

update_option('itsec-storage', $storage);
wp_cache_flush();

echo 'backup_id=' . $backup_id . PHP_EOL;
echo 'scheduled=' . ($scheduled ? 'yes' : 'no_or_already_scheduled') . PHP_EOL;
echo 'itsec_cron_test_next=' . (wp_next_scheduled('itsec_cron_test') ?: 'missing') . PHP_EOL;
echo 'itsec_cron_test_gmt=' . gmdate('Y-m-d H:i:s', $time) . PHP_EOL;
