<?php

class WITIU_Where_Image_Used {

    protected $loader;
    protected $plugin_name;
    protected $version;

    public function __construct() {
        $this->version = WITIU_WHERE_IMAGE_USED_VERSION;
        $this->plugin_name = 'where-image-used';

        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    private function load_dependencies() {
        // Load required files here
        require_once WITIU_WHERE_IMAGE_USED_PLUGIN_DIR . 'includes/class-where-image-used-loader.php';
        require_once WITIU_WHERE_IMAGE_USED_PLUGIN_DIR . 'admin/class-where-image-used-admin.php';
        require_once WITIU_WHERE_IMAGE_USED_PLUGIN_DIR . 'public/class-where-image-used-public.php';

        $this->loader = new WITIU_Where_Image_Used_Loader();
    }

    private function define_admin_hooks() {
        $plugin_admin = new WITIU_Where_Image_Used_Admin($this->get_plugin_name(), $this->get_version());
        
        // Register AJAX handlers
        $this->loader->add_action('admin_init', $plugin_admin, 'register_ajax_handlers');
        
        // Enqueue admin scripts and styles
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        
        // Add custom filter for media modal
        $this->loader->add_filter('media_view_settings', $plugin_admin, 'add_media_view_settings');
        
        // Add attachment details template
        $this->loader->add_action('admin_footer', $plugin_admin, 'add_attachment_details_template');
    }

    private function define_public_hooks() {
        $plugin_public = new WITIU_Where_Image_Used_Public($this->get_plugin_name(), $this->get_version());

        // Add public hooks here
    }

    public function run() {
        $this->loader->run();
    }

    public function get_plugin_name() {
        return $this->plugin_name;
    }

    public function get_version() {
        return $this->version;
    }
} 