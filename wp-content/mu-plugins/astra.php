<?php
/**
 * Plugin Name: AbzarWP Astra Auto-Update Blocker
 * Description: Disables automatic updates for Astra theme.
 */

defined('ABSPATH') || exit; // Exit if accessed directly// Disable automatic updates for Astra theme
add_filter( 'site_transient_update_themes', function ( $value ) {
    $plugin = 'astra';

    if ( isset( $value->response[ $plugin ] ) ) {
        unset( $value->response[ $plugin ] );
    }

    return $value;
}, 99999999999 );
