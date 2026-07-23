<?php

/**
 * Enqueue
 *
 * @package  Masoud darvishi (THEMEFOUR.COM)
 * @category Enqueue
 * @author   ThemeFour Team
 * @license  GPL-2.0
 */

/* CSS/JS Backend */
function themefour_rank_math_pro_enqueue() {
	
	wp_enqueue_style( 'rankmath-pro-seo-pro-admin-rtl', TF_RANKMATH_ASSETS.'css/admin-rankmath-pro-seo-pro-rtl.min.css', array(), '1.0', 'all');
	}
	
add_action('admin_enqueue_scripts', 'themefour_rank_math_pro_enqueue', 999999999);

/* CSS/JS Wizard */
function themefour_rank_math_pro_wizard_enqueue() {
	
	if (isset($_GET['page']) && $_GET['page'] == 'rank-math-wizard' ) {
	wp_enqueue_style( 'rankmath-pro-seo-pro-wizard-rtl', TF_RANKMATH_ASSETS.'css/admin-rankmath-pro-seo-pro-wizard-rtl.min.css', array(), '1.0', 'all');
	}
	}
	
add_action('admin_init', 'themefour_rank_math_pro_wizard_enqueue', 20);