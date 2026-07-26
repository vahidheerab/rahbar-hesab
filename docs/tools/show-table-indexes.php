<?php
/**
 * Show indexes for one WordPress database table.
 *
 * Usage:
 * php docs/tools/show-table-indexes.php posts
 */

$table = $argv[1] ?? 'posts';
$root = dirname(__DIR__, 2);

require $root . '/wp-load.php';

global $wpdb;

$allowed_tables = [
	'posts' => $wpdb->posts,
	'postmeta' => $wpdb->postmeta,
	'options' => $wpdb->options,
	'terms' => $wpdb->terms,
	'term_taxonomy' => $wpdb->term_taxonomy,
	'term_relationships' => $wpdb->term_relationships,
];

if (!isset($allowed_tables[$table])) {
	fwrite(STDERR, 'Allowed tables: ' . implode(', ', array_keys($allowed_tables)) . PHP_EOL);
	exit(1);
}

$rows = $wpdb->get_results('SHOW INDEX FROM `' . esc_sql($allowed_tables[$table]) . '`');

foreach ($rows as $row) {
	echo $row->Key_name . ' | seq=' . $row->Seq_in_index . ' | col=' . $row->Column_name . ' | sub=' . ($row->Sub_part ?: '') . ' | non_unique=' . $row->Non_unique . PHP_EOL;
}
