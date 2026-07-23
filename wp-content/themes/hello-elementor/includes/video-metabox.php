<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 *   ویدیو نمایش متاباکس در محصول و پست تایپ
* شورت کد   [reza_video_player]
 */

add_action('add_meta_boxes', 'reza_add_video_metabox');
function reza_add_video_metabox() {
    $post_types = ['product', 'qa'];

    foreach ($post_types as $type) {
        add_meta_box(
            'reza_video_metabox',
            '🎬 ویدیو هاست دانلود + تصویر کاور',
            'reza_video_metabox_callback',
            $type,
            'normal',
            'high'
        );
    }
}

function reza_video_metabox_callback($post) {
    wp_nonce_field('reza_video_meta_nonce', 'reza_video_meta_nonce_field');

    $video_url = get_post_meta($post->ID, 'reza_video_url', true);
    $poster_url = get_post_meta($post->ID, 'reza_video_poster', true);
    ?>
    <p>
        <label for="reza_video_url">🔗 لینک ویدیو:</label><br>
        <input type="url" name="reza_video_url" id="reza_video_url" value="<?php echo esc_attr($video_url); ?>" style="width:100%;" placeholder="https://example.com/video.mp4">
    </p>
    <p>
        <label for="reza_video_poster">🖼️ لینک تصویر کاور:</label><br>
        <input type="url" name="reza_video_poster" id="reza_video_poster" value="<?php echo esc_attr($poster_url); ?>" style="width:100%;" placeholder="https://example.com/poster.jpg">
    </p>
    <?php
}

add_action('save_post_product', 'reza_save_video_meta_product');
function reza_save_video_meta_product($post_id) {
    reza_save_video_meta($post_id);
}

add_action('save_post_qa', 'reza_save_video_meta_qa');
function reza_save_video_meta_qa($post_id) {
    reza_save_video_meta($post_id);
}

function reza_save_video_meta($post_id) {
   
    if (!isset($_POST['reza_video_meta_nonce_field']) || 
        !wp_verify_nonce($_POST['reza_video_meta_nonce_field'], 'reza_video_meta_nonce')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (isset($_POST['reza_video_url']) && !empty($_POST['reza_video_url'])) {
        update_post_meta($post_id, 'reza_video_url', esc_url_raw(wp_unslash($_POST['reza_video_url'])));
    } else {
        delete_post_meta($post_id, 'reza_video_url');
    }

    if (isset($_POST['reza_video_poster']) && !empty($_POST['reza_video_poster'])) {
        update_post_meta($post_id, 'reza_video_poster', esc_url_raw(wp_unslash($_POST['reza_video_poster'])));
    } else {
        delete_post_meta($post_id, 'reza_video_poster');
    }
}

add_shortcode('reza_video_player', 'reza_video_player_shortcode');
function reza_video_player_shortcode($atts) {
   
    if (!is_singular(['product', 'qa'])) {
        return '';
    }

    $post_id = get_the_ID();
    if (!$post_id) {
        return '';
    }

    $video_url = get_post_meta($post_id, 'reza_video_url', true);

    if (empty($video_url)) {
        return '';
    }

    $poster_url = get_post_meta($post_id, 'reza_video_poster', true);

    return wp_video_shortcode([
        'src'    => esc_url($video_url),
        'poster' => !empty($poster_url) ? esc_url($poster_url) : '',
        'width'  => 720,
        'height' => 400,
    ]);
}
