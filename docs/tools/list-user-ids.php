<?php
/**
 * Print basic user IDs for audit-only request simulation.
 *
 * Usage:
 * php docs/tools/list-user-ids.php
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

$users = get_users([
	'fields' => ['ID', 'user_login'],
	'number' => 200,
	'role__in' => ['administrator', 'editor', 'shop_manager'],
]);

foreach ($users as $user) {
	$full_user = get_userdata($user->ID);
	echo $user->ID . ' | ' . $user->user_login . ' | ' . implode(',', (array) $full_user->roles) . PHP_EOL;
}
