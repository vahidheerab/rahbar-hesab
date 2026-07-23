<?php
/**
 * My Account Dashboard
 *
 * Shows the first intro screen on the account dashboard.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/dashboard.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see         https://docs.woocommerce.com/document/template-structure/
 * @author      WooThemes
 * @package     WooCommerce/Templates
 * @version     4.4.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

$file_store_profile_product = 'فایل';

$profile_notification = true;
$profile_article = true;
$profile_gift = false;
$profile_social = false;

if (class_exists('Redux')) {
    $profile_notification = herowp_option('profile-notification');
    $profile_article = herowp_option('profile-article');
    $profile_gift = herowp_option('profile-gift');
    $profile_social = herowp_option('profile-social');
    $profile_instagram = herowp_option('profile-instagram');
    $profile_telegram = herowp_option('profile-telegram');
    $profile_instagram_url = herowp_option('profile-instagram-url');
    $profile_telegram_url = herowp_option('profile-telegram-url');
    $profile_gift_title = herowp_option('profile-gift-title');
    $profile_gift_desc = herowp_option('profile-gift-desc');
    $vip_membership_url = herowp_option('vip_membership_url');
    $vip_your_membership_url = herowp_option('vip_your_membership_url');
    $file_store_status = herowp_option('file_store_status');
    $file_store_profile_product = herowp_option('file_store_profile_product');
}

global $wpdb;
?>

    <div class="status-user-widget">
        <ul>
            <li class="all_course">
                <div class="key_wrapper">
                    <span class="icon black"><i class="fal fa-university"></i></span>
                    <span class="wc-amount">
				<?php

                function product_count_shortcode()
                {
                    $count_posts = wp_count_posts('product');
                    return $count_posts->publish;
                }

                add_shortcode('product_count', 'product_count_shortcode');
echo do_shortcode('[product_count]');
?>
                        <?php if ($file_store_status): ?>
                        <span class="woocommerce-Price-currencySymbol"><?php echo esc_html($file_store_profile_product)?></span></span><span
                            class="title">موجود در سایت</span>
                    <?php else: ?>
                        <span class="woocommerce-Price-currencySymbol">دوره</span></span><span
                                class="title">موجود در سایت</span>
                    <?php endif; ?>
                </div>
            </li>
            <li class="all_course">
                <div class="key_wrapper">
                    <span class="icon yellow"><i class="fal fa-user-graduate"></i></span>
                    <span class="wc-amount">

	<?php
    // GET USER ORDERS (COMPLETED + PROCESSING)
    $customer_orders = get_posts(array(
        'numberposts' => -1,
        'meta_key' => '_customer_user',
        'meta_value' => $current_user->ID,
        'post_type' => wc_get_order_types(),
        'post_status' => array('wc-completed'),
    ));


// LOOP THROUGH ORDERS AND GET PRODUCT IDS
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
);

echo count($product_ids);
?>

                        <?php if ($file_store_status): ?>
                    <span class="wc-Symbol"><?php echo esc_html($file_store_profile_product)?></span></span><span class="title">خریده اید</span>
                    <?php else: ?>
                        <span class="wc-Symbol">دوره</span></span><span class="title">شرکت کرده اید</span>
                    <?php endif; ?>

                </div>
            </li>
            <li class="all_course">
                <div class="key_wrapper">
                    <span class="icon green"><i class="fal fa-cart-plus"></i></span>
                    <span class="wc-amount">
				<?php echo WC()->cart->get_cart_contents_count(); ?>
                        <?php if ($file_store_status): ?>
                  <span class="woocommerce-Price-currencySymbol"><?php echo esc_html($file_store_profile_product)?></span></span><span
                            class="title">در انتظار پرداخت</span>
                    <?php else: ?>
                        <span class="woocommerce-Price-currencySymbol">دوره</span></span><span
                                class="title">در انتظار پرداخت</span>
                    <?php endif; ?>


                </div>
            </li>

            <li class="all_course">
                <div class="key_wrapper">
                    <span class="icon blue"><i class="fal fa-wallet"></i></span>
                    <span class="wc-amount">
				<?php


            if (is_plugin_active('woo-wallet/woo-wallet.php')) {

                $title = __('Current wallet balance', 'woo-wallet');
                $menu_item = '<a class="woo-wallet-menu-contents" href="' . esc_url(wc_get_account_endpoint_url(get_option('woocommerce_woo_wallet_endpoint', 'woo-wallet'))) . '" title="' . $title . '">';
                $menu_item .= woo_wallet()->wallet->get_wallet_balance(get_current_user_id());
                $menu_item .= '</a>';

                echo $menu_item;
            } else {
                echo '<span class="wc-Symbol">0 تومان</span>';
            }

?>


				</span><span class="title">موجودی شما</span>
                </div>
            </li>
        </ul>
    </div>

    <div class="d-flex flex-column flex-md-row justify-content-end align-items-center">
        <?php if ($profile_gift): ?>
            <div class="gift-card d-flex align-items-center px-4">
                <i class="fal fa-gift"></i>
                <div>
                    <h4><?php echo esc_html($profile_gift_title) ?></h4>
                    <p><?php echo esc_html($profile_gift_desc) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($profile_social): ?>
            <div class="profile-social-holder px-4 d-flex flex-column justify-content-center align-items-center">
                <p class="mb-3">ما را در شبکه های اجتماعی دنبال کنید</p>
                <div class="d-flex align-items-center">
                    <?php if ($profile_instagram): ?>
                        <a href="<?php echo esc_url($profile_instagram_url) ?>" target="_blank">
                            <div class="item">
                                <i class="fab fa-instagram"></i>
                                <span>اینستاگرام</span>
                            </div>
                        </a>
                    <?php endif; ?>
                    <?php if ($profile_telegram): ?>
                        <a href="<?php echo esc_url($profile_telegram_url) ?>" target="_blank">
                            <div class="item">
                                <i class="fab fa-telegram"></i>
                                <span>تلگرام</span>
                            </div>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

<?php if (is_plugin_active('restrict-content-pro/restrict-content-pro.php')): ?>
    <div class="vip-widget">
        <?php if (rcp_user_has_active_membership()) : ?>
            <div class="top-bar-vip">
                <span style="display: flex; align-items: center;">
                    <i class="fal fa-smile-beam" style="font-size: 30px; color: green; margin-left: 5px;"></i>
                    شما تا تاریخ
                  <?php echo rcp_get_expiration_date() ?>
                    عضو ویژه سایت هستید
                </span>
                <div style="display: flex; align-items: center;">
                    <a href="<?php echo esc_url($vip_your_membership_url)?>" style="background: white; padding: 3px 5px; border-radius: 4px; margin-left: 4px; color: black;">تاریخچه اشتراک</a>
                    <a href="<?php echo esc_url($vip_membership_url) ?>" style="background: rgba(35,185,99,0.8); padding: 3px 5px; border-radius: 4px; color: #fff;">افزایش اشتراک</a>
                </div>
            </div>
        <?php else: ?>
            <div class="top-bar-vip">
                <span style="display: flex; align-items: center;">
                    <i class="fal fa-sad-cry" style="font-size: 30px; color: red; margin-left: 5px;"></i>
                    شما اشتراک ویژه ندارید
                </span>
                <div style="display: flex; align-items: center;">
                    <a href="<?php echo esc_url($vip_your_membership_url)?>" style="background: white; padding: 3px 5px; border-radius: 4px; margin-left: 4px; color: black;">تاریخچه اشتراک</a>
                    <a href="<?php echo esc_url($vip_membership_url) ?>" style="background: rgba(35,185,99,0.8); padding: 3px 5px; border-radius: 4px; color: #fff;">افزایش اشتراک</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($profile_notification): ?>
    <div class="herowp-notifications-box mt-5">
        <span class="herowp-notifications-icon"><i class="fal fa-bell"></i></span>
        <h4 class="herowp-notifications">جدیدترین اطلاعیه ها</h4>

        <?php
        $args = array(
            'post_type'         => 'notifications',
            'posts_per_page' =>3,
        );
    $my_query = new WP_Query($args);
    while($my_query->have_posts()) : $my_query->the_post();
        ?>

        <ul class="list-unstyled p-0">
            <li class="announce-read mx-2">

                <div class="herowp-notif-row">
                    <div class="herowp-notif-title">
                        <h3><?php the_title(); ?></h3>
                    </div>
                    <span class="herowp-notif-date">
									در تاریخ: <?php echo get_the_date(); ?>
								</span>
                </div>

                <div class="herowp-notif-content deactive">
                    <div class="card">
                        <?php the_content('', true, '', 40); ?>
                    </div>
                </div>
            </li>
            <?php endwhile;
    wp_reset_postdata(); ?>
        </ul>



    </div>
<?php endif; ?>

<?php if ($profile_article): ?>
    <div class="herowp-notifications-box last-posts mt-5">
        <span class="herowp-notifications-icon"><i class="fal fa-books"></i></span>
        <h4 class="herowp-notifications">آخرین مقالات</h4>

        <ul class="list-unstyled">
            <?php
    $args = array(
        'post_type' => 'post',
        'posts_per_page' => 5,
    );
    $my_query = new WP_Query($args);
    while ($my_query->have_posts()) : $my_query->the_post();
        ?>
                <li class="announce-read">
                    <div class="herowp-notifications-content">
                        <span class="herowp-notif-date"><i class="fal fa-calendar-day"></i> <?php echo get_the_date(); ?>	</span>
                        <div>
                            <i class="fal fa-angle-left"></i>
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </div>
                        <p>
                            <?php
                    if (has_excerpt()) {
                        $content = the_excerpt();
                    } else {
                        echo wp_trim_words(get_the_content(), 20, '...');
                    }
        ?>
                        </p>
                    </div>
                </li>
            <?php endwhile;
wp_reset_postdata(); ?>
        </ul>
    </div>
<?php endif; ?>
<?php
/**
 * My Account dashboard.
 *
 * @since 2.6.0
 */
do_action('woocommerce_account_dashboard');

/**
 * Deprecated woocommerce_before_my_account action.
 *
 * @deprecated 2.6.0
 */
do_action('woocommerce_before_my_account');

/**
 * Deprecated woocommerce_after_my_account action.
 *
 * @deprecated 2.6.0
 */
do_action('woocommerce_after_my_account');
