<?php

class WITIU_Where_Image_Used_Admin {

    private $plugin_name;
    private $version;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name,
            WITIU_WHERE_IMAGE_USED_PLUGIN_URL . 'admin/css/where-image-used-admin.css',
            array(),
            $this->version,
            'all'
        );
    }

    public function enqueue_scripts() {
        // Always enqueue on admin pages
        wp_enqueue_media();
        
        wp_enqueue_script(
            $this->plugin_name,
            WITIU_WHERE_IMAGE_USED_PLUGIN_URL . 'admin/js/where-image-used-admin.js',
            array('jquery', 'media-views'),
            $this->version,
            false
        );
        
        // Localize the script with new data
        wp_localize_script(
            $this->plugin_name,
            'WITIU_where_image_used_vars',
            array(
                'nonce' => wp_create_nonce('where_image_used_nonce'),
                'ajaxurl' => admin_url('admin-ajax.php'),
                'plugin_url' => WITIU_WHERE_IMAGE_USED_PLUGIN_URL
            )
        );
    }
    
    /**
     * Register AJAX handlers
     */
    public function register_ajax_handlers() {
        add_action('wp_ajax_where_image_used_get_usage', array($this, 'ajax_get_image_usage'));
    }
    
    /**
     * AJAX handler to get image usage data
     */
    public function ajax_get_image_usage() {
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'where_image_used_nonce')) {
            wp_send_json_error('Invalid nonce');
        }

        // Check for user permissions
        if (!current_user_can('upload_files')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        // Check if attachment ID is provided
        if (!isset($_POST['attachment_id']) || !is_numeric($_POST['attachment_id'])) {
            wp_send_json_error('Invalid attachment ID');
        }
        
        $attachment_id = absint($_POST['attachment_id']);
        if (!$attachment_id || !get_post($attachment_id)) {
            wp_send_json_error('Invalid attachment');
        }
        
        // Get image usage data
        $usage_data = $this->get_image_usage_data($attachment_id);
        
        wp_send_json_success($usage_data);
    }
    
    /**
     * Get image usage data for a specific attachment
     */
    private function get_image_usage_data($attachment_id) {
        global $wpdb;
        
        // Get the attachment URL and metadata
        $attachment_url = wp_get_attachment_url($attachment_id);
        if (!$attachment_url) {
            error_log('Where is this Image Used Plugin: Failed to get attachment URL for ID ' . $attachment_id);
            return array();
        }
        
        // Get all image sizes
        $image_sizes = wp_get_attachment_metadata($attachment_id);
        $image_urls = array($attachment_url);
        
        // Add URLs for all registered image sizes
        if (!empty($image_sizes['sizes'])) {
            $upload_dir = wp_upload_dir();
            $file_info = pathinfo($attachment_url);
            foreach ($image_sizes['sizes'] as $size => $size_info) {
                $image_urls[] = $file_info['dirname'] . '/' . $size_info['file'];
            }
        }
        
        $usage_data = array();
        
        // Helper function to get post type label
        $get_post_type_label = function($post_type) {
            $post_type_obj = get_post_type_object($post_type);
            return $post_type_obj ? $post_type_obj->labels->singular_name : $post_type;
        };
        
        // Helper function to add usage type
        $add_usage_type = function(&$types, $type) {
            if (!in_array($type, $types)) {
                $types[] = $type;
            }
        };
        
        // Initialize usage tracking array
        $post_usages = array();
        
        // Search for image usage in post content using various URL patterns
        foreach ($image_urls as $url) {
            // Search for the full URL
            $query = $wpdb->prepare(
                "SELECT DISTINCT ID, post_title, post_type 
                FROM {$wpdb->posts} 
                WHERE (post_content LIKE %s OR post_content LIKE %s)
                AND post_status = 'publish'",
                '%' . $wpdb->esc_like($url) . '%',
                '%' . $wpdb->esc_like(str_replace(home_url(), '', $url)) . '%'
            );
            
            $posts_with_image = $wpdb->get_results($query);
            if ($wpdb->last_error) {
                error_log('Where is this Image Used Plugin Database Error: ' . $wpdb->last_error);
                return array();
            }
            
            foreach ($posts_with_image as $post) {
                if (!isset($post_usages[$post->ID])) {
                    $post_usages[$post->ID] = array(
                        'post' => $post,
                        'types' => array(),
                        'acf_fields' => array()
                    );
                }
                $add_usage_type($post_usages[$post->ID]['types'], 'Content');
            }
        }
        
        // Check for featured images
        $posts_with_featured_image = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_title, p.post_type 
                FROM {$wpdb->posts} p
                JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE pm.meta_key = '_thumbnail_id' 
                AND pm.meta_value = %d
                AND p.post_status = 'publish'",
                $attachment_id
            )
        );
        
        foreach ($posts_with_featured_image as $post) {
            if (!isset($post_usages[$post->ID])) {
                $post_usages[$post->ID] = array(
                    'post' => $post,
                    'types' => array(),
                    'acf_fields' => array()
                );
            }
            $add_usage_type($post_usages[$post->ID]['types'], 'Featured Image');
        }
        
        // Check for ACF image fields
        $posts_with_acf_image = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_title, p.post_type, pm.meta_key
                FROM {$wpdb->posts} p
                JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE pm.meta_value = %d
                AND p.post_status = 'publish'
                AND pm.meta_key != '_thumbnail_id'",  // Exclude featured images
                $attachment_id
            )
        );
        
        foreach ($posts_with_acf_image as $post) {
            if (!isset($post_usages[$post->ID])) {
                $post_usages[$post->ID] = array(
                    'post' => $post,
                    'types' => array(),
                    'acf_fields' => array()
                );
            }
            
            // Get the field label if possible
            $field_label = $post->meta_key;
            if (function_exists('get_field_object')) {
                $field_object = get_field_object($post->meta_key, $post->ID);
                if ($field_object && isset($field_object['label'])) {
                    $field_label = $field_object['label'];
                }
            }
            
            $add_usage_type($post_usages[$post->ID]['types'], 'ACF');
            $post_usages[$post->ID]['acf_fields'][] = $field_label;
        }
        
        // Check for ACF image arrays (when image is stored as an array)
        $posts_with_acf_image_array = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_title, p.post_type, pm.meta_key
                FROM {$wpdb->posts} p
                JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE pm.meta_value LIKE %s
                AND p.post_status = 'publish'
                AND pm.meta_key != '_thumbnail_id'",  // Exclude featured images
                '%"ID";i:' . $attachment_id . ';%'
            )
        );
        
        foreach ($posts_with_acf_image_array as $post) {
            if (!isset($post_usages[$post->ID])) {
                $post_usages[$post->ID] = array(
                    'post' => $post,
                    'types' => array(),
                    'acf_fields' => array()
                );
            }
            
            // Get the field label if possible
            $field_label = $post->meta_key;
            if (function_exists('get_field_object')) {
                $field_object = get_field_object($post->meta_key, $post->ID);
                if ($field_object && isset($field_object['label'])) {
                    $field_label = $field_object['label'];
                }
            }
            
            $add_usage_type($post_usages[$post->ID]['types'], 'ACF');
            $post_usages[$post->ID]['acf_fields'][] = $field_label;
        }
        
        // Check for image usage in other post meta (for custom fields, etc.)
        $posts_with_meta_image = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_title, p.post_type, pm.meta_key
                FROM {$wpdb->posts} p
                JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE pm.meta_value LIKE %s
                AND p.post_status = 'publish'
                AND pm.meta_key NOT LIKE %s",  // Exclude ACF and WordPress internal meta
                '%' . $wpdb->esc_like($attachment_url) . '%',
                '\_%'
            )
        );
        
        foreach ($posts_with_meta_image as $post) {
            if (!isset($post_usages[$post->ID])) {
                $post_usages[$post->ID] = array(
                    'post' => $post,
                    'types' => array(),
                    'acf_fields' => array()
                );
            }
            $add_usage_type($post_usages[$post->ID]['types'], 'Meta: ' . $post->meta_key);
        }
        
        // Convert the usage data into the final format
        foreach ($post_usages as $post_id => $usage) {
            $post = $usage['post'];
            $post_type_label = strtolower($get_post_type_label($post->post_type));
            $edit_url = get_edit_post_link($post->ID, 'raw');
            $view_url = get_permalink($post->ID);
            
            // Build the usage type string
            $type_parts = array();
            foreach ($usage['types'] as $type) {
                if ($type === 'ACF' && !empty($usage['acf_fields'])) {
                    $type_parts[] = implode(', ', array_unique($usage['acf_fields']));
                } else {
                    $type_parts[] = $type;
                }
            }
            
            $usage_data[] = array(
                'id' => $post->ID,
                'title' => sprintf(
                    '<span class="page-title">%s</span>',
                    esc_html($post->post_title)
                ),
                'type' => sprintf(
                    '<a href="%s" target="_blank">view %s</a>&nbsp;&nbsp;<a href="%s" target="_blank">edit %s</a> (image&nbsp;used&nbsp;in:&nbsp;%s)',
                    esc_url($view_url),
                    esc_html($post_type_label),
                    esc_url($edit_url),
                    esc_html($post_type_label),
                    esc_html(implode(', ', $type_parts))
                ),
            );
        }

        // Check if the image is used as the site icon (favicon), defined in Admin > Settings > General > Site Icon
        $site_icon_id = get_option('site_icon');
        if ($site_icon_id == $attachment_id) {
            $usage_data[] = array(
                'id' => 0,
                'title' => '<strong>Site Icon</strong>',
                'type' => '<a href="/options-general.php" target="_blank">edit</a> (defined in Admin > Settings > General > Site Icon)',
            );
        }
        
        return array_values($usage_data);
    }
    
    /**
     * Add custom settings to the media view
     */
    public function add_media_view_settings($settings) {
        // Add our custom data to the media view settings
        $settings['whereImageUsed'] = array(
            'enabled' => true,
            'nonce' => wp_create_nonce('where_image_used_nonce')
        );
        
        return $settings;
    }
    
    /**
     * Add our custom section to the attachment details template
     */
    public function add_attachment_details_template() {
        // Add our custom section to the attachment details template
        add_action('print_media_templates', function() {
            ?>
            <script type="text/html" id="tmpl-where-image-used-section">
                <div class="where-image-used-section">
                    <h3>Where is it used</h3>
                    <div class="where-image-used-content">Loading...</div>
                </div>
            </script>
            <?php
        });
    }
} 