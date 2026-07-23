<?php
/**
 * Popup Template
 *
 * This template can be overridden by copying it to: yourtheme/loginx/popup.php
 *
 * In LoginX, we always try to check the compatibility of the templates.
 * By checking the version of this template, LoginX can find out if it is compatible with the latest changes.
 * So please do not delete the version.
 *
 * @see     https://loginx.ir/docs/templates/
 * @package LoginX\Templates
 * @version 1.0
 */

use LoginX\Plugin\Settings;

/** @var string $content Popup Content for display */

if ( ! defined( 'ABSPATH' ) || empty( $content ) ) {
	exit; // Exit if accessed directly.
}

if( Settings::is( 'popup_close_display', 'left' ) || Settings::is( 'popup_close_display', 'right' ) ) {
    $content = sprintf(
        '<div id="loginx-popup-close-button" class="loginx-popup-close align-%s loginx-flex loginx-flex-center">
            <span>%s</span>
            <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px" viewBox="0 0 20 20"><path fill="currentColor" d="M10.707 10.5l5.646-5.646c0.195-0.195 0.195-0.512 0-0.707s-0.512-0.195-0.707 0l-5.646 5.646-5.646-5.646c-0.195-0.195-0.512-0.195-0.707 0s-0.195 0.512 0 0.707l5.646 5.646-5.646 5.646c-0.195 0.195-0.195 0.512 0 0.707 0.098 0.098 0.226 0.146 0.354 0.146s0.256-0.049 0.354-0.146l5.646-5.646 5.646 5.646c0.098 0.098 0.226 0.146 0.354 0.146s0.256-0.049 0.354-0.146c0.195-0.195 0.195-0.512 0-0.707l-5.646-5.646z"></path></svg>
        </div> %s',
        Settings::get( 'popup_close_display' ),
        esc_html__( 'بستن', 'loginx' ),
        $content
    );
}

printf(
    '<div id="loginx-popup" class="loginx-flex-c loginx-flex-icenter %s background-%s">
        <div id="loginx-popup-box" class="loginx-flex-c" style="max-width: %s; border-radius: %s;">
            %s
        </div>
    </div>',
    Settings::is( 'popup_background_blur' ) ? 'is-blur' : '',
    Settings::get( 'popup_background' ),
    Settings::get( 'popup_max_width' ) . 'px',
    Settings::get( 'popup_radius' ) . 'px',
    $content
);