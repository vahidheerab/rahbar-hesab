<?php

/**
 * Plugin Row Meta / Hooks
 *
 * @package  Masoud darvishi (THEMEFOUR.COM)
 * @category Enqueue
 * @author   ThemeFour Team
 * @license  GPL-2.0
 */


// menu
add_action( 'admin_menu', 'themefour_customize_rankmath_menu', 9999 );
function themefour_customize_rankmath_menu() {

	//
	$GLOBALS['submenu']['rank-math'][] = [
		'آموزش رنک مث <i class="dashicons dashicons-external" style="font-size:12px;vertical-align:-2px;"></i>',
		'manage_options',
		'https://themefour.com/rankmath-tutorial/',
	];
}


add_filter( 'rank_math/admin/sensitive_data_encryption', '__return_false' );

update_option( 'rank_math_connect_data', [
     'username'  => 'user420',
     'email'     => 'user420@gmail.com',
     'api_key'   => '*********',
     'plan'      => 'business',
     'connected' => true,
] );
update_option( 'rank_math_registration_skip', 1 );

add_action( 'init', function() {
     add_filter( 'pre_http_request', function( $pre, $parsed_args, $url ) {
          if ( strpos( $url, 'https://rankmath.com/wp-json/rankmath/v1/' ) !== false ) {
               $basename = basename( parse_url( $url, PHP_URL_PATH ) );
               if ( $basename == 'siteSettings' ) {
                    return [
                         'response' => [ 'code' => 200, 'message' => 'ОК' ],
                         'body'     => json_encode( [
                              'error' => '',
                              'plan'  => 'business',
                              'keywords' => get_option( 'rank_math_keyword_quota', [ 'available' => 10000, 'taken' => 0 ] ),
                              'analytics' => 'on',
                         ] ),
                     ];
               } elseif ( $basename == 'keywordsInfo' ) {
                    if ( isset( $parsed_args['body']['count'] ) ) {
                         return [
                              'response' => [ 'code' => 200, 'message' => 'ОК' ],
                              'body'     => json_encode( [ 'available' => 10000, 'taken' => $parsed_args['body']['count'] ] ),
                         ];
                    }

               } 
               return [ 'response' => [ 'code' => 200, 'message' => 'ОК' ] ];
          }
          return $pre;
     }, 10, 3 );
} );

