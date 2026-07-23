<?php

$rtlLicenseClassName = 'RTL_License_807903b6f1642f5f';
$rtlLicenseFilePath = __DIR__ . DIRECTORY_SEPARATOR . $rtlLicenseClassName . '.php';
$rtlLicenseFileHash = @sha1_file($rtlLicenseFilePath);

if ($rtlLicenseFileHash === 'be956c6ae41da41bea91743e59a3a6e1dfb559f4' && file_exists($rtlLicenseFilePath)) {
    require_once $rtlLicenseFilePath;

    if (class_exists($rtlLicenseClassName) && method_exists($rtlLicenseClassName, 'isActive')) {
        $rtlLicenseClass = new $rtlLicenseClassName();

        if ($rtlLicenseClass->{'isActive'}() === false) {
            $page = $_GET['page'] ?? null;
            if (($page == 'theme-options')) {
                wp_die(__('لایسنس قالب امپراطور فعال نیست! برای فعالسازی به سایت راست چین بروید و دامنه خود را برای قالب وارد نمایید', 'emperor'));
            }
        }
    }
}

if (!class_exists('ReduxFramework') && file_exists(dirname(__FILE__) . '/inc/plugins/ReduxFramework/ReduxCore/framework.php')) {
    require_once(dirname(__FILE__) . '/inc/plugins/ReduxFramework/ReduxCore/framework.php');
}

if (!function_exists('is_plugin_active')) {
    require_once(ABSPATH . '/wp-admin/includes/plugin.php');
}

remove_action('wp_head', 'wp_site_icon', 99);


define('HEROWP_THEMEDIR', get_theme_file_path() . '/');
define('HEROWP_THEMEURL', get_theme_file_uri() . '/');
define('HEROWP_THEMEASSETS', HEROWP_THEMEURL . 'assets/');
define('HEROWP_TD', 'emperor');
define('HEROWP_TS', microtime(true));

add_action('after_setup_theme', 'herowp_after_setup_theme');
add_action('init', 'herowp_init');
add_action('wp_enqueue_scripts', 'herowp_wp_enqueue_scripts');


if (!isset($content_width)) {
    $content_width = 1120;
}


require get_parent_theme_file_path('/inc/herowp_functions.php');
require get_parent_theme_file_path('/inc/herowp_actions.php');
require get_parent_theme_file_path('/inc/herowp_filters.php');
require get_parent_theme_file_path('/inc/herowp_shortcodes.php');
require get_parent_theme_file_path('/inc/herowp_custom_control.php');
require get_parent_theme_file_path('/inc/herowp_elementor.php');
require get_parent_theme_file_path('/inc/herowp_woocommerce.php');

require get_parent_theme_file_path('/inc/megamenu/megamenu.php');
require get_parent_theme_file_path('/inc/megamenu/mega_menu_custom_walker.php');


// Builders
require get_parent_theme_file_path('/inc/builder/header.php');
require get_parent_theme_file_path('/inc/builder/footer.php');
require get_parent_theme_file_path('/inc/builder/megamenu.php');


function emperor_theme_footer_extras()
{
    echo emperor_search_overlay();
    emperor_footer_extras();
}

add_action('wp_footer', 'emperor_theme_footer_extras', 10);

// Herowp Widgets
require get_parent_theme_file_path('/inc/widgets/contacts.php');
require get_parent_theme_file_path('/inc/widgets/class-emperor-teacher.php');

if (!isset($redux_demo) && file_exists(dirname(__FILE__) . '/inc/herowp_options.php')) {
    require_once(dirname(__FILE__) . '/inc/herowp_options.php');
}

// tgm plugin
require get_parent_theme_file_path('/inc/tgm/tgm-plugin-registration.php');

add_shortcode('my_products', 'herowp_user_products_bought');
function herowp_user_products_bought()
{

    global $product, $woocommerce, $woocommerce_loop;

    // GET USER
    $current_user = wp_get_current_user();

    // GET USER ORDERS (COMPLETED + PROCESSING)
    $customer_orders = get_posts(array(
        'numberposts' => -1,
        'meta_key' => '_customer_user',
        'meta_value' => $current_user->ID,
        'post_type' => wc_get_order_types(),
        'post_status' => array('wc-completed'),
    ));


    // LOOP THROUGH ORDERS AND GET PRODUCT IDS
    if (!$customer_orders) {
        return;
    }
    $product_ids = array();
    foreach ($customer_orders as $customer_order) {
        $order = new WC_Order($customer_order->ID);
        $items = $order->get_items();
        foreach ($items as $item) {
            $product_id = $item->get_product_id();
            $product_ids[] = $product_id;
        }
    }
    $product_ids = array_unique($product_ids);

    // QUERY PRODUCTS
    $args = array(
        'post_type' => 'product',
        'post__in' => $product_ids,
        'posts_per_page' => -1,
    );
    $loop = new WP_Query($args);

    // GENERATE WC LOOP
    ob_start();
    echo '<div class="products list-view courses-1-columns">';
    while ($loop->have_posts()) : $loop->the_post();
        wc_get_template_part('content-list', 'product');
    endwhile;
    echo '</div>';
    woocommerce_product_loop_end();
    woocommerce_reset_loop();
    wp_reset_postdata();


}

function add_class_value_in_any_lang($badge_code)
{
    switch ($badge_code) {
        case 'free':
            $result = 'رایگان';
            break;
            $result = '';
            break;
        case 'video':
            $result = 'ویدئو';
            break;
            $result = '';
            break;
        case 'exam':
            $result = 'آزمون';
            break;
            $result = '';
            break;
        case 'quiz':
            $result = 'کوئیز';
            break;
            $result = '';
            break;
        case 'lecture':
            $result = 'مقاله';
            break;
            $result = '';
            break;
        case 'practice':
            $result = 'تمرین';
            break;
            $result = '';
            break;
        case 'attachments':
            $result = 'فایل های ضمیمه';
            break;
            $result = '';
            break;
        case 'sound':
            $result = 'فایل صوتی';
            break;
            $result = '';
            break;
    }
    return $result;
}

function woo_mini_wallet_callback()
{
    if (!function_exists('woo_wallet') || !is_user_logged_in()) {
        return '';
    }
    ob_start();
    $title = __('Current wallet balance', 'woo-wallet');
    $mini_wallet = '<a class="woo-wallet-menu-contents" href="' . esc_url(wc_get_account_endpoint_url(get_option('woocommerce_woo_wallet_endpoint', 'woo-wallet'))) . '" title="' . $title . '">';
    $mini_wallet .= woo_wallet()->wallet->get_wallet_balance(get_current_user_id());
    $mini_wallet .= '</a>';
    echo $mini_wallet;
    return ob_get_clean();
}

add_shortcode('woo-mini-wallet', 'woo_mini_wallet_callback');


// notifications Custom Post Type
function Notifications()
{

    $labels = array(
        'name' => _x('اطلاعیه ها', 'Post Type General Name', 'Notifications'),
        'singular_name' => _x('اطلاعیه ها', 'Post Type Singular Name', 'Notifications'),
        'menu_name' => __('اطلاعیه ها', 'Notifications'),
        'name_admin_bar' => __('اطلاعیه ها', 'Notifications'),
        'archives' => __('Item Archives', 'Notifications'),
        'attributes' => __('Item Attributes', 'Notifications'),
        'parent_item_colon' => __('Parent Item:', 'Notifications'),
        'all_items' => __('همه اطلاعیه ها', 'Notifications'),
        'add_new_item' => __('افزودن اطلاعیه جدید', 'Notifications'),
        'add_new' => __('افزودن', 'Notifications'),
        'new_item' => __('آیتم جدید', 'Notifications'),
        'edit_item' => __('ویرایش', 'Notifications'),
        'update_item' => __('بروزرسانی', 'Notifications'),
        'view_item' => __('نمایش', 'Notifications'),
        'view_items' => __('View Items', 'Notifications'),
        'search_items' => __('Search Item', 'Notifications'),
        'not_found' => __('Not found', 'Notifications'),
        'not_found_in_trash' => __('Not found in Trash', 'Notifications'),
        'featured_image' => __('Featured Image', 'Notifications'),
        'set_featured_image' => __('Set featured image', 'Notifications'),
        'remove_featured_image' => __('Remove featured image', 'Notifications'),
        'use_featured_image' => __('Use as featured image', 'Notifications'),
        'insert_into_item' => __('Insert into item', 'Notifications'),
        'uploaded_to_this_item' => __('Uploaded to this item', 'Notifications'),
        'items_list' => __('Items list', 'Notifications'),
        'items_list_navigation' => __('Items list navigation', 'Notifications'),
        'filter_items_list' => __('Filter items list', 'Notifications'),
    );
    $args = array(
        'label' => __('اطلاعیه ها', 'Notifications'),
        'description' => __('Post Type Description', 'Notifications'),
        'labels' => $labels,
        'supports' => array('title', 'editor'),
        'hierarchical' => false,
        'public' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_nav_menus' => true,
        'show_in_admin_bar' => true,
        'menu_position' => 29,
        'menu_icon' => 'dashicons-editor-kitchensink',
        'can_export' => true,
        'has_archive' => false,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'rewrite' => false,
        'capability_type' => 'page',
    );
    register_post_type('Notifications', $args);

}
add_action('init', 'Notifications', 0);

function rm_post_view_count()
{
    if (is_single()) {
        global $post;
        $count_post = esc_attr(get_post_meta($post->ID, '_post_views_count', true));
        if ($count_post == '') {
            $count_post = 1;
            add_post_meta($post->ID, '_post_views_count', $count_post);
        } else {
            $count_post = (int)$count_post + 1;
            update_post_meta($post->ID, '_post_views_count', $count_post);
        }
    }
}

add_action('wp_head', 'rm_post_view_count');


// add bookmark to dashboard
add_filter('woocommerce_account_menu_items', 'herowp_log_history_link', 40);
function herowp_log_history_link($menu_links)
{

    $menu_links = array_slice($menu_links, 0, 3, true)
        + array('mywishlist' => 'علاقه مندی ها')
        + array_slice($menu_links, 3, null, true);

    return $menu_links;

}


// Register Permalink Endpoint
add_action('init', 'herowp_add_endpoint');
function herowp_add_endpoint()
{

    // WP_Rewrite is my Achilles' heel, so please do not ask me for detailed explanation
    add_rewrite_endpoint('mywishlist', EP_PAGES);
}


// Step 3. Content for the new page in My Account, woocommerce_account_{ENDPOINT NAME}_endpoint
add_action('woocommerce_account_mywishlist_endpoint', 'herowp_my_account_endpoint_content');
function herowp_my_account_endpoint_content()
{

    // of course you can print dynamic content here, one of the most useful functions here is get_current_user_id()
    echo do_shortcode('[yith_wcwl_wishlist]');

}


// video url ajax
function get_video_ajax()
{

    $post_id = $_POST['post_id'];
    $url = $_POST['url'];
    if (empty($post_id)) {
        echo $url;
    } else {
        echo $course_video = get_post_meta($post_id, '_herowp_course_video', true);
    }
    wp_die();
}

add_action('wp_ajax_get_video_ajax', 'get_video_ajax');
add_action('wp_ajax_nopriv_get_video_ajax', 'get_video_ajax');


// lesson video url ajax
function get_lesson_video_ajax()
{

    $post_id = $_POST['post_id'];
    $url = $_POST['url'];
    if (empty($post_id)) {
        echo $url;
    } else {
        echo $preview_video;
    }
    wp_die();
}

add_action('wp_ajax_get_lesson_video_ajax', 'get_lesson_video_ajax');
add_action('wp_ajax_nopriv_get_lesson_video_ajax', 'get_lesson_video_ajax');

// remove default elementor fontawesome
add_action('elementor/frontend/after_register_styles', function () {
    foreach (['solid', 'regular', 'brands'] as $style) {
        wp_deregister_style('elementor-icons-fa-' . $style);
    }
}, 20);


function emperor_main_menu($id, $layout = "")
{
    $menu_output = $menu_full_output = $menu_float_output = "";

    $main_menu_args = array(
        'theme_location' => 'main-menu',
        'echo' => false,
        'walker' => new emperor_mega_menu_walker(),
    );

    $menu_output .= '<nav id="' . $id . '" class="std-menu clearfix">' . "\n";
    if (function_exists('wp_nav_menu')) {
        if (has_nav_menu('main-menu')) {
            $menu_output .= wp_nav_menu($main_menu_args);
        } else {
            //if (is_user_logged_in()) {
            //   $menu_output .= '<div class="no-menu">' . esc_html__("Please assign a menu to the Main Menu in Appearance > Menus", 'heroshop') . '</div>';
            // }
        }
    }
    $menu_output .= '</nav>' . "\n";

    switch ($layout) {
        case 'full':
            $menu_full_output .= '<div class="container">' . "\n";
            $menu_full_output .= '<div class="row">' . "\n";
            $menu_full_output .= '<div class="menu-left">' . "\n";
            $menu_full_output .= $menu_output . "\n";
            $menu_full_output .= '</div>' . "\n";
            $menu_full_output .= '<div class="menu-right">' . "\n";
            $menu_full_output .= '</div>' . "\n";
            $menu_full_output .= '</div>' . "\n";
            $menu_full_output .= '</div>' . "\n";
            $menu_output = $menu_full_output;
            break;
        case 'float':

            $menu_float_output .= '<div class="float-menu">' . "\n";
            $menu_float_output .= $menu_output . "\n";
            $menu_float_output .= '</div>' . "\n";
            $menu_output = $menu_float_output;
            break;

    }
    return $menu_output;
}


// custom code
require_once 'myfunction.php';
