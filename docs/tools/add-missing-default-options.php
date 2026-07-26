<?php
/**
 * Add a curated set of missing options with behavior-equivalent defaults.
 *
 * This avoids repeated frontend get_option() misses without changing plugin state.
 * Existing options are never overwritten.
 *
 * Usage:
 * php docs/tools/add-missing-default-options.php
 */

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

global $wpdb;

$table = $wpdb->prefix . 'codex_added_option_backups';
$wpdb->query(
	"CREATE TABLE IF NOT EXISTS `{$table}` (
		`id` bigint unsigned NOT NULL AUTO_INCREMENT,
		`created_at` datetime NOT NULL,
		`option_name` varchar(191) NOT NULL,
		`option_value` longtext NOT NULL,
		`autoload` varchar(20) NOT NULL,
		`note` varchar(255) NOT NULL,
		PRIMARY KEY (`id`),
		KEY `option_name` (`option_name`)
	) {$wpdb->get_charset_collate()}"
);

$defaults = [
	// Elementor treats a missing experiment option as STATE_DEFAULT.
	'elementor_experiment-e_pro_free_trial_popup' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_wp_abilities_api' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-pages_panel' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_atomic_elements' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_pro_interactions' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_opt_in_v4_page' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_pro_variables' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_pro_atomic_form' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_interactions' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-site-builder' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_components' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_widget_creation' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_opt_in_v4' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_pro_collection_loop' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-markdown_rendering' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_classes' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-e_variables' => ['default', 'yes', 'Elementor experiment missing equals default'],
	'elementor_experiment-global_classes_should_enforce_capabilities' => ['default', 'yes', 'Elementor experiment missing equals default'],

	// Classic Editor activation creates this default; missing means the same false/disallow behavior.
	'classic-editor-replace' => ['classic', 'yes', 'Classic Editor activation default'],
	'classic-editor-allow-users' => ['disallow', 'yes', 'Classic Editor activation default'],

	// WordPress/WooCommerce core defaults used when the option is missing.
	'medium_crop' => ['0', 'yes', 'WordPress image size default'],
	'medium_large_crop' => ['0', 'yes', 'WordPress image size default'],
	'large_crop' => ['0', 'yes', 'WordPress image size default'],
	'woocommerce_catalog_columns' => ['4', 'yes', 'WooCommerce default products per row'],
	'woocommerce_store_pages_only' => ['no', 'yes', 'WooCommerce coming-soon default when option is absent in frontend checks'],
	'woocommerce_address_autocomplete_provider' => ['', 'yes', 'WooCommerce address autocomplete runtime default'],
	'woocommerce_analytics_scheduled_import' => ['no', 'yes', 'WooCommerce analytics scheduled import default'],
	'woocommerce_pickup_location_settings' => [
		[
			'enabled' => 'no',
			'title' => 'Pickup',
			'cost' => '',
			'tax_status' => 'taxable',
		],
		'yes',
		'WooCommerce local pickup frontend default',
	],

	// Hello Elementor only applies tweaks when the stored value is exactly "true".
	'hello_elementor_settings_description_meta_tag' => ['', 'yes', 'Hello Elementor registered setting default'],
	'hello_elementor_settings_skip_link' => ['', 'yes', 'Hello Elementor registered setting default'],
	'hello_elementor_settings_header_footer' => ['', 'yes', 'Hello Elementor registered setting default'],
	'hello_elementor_settings_page_title' => ['', 'yes', 'Hello Elementor registered setting default'],
	'hello_elementor_settings_hello_style' => ['', 'yes', 'Hello Elementor registered setting default'],
	'hello_elementor_settings_hello_theme' => ['', 'yes', 'Hello Elementor registered setting default'],

	// Elementor runtime defaults used when these options are missing.
	'elementor_onboarding_progress' => [[], 'yes', 'Elementor onboarding progress default'],
	'elementor_custom_tasks' => [[], 'yes', 'Elementor custom tasks default'],
	'elementor_role-manager' => [[], 'yes', 'Elementor role manager advanced default'],

	// Rank Math checks this as a boolean dismissal flag; missing and empty both mean not dismissed.
	'rank_math_siteurl_mismatch_notice_dismissed' => ['', 'yes', 'Rank Math site URL mismatch notice default'],

	// LiteSpeed Cache Root::get_summary() uses array() when the summary option is missing.
	'litespeed.placeholder._summary' => [[], 'yes', 'LiteSpeed placeholder empty summary default'],

	// LiteSpeed image optimization casts the missing pull flag to int(0); stored "0" keeps the same no-pull state.
	'litespeed.img_optm.need_pull' => ['0', 'yes', 'LiteSpeed image optimization pull flag default'],

	// Perfmatters script manager treats a missing configuration the same as an empty array on frontend asset filters.
	'perfmatters_script_manager' => [[], 'yes', 'Perfmatters script manager empty configuration default'],

	// WP-Parsidate integration settings are loaded as an array; missing and empty both keep fix_date disabled.
	'wp_parsidate_acf' => [[], 'yes', 'WP-Parsidate ACF integration empty settings default'],

	// Solid Security only instantiates background user-action processes when this is a non-empty process list.
	'solid_security_user_actions' => [[], 'yes', 'Solid Security empty user-action process list default'],
];

$added = 0;
$skipped = 0;

foreach ($defaults as $name => [$value, $autoload, $note]) {
	if (false !== get_option($name, false)) {
		echo 'skip existing | ' . $name . PHP_EOL;
		$skipped++;
		continue;
	}

	$ok = add_option($name, $value, '', $autoload);
	if (!$ok) {
		echo 'failed | ' . $name . PHP_EOL;
		continue;
	}

	$wpdb->insert(
		$table,
		[
			'created_at' => current_time('mysql'),
			'option_name' => $name,
			'option_value' => maybe_serialize($value),
			'autoload' => $autoload,
			'note' => $note,
		],
		['%s', '%s', '%s', '%s', '%s']
	);

	echo 'added | ' . $name . ' | value=' . wp_json_encode($value, JSON_UNESCAPED_UNICODE) . ' | autoload=' . $autoload . PHP_EOL;
	$added++;
}

echo 'Added: ' . $added . PHP_EOL;
echo 'Skipped existing: ' . $skipped . PHP_EOL;
