<?php
/**
 * Plugin Name: Codex Local Performance Tweaks
 * Description: Small, documented frontend performance adjustments for Rahbar Hesab.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'plugins_loaded', function () {
	if ( is_admin() || wp_doing_ajax() || is_customize_preview() ) {
		return;
	}

	remove_action( 'plugins_loaded', 'perfmatters_version_check' );
	remove_action( 'plugins_loaded', 'abzarwp_license_boot' );
}, -1000 );

add_action( 'init', function () {
	if ( is_admin() || wp_doing_ajax() || is_customize_preview() ) {
		return;
	}

	remove_action( 'init', 'perfmatters_edd_plugin_updater', 0 );
	remove_action( 'init', [ 'ActionScheduler_AdminView', 'init' ], 0 );
	remove_action( 'init', [ 'WC_Install', 'check_version' ], 5 );
}, -1000 );

function codex_clear_page_cache() {
	$dir = WP_CONTENT_DIR . '/cache/codex-page-cache';

	if ( ! is_dir( $dir ) ) {
		return;
	}

	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);

	foreach ( $iterator as $file ) {
		if ( $file->isFile() ) {
			@unlink( $file->getPathname() );
			continue;
		}

		@rmdir( $file->getPathname() );
	}
}

add_action( 'save_post', 'codex_clear_page_cache' );
add_action( 'deleted_post', 'codex_clear_page_cache' );
add_action( 'switch_theme', 'codex_clear_page_cache' );
add_action( 'woocommerce_update_product', 'codex_clear_page_cache' );

add_filter( 'pre_update_option_rank_math_registration_skip', function ( $value, $old_value ) {
	if ( (string) $old_value === '1' && (string) $value === '1' ) {
		return $old_value;
	}

	return $value;
}, 10, 2 );

add_action( 'elementor/init', function () {
	if ( is_admin() || ! class_exists( '\Elementor\Plugin' ) ) {
		return;
	}

	$elementor = \Elementor\Plugin::$instance;

	if ( ! $elementor || ! $elementor->modules_manager ) {
		return;
	}

	$module = $elementor->modules_manager->get_modules( 'design-system-sync' );

	if ( $module && method_exists( $module, 'enqueue_sync_stylesheet' ) ) {
		remove_action( 'wp_enqueue_scripts', [ $module, 'enqueue_sync_stylesheet' ] );
	}
} );

if ( ! class_exists( 'Codex_Elementor_Pro_Frontend_Preview_Manager' ) ) {
	class Codex_Elementor_Pro_Frontend_Preview_Manager {
		private $delegate;

		public function __construct( $delegate ) {
			$this->delegate = $delegate;
		}

		public function filter_query_control_args( $query_vars ) {
			if ( $this->should_skip_frontend_preview_query() ) {
				return $query_vars;
			}

			return $this->delegate->filter_query_control_args( $query_vars );
		}

		public function filter_post_terms_taxonomy_arg( $taxonomy_args ) {
			return $this->delegate->filter_post_terms_taxonomy_arg( $taxonomy_args );
		}

		public function switch_to_preview_query() {
			if ( $this->should_skip_frontend_preview_query() ) {
				return;
			}

			$this->delegate->switch_to_preview_query();
		}

		public function restore_current_query() {
			if ( $this->should_skip_frontend_preview_query() ) {
				return;
			}

			$this->delegate->restore_current_query();
		}

		private function should_skip_frontend_preview_query() {
			if ( is_admin() || wp_doing_ajax() || is_customize_preview() ) {
				return false;
			}

			if ( isset( $_GET['elementor-preview'], $_GET['preview'], $_GET['preview_id'], $_GET['theme_template_id'] ) ) {
				return false;
			}

			if ( ! class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
				return false;
			}

			return ! \ElementorPro\Modules\ThemeBuilder\Module::is_preview();
		}
	}
}

add_action( 'elementor_pro/init', function () {
	if ( ! class_exists( '\ElementorPro\Plugin' ) ) {
		return;
	}

	$pro = \ElementorPro\Plugin::instance();

	if ( ! $pro || ! $pro->modules_manager ) {
		return;
	}

	$theme_builder = $pro->modules_manager->get_modules( 'theme-builder' );

	if ( ! $theme_builder || ! method_exists( $theme_builder, 'get_preview_manager' ) || ! method_exists( $theme_builder, 'add_component' ) ) {
		return;
	}

	$preview_manager = $theme_builder->get_preview_manager();

	if ( ! $preview_manager || $preview_manager instanceof Codex_Elementor_Pro_Frontend_Preview_Manager ) {
		return;
	}

	remove_filter( 'elementor/query/get_query_args/current_query', [ $preview_manager, 'filter_query_control_args' ] );
	remove_filter( 'elementor/theme/posts_archive/query_posts/query_vars', [ $preview_manager, 'filter_query_control_args' ] );
	remove_filter( 'elementor_pro/dynamic_tags/post_terms/taxonomy_args', [ $preview_manager, 'filter_post_terms_taxonomy_arg' ] );
	remove_action( 'elementor/template-library/before_get_source_data', [ $preview_manager, 'switch_to_preview_query' ] );
	remove_action( 'elementor/template-library/after_get_source_data', [ $preview_manager, 'restore_current_query' ] );
	remove_action( 'elementor/dynamic_tags/before_render', [ $preview_manager, 'switch_to_preview_query' ] );
	remove_action( 'elementor/dynamic_tags/after_render', [ $preview_manager, 'restore_current_query' ] );

	$wrapped_preview_manager = new Codex_Elementor_Pro_Frontend_Preview_Manager( $preview_manager );
	$theme_builder->add_component( 'preview', $wrapped_preview_manager );

	add_filter( 'elementor/query/get_query_args/current_query', [ $wrapped_preview_manager, 'filter_query_control_args' ] );
	add_filter( 'elementor/theme/posts_archive/query_posts/query_vars', [ $wrapped_preview_manager, 'filter_query_control_args' ] );
	add_filter( 'elementor_pro/dynamic_tags/post_terms/taxonomy_args', [ $wrapped_preview_manager, 'filter_post_terms_taxonomy_arg' ] );
	add_action( 'elementor/template-library/before_get_source_data', [ $wrapped_preview_manager, 'switch_to_preview_query' ] );
	add_action( 'elementor/template-library/after_get_source_data', [ $wrapped_preview_manager, 'restore_current_query' ] );
	add_action( 'elementor/dynamic_tags/before_render', [ $wrapped_preview_manager, 'switch_to_preview_query' ] );
	add_action( 'elementor/dynamic_tags/after_render', [ $wrapped_preview_manager, 'restore_current_query' ] );
} );

add_action( 'init', function () {
	if ( is_admin() || wp_doing_ajax() || is_customize_preview() || is_preview() || ! codex_is_front_page_request() ) {
		return;
	}

	$ids = [
		3,
		18,
		19,
		20,
		141,
		1244,
		18210,
		24340,
		24371,
		24374,
		24423,
		24557,
		24559,
		24563,
		24695,
		25541,
		25986,
		30326,
		30737,
		33249,
		33641,
		35198,
		35669,
		37709,
		38528,
		38977,
		39936,
		40323,
		41157,
		41752,
		42188,
	];

	_prime_post_caches( $ids, false, true );
}, 20 );

add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || wp_doing_ajax() || is_customize_preview() || is_preview() || ! codex_is_front_page_request() ) {
		return;
	}

	if ( 'elementor_library' !== $query->get( 'post_type' ) ) {
		return;
	}

	$meta_query = $query->get( 'meta_query' );
	$has_template_type_filter = false;

	if ( is_array( $meta_query ) ) {
		foreach ( $meta_query as $condition ) {
			if ( is_array( $condition ) && ( $condition['key'] ?? '' ) === '_elementor_template_type' ) {
				$has_template_type_filter = true;
				break;
			}
		}
	}

	if ( $has_template_type_filter ) {
		$query->set( 'no_found_rows', true );
	}
}, 9 );

function codex_is_front_page_request() {
	$uri = $_SERVER['REQUEST_URI'] ?? '';
	$path = parse_url( $uri, PHP_URL_PATH );

	if ( ! is_string( $path ) ) {
		return false;
	}

	$path = rtrim( $path, '/' ) . '/';

	return '/lastrahbar/' === $path || '/' === $path;
}

add_shortcode( 'codex_header_promo', function () {
	$url = 'https://rahbarhesab.com/product/its-course/';

	return sprintf(
		'<div class="codex-header-promo" dir="rtl"><span class="codex-header-promo__text">%1$s</span><a class="codex-header-promo__button" href="%2$s">%3$s</a></div>',
		esc_html__( 'آموزش صفر تا صد مالیات با 40% تخفیف', 'codex-performance' ),
		esc_url( $url ),
		esc_html__( 'ثبت نام', 'codex-performance' )
	);
} );

// ─────────────────────────────────────────────────────────
// Rank Math 404 Log Auto-Cleanup (7-day retention)
// ─────────────────────────────────────────────────────────
// Prevents unbounded growth of the rank_math_404_logs table.
// Cleans up logs older than 7 days once daily.
add_action( 'codex_rankmath_cleanup_404', function () {
	global $wpdb;

	$log_table = $wpdb->prefix . 'rank_math_404_logs';
	$exists    = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $log_table ) );

	if ( ! $exists ) {
		return;
	}

	$retention_days = 7;
	$deleted        = $wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$log_table} WHERE accessed < DATE_SUB( NOW(), INTERVAL %d DAY )",
			$retention_days
		)
	);

	if ( $deleted && $deleted > 0 ) {
		// Also clean up trashed redirections older than 30 days
		$redir_table = $wpdb->prefix . 'rank_math_redirections';
		$redir_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $redir_table ) );
		if ( $redir_exists ) {
		$wpdb->query(
			"DELETE FROM {$redir_table} WHERE status = 'trashed' AND updated < DATE_SUB( NOW(), INTERVAL 30 DAY )"
		);
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( sprintf(
				'[codex-performance] Rank Math 404 cleanup: deleted %d log(s)',
				$deleted
			) );
		}
	}
} );

// Schedule the cleanup if not already scheduled.
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'codex_rankmath_cleanup_404' ) ) {
		wp_schedule_event( time(), 'daily', 'codex_rankmath_cleanup_404' );
	}
} );

// ─────────────────────────────────────────────────────────
// Header Promo Shortcode
// ─────────────────────────────────────────────────────────

add_action( 'wp_head', function () {
	?>
	<style id="codex-header-promo-css">
		.codex-header-promo {
			align-items: center;
			color: #f9f9f9;
			display: flex;
			font-family: inherit;
			font-size: 18px;
			gap: 10px;
			justify-content: center;
			line-height: 1.8;
			text-align: center;
		}

		.codex-header-promo__text {
			display: inline-block;
		}

		.codex-header-promo__button {
			background: #fff;
			border-radius: 10px;
			color: #643abc;
			display: inline-flex;
			font-size: 14px;
			line-height: 1.4;
			padding: 8px 10px;
			text-decoration: none;
			white-space: nowrap;
		}

		@media (max-width: 767px) {
			.codex-header-promo {
				font-size: 13px;
				gap: 8px;
			}

			.codex-header-promo__button {
				font-size: 13px;
			}
		}
	</style>
	<?php
}, 20 );
