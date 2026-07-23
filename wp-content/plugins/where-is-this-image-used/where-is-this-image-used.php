<?php
/**
 * Plugin Name: MediaMan - Where is this Image Used?
 * Plugin URI: 
 * Description: When choosing an image in the Media Library to insert into your page, in the image details panel on the right, you'll see a new heading -- "Where is it used."
 * Version: 1.0.2
 * Author: MediaMan Plugins
 * Author URI: 
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('WITIU_WHERE_IMAGE_USED_VERSION', '1.0.2');
define('WITIU_WHERE_IMAGE_USED_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WITIU_WHERE_IMAGE_USED_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once WITIU_WHERE_IMAGE_USED_PLUGIN_DIR . 'includes/class-where-image-used.php';

// Initialize the plugin
function witiu_run_where_image_used() {
    $plugin = new WITIU_Where_Image_Used();
    $plugin->run();
}
witiu_run_where_image_used(); 