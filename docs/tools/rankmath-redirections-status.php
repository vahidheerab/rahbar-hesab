<?php
/**
 * Inspect Rank Math Redirections module tables and settings.
 *
 * Usage:
 * php docs/tools/rankmath-redirections-status.php
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$modules = get_option('rank_math_modules', []);
$active = is_array($modules) && in_array('redirections', $modules, true);

echo 'Rank Math Redirections module: ' . ($active ? 'active' : 'inactive') . PHP_EOL;

foreach (['rank_math_redirections', 'rank_math_redirections_cache'] as $name) {
	$table = $wpdb->prefix . $name;
	$exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;

	echo PHP_EOL . $table . PHP_EOL;
	echo 'exists: ' . ($exists ? 'yes' : 'no') . PHP_EOL;

	if (!$exists) {
		continue;
	}

	echo 'rows: ' . (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}") . PHP_EOL;

	echo 'columns:' . PHP_EOL;
	foreach ($wpdb->get_results("DESCRIBE {$table}", ARRAY_A) as $column) {
		echo '- ' . $column['Field']
			. ' | ' . $column['Type']
			. ' | null=' . $column['Null']
			. ' | key=' . $column['Key']
			. PHP_EOL;
	}

	echo 'indexes:' . PHP_EOL;
	foreach ($wpdb->get_results("SHOW INDEX FROM {$table}", ARRAY_A) as $index) {
		echo '- ' . $index['Key_name']
			. ' | column=' . $index['Column_name']
			. ' | seq=' . $index['Seq_in_index']
			. ' | unique=' . ((int) $index['Non_unique'] === 0 ? 'yes' : 'no')
			. PHP_EOL;
	}
}

if ($active && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->prefix . 'rank_math_redirections')) === $wpdb->prefix . 'rank_math_redirections') {
	echo PHP_EOL . 'Status counts:' . PHP_EOL;
	foreach ($wpdb->get_results("SELECT status, COUNT(*) AS count FROM {$wpdb->prefix}rank_math_redirections GROUP BY status", ARRAY_A) as $row) {
		echo $row['status'] . ': ' . (int) $row['count'] . PHP_EOL;
	}
}
