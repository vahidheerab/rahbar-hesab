<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   پست تایپ تالار فقط با برچسب
 */
function hamid_register_qa_post_type() {
    $labels = array(
        'name' => 'کافه سوال رهبر حساب',
        'singular_name' => 'پرسش',
        'menu_name' => 'تالار گفتمان',
        'name_admin_bar' => 'پرسش جدید',
        'add_new' => 'افزودن پرسش',
        'add_new_item' => 'افزودن پرسش جدید',
        'new_item' => 'پرسش جدید',
        'edit_item' => 'ویرایش پرسش',
        'view_item' => 'مشاهده پرسش',
        'all_items' => 'همه پرسش‌ها',
        'search_items' => 'جستجوی پرسش‌ها',
        'not_found' => 'چیزی پیدا نشد.',
        'not_found_in_trash' => 'در زباله‌دان چیزی نیست.',
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-editor-help',
        'rewrite' => array('slug' => 'questions'),
        'supports' => array('title', 'editor', 'author', 'thumbnail', 'comments'),
        'taxonomies' => array('post_tag'), // فقط برچسب
        'show_in_rest' => true,
    );

    register_post_type('qa', $args);
}
add_action('init', 'hamid_register_qa_post_type');

/**
 * متاباکس جواب پست تایپ تالار
 * شورت کد: [qa_answer]
 */
add_action('add_meta_boxes', 'hamid_add_answer_metabox');
function hamid_add_answer_metabox() {
    add_meta_box(
        'qa_answer_metabox',
        'جواب پرسش‌ها',
        'hamid_render_answer_metabox',
        'qa',       // پست تایپ هدف
        'normal',
        'high'
    );
}

function hamid_render_answer_metabox($post) {
    $answer = get_post_meta($post->ID, '_qa_answer', true);
    wp_nonce_field('hamid_save_answer_metabox', 'hamid_answer_nonce');

    wp_editor(
        $answer, // مقدار ذخیره‌شده قبلی
        'qa_answer_editor',
        [
            'textarea_name' => 'qa_answer',
            'media_buttons' => true,
            'textarea_rows' => 10,
            'tinymce' => true
        ]
    );
}

add_action('save_post_qa', 'hamid_save_answer_metabox');
function hamid_save_answer_metabox($post_id) {
    // امنیت
    if (!isset($_POST['hamid_answer_nonce']) || !wp_verify_nonce($_POST['hamid_answer_nonce'], 'hamid_save_answer_metabox')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;
    if (!current_user_can('edit_post', $post_id)) return;

    if (isset($_POST['qa_answer'])) {
        // اینجا می‌تونی wp_kses_post نگه داری یا خام ذخیره کنی
        update_post_meta($post_id, '_qa_answer', wp_kses_post(wp_unslash($_POST['qa_answer'])));
    }
}

add_shortcode('qa_answer', function($atts = []) {
    if (!is_singular('qa')) return '';
    global $post;
    $content = get_post_meta($post->ID, '_qa_answer', true);
    return wpautop(wp_kses_post($content));
});
