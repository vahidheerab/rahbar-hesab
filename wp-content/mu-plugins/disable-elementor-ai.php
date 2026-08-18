<?php
/**
 * Plugin Name: Disable Elementor AI
 * Description: Forces the Elementor AI module off and short-circuits its external API calls, so the site never blocks on outbound AI requests (prevents 60s timeouts in local/offline environments). Remove this file to re-enable Elementor AI.
 * Version:     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1) Force the per-user "Elementor AI" preference to off for every logged-in user.
//    Elementor stores this option as '0'/'1' and Elementor\Modules\Ai\Module::is_ai_enabled()
//    reads it; when false the module short-circuits (no AJAX handlers, no connect
//    app, no external requests). We must return the string '0' -- returning a bare
//    `false` would be treated as "option not set" by get_user_option_with_default()
//    and fall back to enabled.
add_filter( 'get_user_option_elementor_enable_ai', function () {
	return '0';
} );

// 2) Belt & suspenders: fail instantly on any HTTP request to Elementor AI /
//    Site Planner endpoints instead of hanging 60-100s on a dead connection.
//    This also covers code paths that call the AI API outside the module.
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	if ( is_string( $url ) && preg_match( '#my\.elementor\.com/api/v2/ai/|planner\.elementor\.com#i', $url ) ) {
		return new WP_Error(
			'elementor_ai_disabled',
			'Elementor AI is disabled on this site.'
		);
	}

	return $pre;
}, 10, 3 );
