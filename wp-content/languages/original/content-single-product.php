<?php
/**
 * The template for displaying product content in the single-product.php template
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/content-single-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://docs.woocommerce.com/document/template-structure/
 * @package WooCommerce/Templates
 * @version 3.6.0
 */

defined('ABSPATH') || exit;
/**
 * Hook: woocommerce_before_single_product.
 *
 * @hooked wc_print_notices - 10
 */
do_action('woocommerce_before_single_product');

if (post_password_required()) {
    echo get_the_password_form(); // WPCS: XSS ok.
    return;
}

$related_courses_display = true;
$course_sidebar = 'right';
$course_advice = true;
$product_tags = true;
$product_short_link = true;
$product_seller = true;

if (class_exists('Redux')) {
    $course_advice = herowp_option('course_advice');
    $course_share_story = herowp_option('course_share_story');
    $related_courses_display = herowp_option('related_courses_display');
    $course_sidebar = herowp_option('course_single_sidebar_position');
    $course_detail_reviews = herowp_option('course_detail_reviews');
    $file_store_status = herowp_option('file_store_status');
    $course_downloads = herowp_option('course_downloads');
    $product_short_link = herowp_option('product_short_link');
    $product_tags = herowp_option('product_tags');
    $product_seller = herowp_option('product_seller');
}
$rating_enabled = get_option('woocommerce_enable_review_rating');

$course_single_sidebar_position = isset($_GET['sidebar']) ? $_GET['sidebar'] : $course_sidebar;
$course_container_classes = array('row');

if ($course_single_sidebar_position == 'left' || $course_single_sidebar_position == 'right') {
    $course_container_classes[] = 'has-sidebar';
}

if ($course_single_sidebar_position == 'left') {
    $course_container_classes[] = 'sidebar-left';
} elseif ($course_single_sidebar_position == 'right') {
    $course_container_classes[] = 'sidebar-right';
}

// Custom Meta
$prefix = '_herowp_';
$teacher_id = get_post_meta(get_the_ID(), $prefix . 'course_teacher', true);
$course_video = get_post_meta(get_the_ID(), $prefix . 'course_video', true);
$course_disable_image = get_post_meta(get_the_ID(), $prefix . 'course_disable_image', true);
$poster_video_coures = get_post_meta(get_the_ID(), $prefix . 'poster_video_coures', true);
$stock = get_post_meta(get_the_ID(), '_stock', true);
$location_google_map = get_post_meta(get_the_ID(), $prefix . 'location_google_map', true);
global $product;


// Product Meta
$course_percent = get_post_meta(get_the_ID(), $prefix . 'course_percent', true);

$vip_status = false;
if (is_plugin_active('restrict-content-pro/restrict-content-pro.php')) {
    $vip_status = get_post_meta(get_the_ID(), $prefix . 'course_vip_access', true);
}

$product_page_style = get_post_meta($product->get_id(), $prefix . 'emperor_single_product_style', true);
if($product_page_style == "file") {
    $downloads = array();
    $user_id = get_current_user_id();
   
    $current_user = wp_get_current_user(); 
    $downloads = wc_get_customer_available_downloads($user_id);
}



?>
    <div id="product-<?php the_ID(); ?>" <?php post_class(); ?>>
        <?php if ($product_page_style == "file"): ?>

            <?php $feture_entries = get_post_meta(get_the_ID(), 'feture_group', true); ?>
            <div class="row product-info-box product-header-file">

                <?php
                if ($product->is_on_sale()) {

                    if (!$product->is_type('variable')) {

                        $max_percentage = (($product->get_regular_price() - $product->get_sale_price()) / $product->get_regular_price()) * 100;

                    } else {

                        $max_percentage = 0;

                        foreach ($product->get_children() as $child_id) {
                            $variation = wc_get_product($child_id);
                            $price = $variation->get_regular_price();
                            $sale = $variation->get_sale_price();
                            if ($price != 0 && !empty($sale)) {
                                $percentage = ($price - $sale) / $price * 100;
                            }
                            if ($percentage > $max_percentage) {
                                $max_percentage = $percentage;
                            }
                        }

                    }
                    echo "<div class=\"off-tooltip\">";
                    echo "<div class='percent'>" . round($max_percentage) . "% </div>";
                    echo "<div class='desc'>تخفیف ویژه</div>";
                    echo "</div>";
                }

?>


                <div class="product-intro-col product-intro-col-right">
                    <!-- Product Top Part-->
                    <div class="product-single-top-part">

                        <!-- Product Gallery -->
                        <div class="course-single-gallery">

                            <?php if ($course_disable_image) : ?>
                                <?php
                $attr = array(
                    'mp4' => $course_video,
                    'poster' => $poster_video_coures,
                    'preload' => 'none',
                    'width' => '1200',
                    'height' => '700'
                );
                                echo wp_video_shortcode($attr);
                                ?>
                            <?php else: ?>
                                <?php do_action('woocommerce_before_single_product_summary'); ?>
                            <?php endif; ?>

                        </div>

                    </div>
                </div>
                <div class="product-intro-col product-intro-col-middle">
                    <?php
                    $flags_status = get_post_meta(get_the_ID(), $prefix . 'product_flags_status', true);
$flags = [];
if ($flags_status) {
    $flags = get_post_meta(get_the_ID(), 'product_flags_group', true);
}
?>

                    <?php if ($flags_status && $flags):
                        ?>
                        <div class="flags-holder">
                            <?php
                            foreach ($flags as $flag) {
                                ?>
                                <div class="flag-item">
                                    <i class="<?php echo $flag[$prefix . 'product_flags_group_icon'] ?>"></i>
                                    <span><?php echo $flag[$prefix . 'product_flags_group_title'] ?></span>
                                </div>
                            <?php }
                            ?>
                        </div>
                    <?php
                    endif; ?>


                </div>
                <div class="product-intro-col product-intro-col-left">
                    <?php wc_get_template_part('content-single-product-file-side'); ?>
                </div>

                <?php if ($feture_entries) : ?>
                    <div class="product-intro-features">
                        <div class="features-file-wrapper">
                            <div class="features-carousel owl-carousel">
                                <?php foreach ($feture_entries as $key => $entry) { ?>

                                    <div class="herowp-feature-item">
                                        <i class="<?php echo esc_html($entry[$prefix . 'feture_icon']); ?>"></i>
                                        <div class="desc">
                                            <span class="title"><?php echo esc_html($entry[$prefix . 'feture_title']); ?></span>
                                            <span class="value"><?php echo esc_html($entry[$prefix . 'feture_input']); ?></span>
                                        </div>
                                    </div>
                                <?php } ?>

                            </div>
                        </div>

                    </div>
                <?php endif; ?>

            </div>
            <?php if ($course_downloads) : ?>
                <?php if ($vip_status): ?>
                    <?php if (rcp_user_has_active_membership()): ?>
                        <ul class="wcdlar_download_list produc-page">
                            <li>
                                <?php echo '<a href="#" class="title">دریافت فایل ها<span class="arrow"></span></a>'; ?>
                                <div class="sub_items">
                                    <table>
                                        <?php foreach ($downloads as $download) : ?>
                                            <?php if ($download['product_id'] === $product->get_id()) : ?>
                                                <tr>
                                                    <td><?php echo '<a href="' . $download['download_url'] . '" class="download-btns-product-page"><i class="fal fa-download"></i> ' . $download ['file']['name'] . ' </a>'; ?></td>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </table>
                                </div>
                            </li>
                        </ul>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if (wc_customer_bought_product($current_user->user_email, $current_user->ID, $product->get_id())) :  ?>
                        <ul class="wcdlar_download_list produc-page">
                            <li>
                                <?php echo '<a href="#" class="title">دریافت فایل ها<span class="arrow"></span></a>'; ?>
                                <div class="sub_items">
                                    <table>
                                        <?php foreach ($downloads as $download) : ?>
                                            <?php if ($download['product_id'] === $product->get_id()) : ?>
                                                <tr>
                                                    <td><?php echo '<a href="' . $download['download_url'] . '" class="download-btns-product-page"><i class="fal fa-download"></i> ' . $download ['file']['name'] . ' </a>'; ?></td>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </table>
                                </div>
                            </li>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
            <div class="<?php echo esc_attr(implode(' ', $course_container_classes)); ?>">

                <div class="product-single-main file-single-main">

                    <div class="product-single-content">
                        <div class="file-main-title">
                            <div class="first">
                                <i class="far fa-file-plus"></i>
                                <div>
                                    <h4>توضیحات محصول</h4>
                                    <hr>
                                </div>
                            </div>
                            <?php if ($course_detail_reviews): ?>
                                <div class="rate">
                                    <div class="average-rating-sidebar">
                                        <div class="avareage-rating-inner">
                                            <div class="average-rating-number"><span class="title-rate">امتیاز</span>
                                                <div class="schema-stars">
                                                <span><?php $average = $product->get_average_rating();
                                echo esc_attr($average); ?></span>
                                                    <span class="title-rate">از</span>
                                                    <span><?php $rating_count = $product->get_rating_count();
                                echo esc_attr($rating_count); ?></span>
                                                    <span class="title-rate">رأی</span>
                                                </div>
                                            </div>
                                            <div class="average-rating-stars">
                                                <?php do_action('woocommerce_after_shop_loop_item_title'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php the_content(); ?>
                        <div class="file-main-footer">
                            <?php if ($product_short_link): ?>
                                <div class="short-url-box">
                                    <div class="short-url-title">
                                        <i class="fal fa-link"></i>
                                        <span>لینک کوتاه</span>
                                    </div>
                                    <input type="text" class="short-url-link"
                                           value="<?php echo get_bloginfo('url') . "/?p=" . $post->ID; ?>" id="myInput">
                                </div>
                            <?php endif; ?>

                            <div class="product-social">
                                <?php if ($course_share_story) : ?>
                                    <?php
                                    get_template_part('/inc/templates/sharing');
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>


                    <?php if($product_seller): ?>
                        <?php if (class_exists('WeDevs_Dokan')): ?>
                            <?php
                            $vendor_id = get_post_field('post_author', $product->get_id());
                            $vendor = new WP_User($vendor_id);
                            $store_url = dokan_get_store_url($vendor_id);
                            $store_user = dokan()->vendor->get(get_query_var('author'));
                            ?>
                            <div class="course-teacher-details">
                                <div class="title">
                                    <i class="fal fa-store-alt"></i>
                                    <span>فروشنده</span>
                                </div>
                                <div class="top-part">
                                    <?php echo get_avatar($vendor->ID, 30); ?>
                                    <div class="name">
                                        <a href="<?php echo esc_url($store_url); ?>" class="btn-link">
                                            <h6><?php echo $vendor->display_name ?></h6></a>

                                        <i class="fal fa-store-alt"></i>
                                        <span class="job-title">فروشنده</span>

                                    </div>
                                </div>
                                <div class="content">
                                    <p><?php echo $vendor->user_description; ?></p>
                                </div>
                            </div>

                        <?php elseif (!empty($teacher_id) && $teacher_id != 'no-teacher') : ?>
                            <?php
                            $teacher_post = get_post($teacher_id);
                            $teacher_job_title = get_post_meta($teacher_id, $prefix . 'teacher_job_title', true);
                            ?>
                            <div class="course-teacher-details">
                                <div class="title">
                                    <i class="fal fa-store-alt"></i>
                                    <span>فروشنده</span>
                                </div>
                                <div class="top-part">
                                    <?php $teacher_image = wp_get_attachment_image_src(get_post_thumbnail_id($teacher_id), 'img-120-120', false); ?>
                                    <?php if (!empty($teacher_image[0])): ?>
                                        <a href="<?php echo esc_url(get_permalink($teacher_post)); ?>"><img class="img-fluid"
                                                                                                            src="<?php echo esc_url($teacher_image[0]); ?>"
                                                                                                            alt="<?php echo esc_attr(get_the_title($teacher_id)); ?>"></a>
                                    <?php endif; ?>
                                    <div class="name">
                                        <a href="<?php echo esc_url(get_permalink($teacher_post)); ?>" class="btn-link">
                                            <h6><?php echo esc_attr(get_the_title($teacher_id)); ?></h6></a>
                                        <?php if (!empty($teacher_job_title)): ?>
                                            <span class="job-title"><?php echo esc_attr($teacher_job_title); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="content">
                                    <p><?php echo esc_attr($teacher_post->post_excerpt); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>



                    <?php if($product_tags): ?>
                        <?php echo wc_get_product_tag_list($product->get_id(), '  ', '<div class="product-single-content"><span class="tagged_as"><i class="fal fa-tags"></i>' . _n('Tag:', 'Tags:', count($product->get_tag_ids()), 'woocommerce') . ' ', '</span></div>'); ?>
                    <?php endif; ?>

                    <?php if ($related_courses_display) : ?>
                        <?php get_template_part('/inc/templates/woocommerce/related'); ?>
                    <?php endif; ?>


                    <!-- Product Review -->
                    <?php if ($course_detail_reviews) : ?>
                        <div class="product-reviews">

                            <div class="product-review-title">
                                <i class="fal fa-star"></i>
                                <h3 class="inner">
                                    <?php esc_html_e('امتیاز خریداران', 'emperor'); ?>
                                </h3>
                            </div>

                            <div class="product-reviews-inner">
                                <?php
                                if ($rating_enabled == 'yes'):
                                    $product = wc_get_product(get_the_id());
                                    $rating_count = $product->get_rating_count();
                                    $average = $product->get_average_rating();
                                    $average = round($average, 1); ?>
                                    <div class="product-reviews-stats">
                                        <!-- Averate Rating -->
                                        <div class="average-rating">
                                            <div class="avareage-rating-inner">
                                                <div class="average-rating-number"><?php echo esc_attr($average); ?></div>
                                                <div class="average-rating-stars">
                                                    <?php do_action('woocommerce_after_shop_loop_item_title'); ?>
                                                </div>
                                                <div class="average-rating-label">
                                                    <?php echo esc_attr($rating_count . ' ' . esc_html__('رأی', 'emperor')); ?>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Detailed Ratings-->
                                        <?php
                                        // WP_Comment_Query arguments
                                        $args = array(
                                            'status' => 'approve',
                                            'type' => 'review',
                                            'post_id' => get_the_id(),
                                        );

                                    // The Comment Query
                                    $woo_reviews = new WP_Comment_Query();
                                    $comments = $woo_reviews->query($args);

                                    $rate1 = $rate2 = $rate3 = $rate4 = $rate5 = 0;
                                    // The Comment Loop
                                    if ($comments) {
                                        foreach ($comments as $comment) {
                                            $rate = get_comment_meta($comment->comment_ID, 'rating', true);
                                            switch ($rate) {
                                                case 1:
                                                    $rate1++;
                                                    break;
                                                case 2:
                                                    $rate2++;
                                                    break;
                                                case 3:
                                                    $rate3++;
                                                    break;
                                                case 4:
                                                    $rate4++;
                                                    break;
                                                case 5:
                                                    $rate5++;
                                                    break;
                                            } // switch
                                        }
                                    }
                                    $rates = array('5' => $rate5, '4' => $rate4, '3' => $rate3, '2' => $rate2, '1' => $rate1);
                                    ?>
                                        <div class="detailed-ratings">
                                            <div class="detailed-ratings-inner">
                                                <?php foreach ($rates as $key => $rate): ?>
                                                    <?php
                                                if ($rate != 0 or $rating_count != 0) {
                                                    $fill_value = round($rate * 100 / $rating_count, 2);
                                                } else {
                                                    $fill_value = 0;
                                                }
                                                    ?>
                                                    <div class="course-rating">
                                                        <span class="number"><?php echo esc_attr($key . ' ' . __('Stars', 'emperor')); ?></span>
                                                        <div class="bar">
                                                            <div class="bar-fill"
                                                                 style="width:<?php echo esc_attr($fill_value); ?>%"></div>
                                                        </div>
                                                        <span class="counter"><?php echo esc_attr($rate); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (comments_open()): ?>
                        <div class="product-reviews">
                            <div class="product-review-title">
                                <i class="fal fa-comment"></i>
                                <h3 class="inner">
                                    <?php esc_html_e('Reviews', 'emperor'); ?>
                                </h3>
                            </div>
                            <div class="product-reviews-inner">

                                <?php comments_template(); ?>

                            </div>
                        </div>
                    <?php else: ?>
                    <?php endif; ?>
                </div>


                <?php
                $current_user = wp_get_current_user();
if (wc_customer_bought_product($current_user->user_email, $current_user->ID, $product->get_id()) || $vip_status) {
    echo '<div class="sticky-add-to-cart">';
    echo '</div>';
} else {
    do_action('woocommerce_sticky_add_to_cart');
}
?>

            </div>
            <div class="product-file-sticky-meta">
                <?php if ($feture_entries) : ?>
                    <div class="product-intro-features">
                        <div class="features-file-wrapper">
                            <div class="features-carousel owl-carousel">
                                <?php foreach ($feture_entries as $key => $entry) { ?>

                                    <div class="herowp-feature-item">
                                        <i class="<?php echo esc_html($entry[$prefix . 'feture_icon']); ?>"></i>
                                        <div class="desc">
                                            <span class="title"><?php echo esc_html($entry[$prefix . 'feture_title']); ?></span>
                                            <span class="value"><?php echo esc_html($entry[$prefix . 'feture_input']); ?></span>
                                        </div>
                                    </div>
                                <?php } ?>

                            </div>
                        </div>

                    </div>
                <?php endif; ?>
            </div>

        <?php elseif($product_page_style == "elementor"): ?>
            <div class="product-elementor-holder">
                <?php the_content(); ?>
            </div>
        <?php else: ?>

            <div class="row product-header">
                <div class="product-intro-col">

                    <div class="product-category">
                        <?php echo wc_get_product_category_list($product->get_id(), '', '<span class="posted_in">', '</span>'); ?>
                    </div>

                    <h1 class="h2"><?php echo herowp_page_title(false, esc_html__('News', 'emperor')); ?></h1>

                    <?php the_excerpt() ?>

                    <div class="product-social">
                        <div>
                            <?php if ($course_advice) : ?>
                                <a href="#" class="btn btn-filled advice-modal-opener">
                                    <span>درخواست مشاوره</span>
                                </a>
                            <?php endif; ?>

                            <?php if ($course_share_story) : ?>
                                <?php
                get_template_part('/inc/templates/sharing');
                                ?>
                            <?php endif; ?>
                        </div>

                        <?php if ($course_detail_reviews): ?>
                            <div class="average-rating-sidebar">
                                <div class="avareage-rating-inner">
                                    <div class="average-rating-number"><span class="title-rate">امتیاز</span>
                                        <div class="schema-stars">
                                 <span><?php $average = $product->get_average_rating();
                            echo esc_attr($average); ?></span>
                                            <span class="title-rate">از</span>
                                            <span><?php $rating_count = $product->get_rating_count();
                            echo esc_attr($rating_count); ?></span>
                                            <span class="title-rate">رأی</span>
                                        </div>
                                    </div>
                                    <div class="average-rating-stars">
                                        <?php do_action('woocommerce_after_shop_loop_item_title'); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="product-intro-col">
                    <!-- Product Top Part-->
                    <div class="product-single-top-part">

                        <!-- Product Gallery -->
                        <div class="course-single-gallery">

                            <?php if ($course_disable_image) : ?>
                                <?php
                                $attr = array(
                                    'mp4' => $course_video,
                                    'poster' => $poster_video_coures,
                                    'preload' => 'none',
                                    'width' => '1200',
                                    'height' => '700'
                                );
                                echo wp_video_shortcode($attr);
                                ?>
                            <?php else: ?>
                                <?php do_action('woocommerce_before_single_product_summary'); ?>
                            <?php endif; ?>

                        </div>

                    </div>
                </div>
            </div>
            <div class="<?php echo esc_attr(implode(' ', $course_container_classes)); ?>">

                <div class="product-single-main">
                    <div class="product-single-meta-inside">
                        <?php wc_get_template_part('content', 'single-product-meta-side-mob'); ?>
                    </div>


                    <?php $feture_entries = get_post_meta(get_the_ID(), 'feture_group', true); ?>
                    <?php if ($feture_entries) : ?>
                        <div class="row">

                            <?php foreach ($feture_entries as $key => $entry) { ?>
                                <div class="product-card-col">
                                    <div class="product-card">
                                        <div class="icon"><i
                                                    class="<?php echo esc_html($entry[$prefix . 'feture_icon']); ?>"></i>
                                        </div>
                                        <div class="value">
                                            <span class="title"><?php echo esc_html($entry[$prefix . 'feture_title']); ?></span>
                                            <span><?php echo esc_html($entry[$prefix . 'feture_input']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                        </div>
                    <?php endif; ?>


                    <?php if (!empty($course_percent)) : ?>
                        <div class="progress-title">
                            <i class="fal fa-chart-line"></i> درصد پیشرفت دوره: %<?php echo esc_html($course_percent); ?>
                            <div class="meter animate">
                                <span style="width: <?php echo esc_html($course_percent); ?>%"><span></span></span>
                            </div>
                        </div>
                    <?php endif; ?>


                    <div class="product-single-content">
                        <div class="study-mode">
                            <div class="study-mode-btn" tooltip="حالت مطالعه">
                                <i class="far fa-expand-arrows-alt"></i>
                                <div class="study-mode-text">
                                    حالت مطالعه
                                </div>
                            </div>
                        </div>

                        <?php the_content(); ?>

                    </div>

                    <?php if ($location_google_map) : ?>
                        <div class="product-reviews">
                            <div class="product-review-title">
                                <i class="fal fa-map-marked-alt"></i>
                                <h3 class="inner">
                                    محل برگزاری
                                </h3>
                            </div>
                            <div class="product-reviews-inner">
                                <?php echo($location_google_map); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if($product_seller): ?>
                        <?php if (class_exists('WeDevs_Dokan')): ?>
                            <?php
                            $vendor_id = get_post_field('post_author', $product->get_id());
                            $vendor = new WP_User($vendor_id);
                            $store_url = dokan_get_store_url($vendor_id);
                            $store_user = dokan()->vendor->get(get_query_var('author'));
                            ?>
                            <div class="course-teacher-details">
                                <div class="title">
                                    <i class="fal fa-chalkboard-teacher"></i>
                                    <span>مدرس</span>
                                </div>
                                <div class="top-part">
                                    <?php echo get_avatar($vendor->ID, 30); ?>
                                    <div class="name">
                                        <a href="<?php echo esc_url($store_url); ?>" class="btn-link">
                                            <h6><?php echo $vendor->display_name ?></h6></a>

                                        <i class="fal fa-chalkboard-teacher"></i>
                                        <span class="job-title">مدرس</span>

                                    </div>
                                </div>
                                <div class="content">
                                    <p><?php echo $vendor->user_description; ?></p>
                                </div>
                            </div>

                        <?php elseif (!empty($teacher_id) && $teacher_id != 'no-teacher') : ?>
                            <?php
                            $teacher_post = get_post($teacher_id);
                            $teacher_job_title = get_post_meta($teacher_id, $prefix . 'teacher_job_title', true);
                            ?>
                            <div class="course-teacher-details">
                                <div class="title">
                                    <i class="fal fa-chalkboard-teacher"></i>
                                    <span>مدرس</span>
                                </div>
                                <div class="top-part">
                                    <?php $teacher_image = wp_get_attachment_image_src(get_post_thumbnail_id($teacher_id), 'img-120-120', false); ?>
                                    <?php if (!empty($teacher_image[0])): ?>
                                        <a href="<?php echo esc_url(get_permalink($teacher_post)); ?>"><img class="img-fluid"
                                                                                                            src="<?php echo esc_url($teacher_image[0]); ?>"
                                                                                                            alt="<?php echo esc_attr(get_the_title($teacher_id)); ?>"></a>
                                    <?php endif; ?>
                                    <div class="name">
                                        <a href="<?php echo esc_url(get_permalink($teacher_post)); ?>" class="btn-link">
                                            <h6><?php echo esc_attr(get_the_title($teacher_id)); ?></h6></a>
                                        <?php if (!empty($teacher_job_title)): ?>
                                            <span class="job-title"><?php echo esc_attr($teacher_job_title); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="content">
                                    <p><?php echo esc_attr($teacher_post->post_excerpt); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if($product_tags): ?>
                        <?php echo wc_get_product_tag_list($product->get_id(), '  ', '<div class="product-single-content"><span class="tagged_as"><i class="fal fa-tags"></i>' . _n('Tag:', 'Tags:', count($product->get_tag_ids()), 'woocommerce') . ' ', '</span></div>'); ?>
                    <?php endif; ?>

                    <?php if ($course_advice) : ?>
                        <?php
                        get_template_part('/woocommerce/single-advice');
                        ?>
                    <?php endif; ?>

                    <?php if ($related_courses_display) : ?>
                        <?php get_template_part('/inc/templates/woocommerce/related'); ?>
                    <?php endif; ?>


                    <!-- Product Review -->
                    <?php if ($course_detail_reviews) : ?>
                        <div class="product-reviews">

                            <div class="product-review-title">
                                <i class="fal fa-star"></i>
                                <h3 class="inner">
                                    <?php esc_html_e('امتیاز دانشجویان دوره', 'emperor'); ?>
                                </h3>
                            </div>

                            <div class="product-reviews-inner">
                                <?php
                                if ($rating_enabled == 'yes'):
                                    $product = wc_get_product(get_the_id());
                                    $rating_count = $product->get_rating_count();
                                    $average = $product->get_average_rating();
                                    $average = round($average, 1); ?>
                                    <div class="product-reviews-stats">
                                        <!-- Averate Rating -->
                                        <div class="average-rating">
                                            <div class="avareage-rating-inner">
                                                <div class="average-rating-number"><?php echo esc_attr($average); ?></div>
                                                <div class="average-rating-stars">
                                                    <?php do_action('woocommerce_after_shop_loop_item_title'); ?>
                                                </div>
                                                <div class="average-rating-label">
                                                    <?php echo esc_attr($rating_count . ' ' . esc_html__('رأی', 'emperor')); ?>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Detailed Ratings-->
                                        <?php
                                        // WP_Comment_Query arguments
                                        $args = array(
                                            'status' => 'approve',
                                            'type' => 'review',
                                            'post_id' => get_the_id(),
                                        );

                                    // The Comment Query
                                    $woo_reviews = new WP_Comment_Query();
                                    $comments = $woo_reviews->query($args);

                                    $rate1 = $rate2 = $rate3 = $rate4 = $rate5 = 0;
                                    // The Comment Loop
                                    if ($comments) {
                                        foreach ($comments as $comment) {
                                            $rate = get_comment_meta($comment->comment_ID, 'rating', true);
                                            switch ($rate) {
                                                case 1:
                                                    $rate1++;
                                                    break;
                                                case 2:
                                                    $rate2++;
                                                    break;
                                                case 3:
                                                    $rate3++;
                                                    break;
                                                case 4:
                                                    $rate4++;
                                                    break;
                                                case 5:
                                                    $rate5++;
                                                    break;
                                            } // switch
                                        }
                                    }
                                    $rates = array('5' => $rate5, '4' => $rate4, '3' => $rate3, '2' => $rate2, '1' => $rate1);
                                    ?>
                                        <div class="detailed-ratings">
                                            <div class="detailed-ratings-inner">
                                                <?php foreach ($rates as $key => $rate): ?>
                                                    <?php
                                                if ($rate != 0 or $rating_count != 0) {
                                                    $fill_value = round($rate * 100 / $rating_count, 2);
                                                } else {
                                                    $fill_value = 0;
                                                }
                                                    ?>
                                                    <div class="course-rating">
                                                        <span class="number"><?php echo esc_attr($key . ' ' . __('Stars', 'emperor')); ?></span>
                                                        <div class="bar">
                                                            <div class="bar-fill"
                                                                 style="width:<?php echo esc_attr($fill_value); ?>%"></div>
                                                        </div>
                                                        <span class="counter"><?php echo esc_attr($rate); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (comments_open()): ?>
                        <div class="product-reviews">
                            <div class="product-review-title">
                                <i class="fal fa-comment"></i>
                                <h3 class="inner">
                                    <?php esc_html_e('Reviews', 'emperor'); ?>
                                </h3>
                            </div>
                            <div class="product-reviews-inner">

                                <?php comments_template(); ?>

                            </div>
                        </div>
                    <?php else: ?>
                    <?php endif; ?>
                </div>
                <div class="product-single-aside sticky-sidebar">
                    <div class="theiaStickySidebar">
                        <?php wc_get_template_part('content-single-product-meta-side'); ?>

                        <?php dynamic_sidebar('course_page_1'); ?>

                        <?php if ($product_short_link): ?>
                            <div class="product-info-box">
                                <div class="short-url-box">
                                    <div class="short-url-title">
                                        <i class="fal fa-link"></i>
                                        <span>لینک کوتاه</span>
                                    </div>
                                    <input type="text" class="short-url-link"
                                           value="<?php echo get_bloginfo('url') . "/?p=" . $post->ID; ?>" id="myInput">
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php dynamic_sidebar('course_page_2'); ?>
                        <?php wp_reset_postdata(); ?>

                    </div>
                </div>

                <?php
                $current_user = wp_get_current_user();
if (wc_customer_bought_product($current_user->user_email, $current_user->ID, $product->get_id()) || $vip_status) {
    echo '<div class="sticky-add-to-cart">';
    echo '</div>';
} else {
    do_action('woocommerce_sticky_add_to_cart');
}
?>

            </div>

        <?php endif; ?>

    </div>
<?php do_action('woocommerce_after_single_product_summary'); ?>

<?php do_action('woocommerce_after_single_product'); ?>