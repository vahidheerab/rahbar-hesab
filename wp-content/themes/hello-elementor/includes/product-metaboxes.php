<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * به محصولات ووکامرس افزودن متاباکس
 کلید = ha_list
 */


add_action('add_meta_boxes', 'add_ha_list_metabox');
function add_ha_list_metabox() {
    add_meta_box(
        'ha_list_metabox',
        'سرفصل‌های دوره',
        'render_ha_list_metabox',
        'product',
        'normal',
        'high'
    );
}

function render_ha_list_metabox($post) {
   
    wp_nonce_field('ha_list_metabox_save', 'ha_list_metabox_nonce');
    
    $value = get_post_meta($post->ID, 'ha_list', true);

    wp_editor($value, 'ha_list_editor', array(
        'textarea_name' => 'ha_list_editor',
        'textarea_rows' => 10,
        'media_buttons' => true,
        'teeny'         => false,
        'tinymce'       => true
    ));
}

add_action('save_post_product', 'save_ha_list_metabox', 10, 2);
function save_ha_list_metabox($post_id, $post) {
    if (!isset($_POST['ha_list_metabox_nonce']) || 
        !wp_verify_nonce($_POST['ha_list_metabox_nonce'], 'ha_list_metabox_save')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if ('product' !== $post->post_type) {
        return;
    }

    if (isset($_POST['ha_list_editor'])) {
        $content = wp_kses_post(wp_unslash($_POST['ha_list_editor']));
        if (!empty($content)) {
            update_post_meta($post_id, 'ha_list', $content);
        } else {
            delete_post_meta($post_id, 'ha_list');
        }
    } else {
        delete_post_meta($post_id, 'ha_list');
    }
}

add_shortcode('ha_list', 'ha_list_shortcode_handler');
function ha_list_shortcode_handler($atts) {

    if (!is_singular('product')) {
        return '';
    }

    global $post;

    static $is_rendering = false;
    if ($is_rendering) {
        return '';
    }
    
    $is_rendering = true;

    $raw_content = get_post_meta($post->ID, 'ha_list', true);
    if (empty($raw_content)) {
        $is_rendering = false;
        return '';
    }

    $content = wptexturize($raw_content);
    $content = wpautop($content);
    $content = shortcode_unautop($content);
    $content = wp_filter_content_tags($content);
    $content = do_shortcode($content);
    $content = convert_smilies($content);
    $is_rendering = false;  
    return $content;
}

/**
 * پایان متاباکس

 */


/**
 * افزودن متاباکس مدت زمان ویدیو 
 * کلید: time_video
 */

add_action('add_meta_boxes', 'add_time_video_metabox');
function add_time_video_metabox() {
    add_meta_box(
        'time_video_metabox',
        'مدت زمان ویدیو (ساعت)',
        'render_time_video_metabox',
        'product',
        'side',
        'default'
    );
}

function render_time_video_metabox($post) {
    wp_nonce_field('time_video_metabox_action', 'time_video_metabox_nonce');
    
    $value = get_post_meta($post->ID, 'time_video', true);
    echo '<label for="time_video">مثلاً: ۹۰</label>';
    echo '<input type="number" id="time_video" name="time_video" value="' . esc_attr($value) . '" style="width:100%;" min="0" step="0.5" />';
}

add_action('save_post_product', 'save_time_video_metabox');
function save_time_video_metabox($post_id) {
    if (!isset($_POST['time_video_metabox_nonce']) || 
        !wp_verify_nonce($_POST['time_video_metabox_nonce'], 'time_video_metabox_action')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_product', $post_id)) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (isset($_POST['time_video'])) {
        $value = max(0, (float) wp_unslash($_POST['time_video']));
        update_post_meta($post_id, 'time_video', $value);
    } else {
        delete_post_meta($post_id, 'time_video');
    }
}

/**
 * متاباکس تعداد جلسات  
 * کلید: jalasat
 */
add_action('add_meta_boxes', 'add_jalasat_metabox');
function add_jalasat_metabox() {
    add_meta_box(
        'jalasat_metabox',
        'تعداد جلسات دوره',
        'render_jalasat_metabox',
        'product',
        'side',
        'default'
    );
}

function render_jalasat_metabox($post) {
    wp_nonce_field('jalasat_metabox_action', 'jalasat_metabox_nonce');
    
    $value = get_post_meta($post->ID, 'jalasat', true);
    echo '<label for="jalasat">مثلاً: ۸ جلسه</label>';
    echo '<input type="number" id="jalasat" name="jalasat" value="' . esc_attr($value) . '" style="width:100%;" min="0" step="1" />';
}

add_action('save_post_product', 'save_jalasat_metabox');
function save_jalasat_metabox($post_id) {
    if (!isset($_POST['jalasat_metabox_nonce']) || 
        !wp_verify_nonce($_POST['jalasat_metabox_nonce'], 'jalasat_metabox_action')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_product', $post_id)) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }


    if (isset($_POST['jalasat'])) {
        $value = absint(wp_unslash($_POST['jalasat']));
        update_post_meta($post_id, 'jalasat', $value);
    } else {
        delete_post_meta($post_id, 'jalasat');
    }
}


/**
 *   جلسات پایان متاباکس
 */
