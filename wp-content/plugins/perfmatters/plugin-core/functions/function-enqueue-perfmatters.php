<?php

/**
 * Enqueue
 *
 * @package  Masoud darvishi (THEMEFOUR.COM)
 * @category Enqueue
 * @author   ThemeFour Team
 * @license  GPL-2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

function themefour_perfmatters_scripts_admin() {
	
	if ( is_rtl() ) {
    wp_enqueue_style( 'perfmatters-admin-rtl', TF_PFMTS_ASSETS.'css/perfmatters-admin.min.css', array(), '1.0', 'all' );
	}	
}

add_action( 'admin_enqueue_scripts', 'themefour_perfmatters_scripts_admin', 999999 );


function themefour_perfmatters_scripts_frontend() {
	
	if ( is_rtl() ) {
    wp_enqueue_style( 'perfmatters-frontend-rtl', TF_PFMTS_ASSETS.'css/perfmatters-frontend.min.css', array(), '1.0', 'all' );
	}	
}

add_action( 'wp_enqueue_scripts', 'themefour_perfmatters_scripts_frontend', 999999 );
