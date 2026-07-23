<?php
/**
 * Login Page Template
 *
 * This template can be overridden by copying it to: yourtheme/loginx/login.php
 *
 * In LoginX, we always try to check the compatibility of the templates.
 * By checking the version of this template, LoginX can find out if it is compatible with the latest changes.
 * So please do not delete the version.
 *
 * @see     https://loginx.ir/docs/templates/
 * @package LoginX\Templates
 * @version 1.0
 */

use LoginX\Plugin\Functions;
use LoginX\Plugin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$viewport_content = apply_filters( 'loginx_viewport_content', 'width=device-width, initial-scale=1' );
$site_name = get_bloginfo( 'name' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo( 'charset' ); ?>">
        <meta name="viewport" content="<?php echo esc_attr( $viewport_content ); ?>">
        <link rel="profile" href="https://gmpg.org/xfn/11">
        <?php wp_head(); ?>
    </head>
    <body <?php body_class( 'loginx-page' ); ?>>
        <?php wp_body_open(); ?>
        <div class="loginx-template loginx-flex-c loginx-flex-center">
            <div class="loginx-template-header loginx-flex-r loginx-flex-center">
                <a href="<?php echo home_url(); ?>" title="<?php echo esc_attr( $site_name  ); ?>" class="loginx-flex-r loginx-flex-center">
                    <?php if( Settings::is( 'logo' ) ) { ?>
                        <img src="<?php echo Settings::get( 'logo' ); ?>" alt="<?php echo esc_attr( $site_name  ); ?>">
                    <?php } else { ?>
                        <span><?php echo esc_html( $site_name ); ?></span>
                    <?php } ?>
                </a>
            </div>
            <div class="loginx-template-box loginx-flex-c" id="loginx-root" data-redirect-to="<?php echo Functions::get_redirect_to_url(); ?>" data-default-step="<?php echo Functions::get_default_step(); ?>">
                <?php 
                    /*
                        Upon page initialization, an asynchronous HTTP request (AJAX) is
                         executed to populate this element with the login form.
                        This element must be available through the "#loginx-root" selector
                    */
                ?>
            </div>
        </div>
        <?php wp_footer(); ?>
    </body>
</html>