<?php

/**
 * Plugin Row Meta / Hooks
 *
 * @package  Masoud darvishi (THEMEFOUR.COM)
 * @category Enqueue
 * @author   ThemeFour Team
 * @license  GPL-2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter( 'plugin_row_meta', 'themefour_meta_row_perfmatters', 10, 2 );
  function themefour_meta_row_perfmatters( $links, $file ) {    
    if ( $file === 'perfmatters/perfmatters.php' ) {
		if (get_locale() == 'fa_IR'){
		$links[] = '<a href="https://themefour.com/" target="_blank" title="themefour.com"><strong>نگارش تم فور</strong></a>';
		}else{
		$links[] = '<a href="https://themefour.com/" target="_blank" title="themefour.com"><strong>themefour</strong></a>';
		}
        return array_merge( $links );
    }
    return (array) $links;
}


define('PERFMATTERS_LICENSE_KEY', 'B5E0B5F8DD8689E6ACA49DD6E6E1A930');

add_filter('pre_http_request', function($pre, $parsed_args, $url) {
    if(strpos($url, 'perfmatters.io') !== false && isset($parsed_args['body']) && isset($parsed_args['body']['edd_action'])) {
        $response = array(
            'headers' => array(),
            'body' => json_encode(array(
                'license' => 'valid',
                'item_name' => PERFMATTERS_ITEM_NAME,
                'expires' => 'lifetime',
                'payment_id' => '12345',
                'customer_name' => 'Null',
                'customer_email' => 'noreply@gmail.com',
                'license_limit' => '100',
                'site_count' => 9,
                'activations_left' => '91'
            )),
            'response' => array(
                'code' => 200,
                'message' => 'OK'
            ),
            'cookies' => array(),
            'filename' => null
        );
        return $response;
    }
    return $pre;
}, 10, 3);

update_option('perfmatters_edd_license_status', 'valid', false);
if(is_multisite()) {
    update_site_option('perfmatters_edd_license_status', 'valid');
}