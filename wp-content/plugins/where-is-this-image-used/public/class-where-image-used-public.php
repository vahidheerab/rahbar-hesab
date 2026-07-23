<?php

class WITIU_Where_Image_Used_Public {

    private $plugin_name;
    private $version;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name,
            WITIU_WHERE_IMAGE_USED_PLUGIN_URL . 'public/css/where-image-used-public.css',
            array(),
            $this->version,
            'all'
        );
    }

    public function enqueue_scripts() {
        wp_enqueue_script(
            $this->plugin_name,
            WITIU_WHERE_IMAGE_USED_PLUGIN_URL . 'public/js/where-image-used-public.js',
            array('jquery'),
            $this->version,
            false
        );
    }

    /**
     * Track image usage in content
     */
    public function track_image_usage($content) {
        // This function will be implemented to track image usage in content
        return $content;
    }

    /**
     * Get image usage data
     */
    public function get_image_usage($image_id) {
        // This function will be implemented to retrieve image usage data
        return array();
    }
} 