<?php

/**
 * Template File for Main Header
 */

$prefix = '_herowp_';

$header_type = 'default';
if (class_exists('Redux')) {
    $header_type = herowp_option('header_type');
}


if ($header_type == 'default') {
    $custom_logo_image = get_theme_file_uri('assets/images/logo_default.png');
    $header_button = false;
    $header_button_type = 'dropdown';
    $header_button_link = 'account';
    $header_button_custom_link = null;
    $header_button_custom_text = null;
    $header_call = true;
    $header_search = true;
    $file_store_status = false;
    $header_sticky_menu = false;

    if (class_exists('Redux')) {
        $cart_icon = herowp_option('header_cart');
        $logo_uploaded = herowp_option('custom_logo_image');
        if (isset($logo_uploaded['url']) && $logo_uploaded['url'] != '') {
            $custom_logo_image = $logo_uploaded['url'];
        }
        $file_store_status = herowp_option('file_store_status');
        $header_button = herowp_option('header_button');
        $header_call = herowp_option('header_call');
        $header_search = herowp_option('header_search');
        $header_sticky_menu = herowp_option('header_sticky_menu');
        $header_button_type = herowp_option('header_button_type');
        $header_button_link = herowp_option('header_button_link');
        $header_button_custom_link = herowp_option('header_button_custom_link');
        $header_button_custom_text = herowp_option('header_button_custom_text');
        $header_button_custom_text_after_login = herowp_option('header_button_custom_text_after_login');
        $header_button_custom_link_after_login = herowp_option('header_button_custom_link_after_login');
    }
} elseif ($header_type == 'elementor') {
    $header = false;
    if (!empty(herowp_option('herowp-header'))) {
        $header = herowp_option('herowp-header');
    }
    if ((get_post_type() == 'page' || get_post_type() == 'product') && get_post_meta(get_the_ID(), $prefix . 'herowp-page-header', true)) {
        $header = get_post_meta(get_the_ID(), $prefix . 'herowp-page-header', true);
    }
    if ($header == 'disable') {
        $header = false;
    }
}

?>

<?php if ($header_type == 'default') : ?>
    <?php get_template_part('/inc/templates/header/top-bar'); ?>
    <header class="site-header<?php echo esc_attr($header_sticky_menu) ? " cdb-header-fixed" : ''; ?> main-header">
        <div class="container">
            <div class="site-header-inner">

                <div class="navigation-left">

                    <div class="site-logo">
                        <div class="herowp-logo-wrap">
                            <a href="<?php echo esc_url(home_url('/')); ?>" class="herowp-logo herowp-main-logo" rel="home">
                                <img src="<?php echo esc_url($custom_logo_image); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>">
                            </a>
                        </div>
                    </div>

                    <div class="site-navigation herowp-navigation" role="navigation">
                        <?php echo emperor_main_menu('main-menu', 'float') ?>
                    </div>

                </div>

                <?php if ($header_search) : ?>
                    <a href="#" class="emperor-search-btn">
                        <div class="top-bar-cart search">
                            <i class="fal fa-search"></i>
                        </div>
                    </a>
                <?php endif; ?>

                <?php if ($header_call) : ?>
                    <a href="#" class="advice-modal-opener advice-btn-header">
                        <div class="top-bar-cart call">
                            <i class="fal fa-phone-alt"></i>
                        </div>
                    </a>
                <?php endif; ?>

                <?php if ($cart_icon && function_exists('WC')) : ?>
                    <div class="top-bar-cart cart">
                        <a href="<?php echo wc_get_cart_url(); ?>" class="mini-cart-opener">
                            <span>
                                <i class="fal fa-shopping-bag"></i>
                            </span>
                            <?php herowp_cart_count(); ?>
                        </a>
                        <div class="dropdown-cart">

                            <div class="widget_shopping_cart_content">
                                <?php woocommerce_mini_cart() ?>
                            </div>
                        </div>
                    </div>

                <?php endif; ?>

                <?php if ($header_button) : ?>
                    <div class="header-button-link">
                        <?php if (is_plugin_active('digits/digit.php')) : ?>
                            <?php
                            if (is_user_logged_in()) { ?>
                                <div class="auth-holder">

                                    <a href="
                                    <?php if (is_plugin_active('tutor/tutor.php')) : ?>
                                        #
                                    <?php else : ?>
                                        <?php echo get_permalink(get_option('woocommerce_myaccount_page_id')) ?>
                                    <?php endif; ?>
  
                                    " class="btn btn-outline auth-drop-opener">
                                        <?php
                                        global $current_user;
                                echo get_avatar($current_user->ID, 30);
                                ?>
                                        <span class="first"><?php
                                                    echo $current_user->display_name ?></span>
                                    </a>
                                    <div class="auth-drop">
                                        <?php if (is_plugin_active('tutor/tutor.php')) : ?>
                                            <?php
                                    $user_id = get_current_user_id();
                                            $user = get_user_by('ID', $user_id);
                                            $dashboard_page_slug = '';
                                            $dashboard_page_name = '';
                                            if (isset($wp_query->query_vars['tutor_dashboard_page']) && $wp_query->query_vars['tutor_dashboard_page']) {
                                                $dashboard_page_slug = $wp_query->query_vars['tutor_dashboard_page'];
                                                $dashboard_page_name = $wp_query->query_vars['tutor_dashboard_page'];
                                            }
                                            /**
                                             * Getting dashboard sub pages
                                             */
                                            if (isset($wp_query->query_vars['tutor_dashboard_sub_page']) && $wp_query->query_vars['tutor_dashboard_sub_page']) {
                                                $dashboard_page_name = $wp_query->query_vars['tutor_dashboard_sub_page'];
                                                if ($dashboard_page_slug) {
                                                    $dashboard_page_name = $dashboard_page_slug . '/' . $dashboard_page_name;
                                                }
                                            }
                                            $menu_html = '<ul class="tutor-dashboard-permalinks account-dashboard gva-nav-menu listing-account-nav">';

                                            if (function_exists('tutor')) {
                                                $dashboard_pages = tutils()->tutor_dashboard_nav_ui_items();
                                                foreach ($dashboard_pages as $dashboard_key => $dashboard_page) {
                                                    $menu_title = $dashboard_page;
                                                    $menu_link = tutils()->get_tutor_dashboard_page_permalink($dashboard_key);
                                                    $separator = false;
                                                    if (is_array($dashboard_page)) {
                                                        $menu_title = tutils()->array_get('title', $dashboard_page);
                                                        //Add new menu item property "url" for custom link
                                                        if (isset($dashboard_page['url'])) {
                                                            $menu_link = $dashboard_page['url'];
                                                        }
                                                        if (isset($dashboard_page['type']) && $dashboard_page['type'] == 'separator') {
                                                            $separator = true;
                                                        }
                                                    }
                                                    if ($separator) {
                                                        $menu_html .= '<li class="tutor-dashboard-menu-divider"></li>';
                                                        if ($menu_title) {
                                                            $menu_html .= "<li class='tutor-dashboard-menu-divider-header'>{$menu_title}</li>";
                                                        }
                                                    } else {
                                                        $li_class = "tutor-dashboard-menu-{$dashboard_key}";
                                                        $menu_html .= "<li class='{$li_class} '><a href='" . $menu_link . "'> {$menu_title} </a> </li>";
                                                    }
                                                }
                                            }

                                $menu_html .= '</ul>';
                                echo($menu_html);
                                ?>
                                        <?php else : ?>
                                            <ul>
                                                <li>
                                                    <?php $account_link = get_permalink(get_option('woocommerce_myaccount_page_id')); ?>
                                                    <a href="<?php echo esc_url($account_link) ?>">
                                                        <i class="fal fa-user"></i>
                                                        <span>پیشخوان</span>
                                                    </a>
                                                    <?php if (class_exists('WeDevs_Dokan')) : ?>
                                                        <?php if (dokan_is_user_seller(get_current_user_id())) : ?>
                                                            <a href="<?php echo dokan_get_navigation_url() ?>">
                                                                <i class="fal fa-users"></i>
                                                                <?php if ($file_store_status) : ?>
                                                                    <span>داشبورد فروشندگان</span>
                                                                <?php else : ?>
                                                                    <span>داشبورد مدرسان</span>
                                                                <?php endif; ?>
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    <a href="<?php echo wc_get_page_permalink('myaccount') ?>orders/">
                                                        <i class="fal fa-shopping-bag"></i>
                                                        <span>سفارش ها</span>
                                                    </a>

                                                    <a href="<?php echo wc_get_page_permalink('myaccount') ?>edit-account/">
                                                        <i class="fal fa-user-edit"></i>
                                                        <span>ویرایش حساب</span>
                                                    </a>

                                                    <?php if (is_plugin_active('woo-wallet/woo-wallet.php')) : ?>
                                                        <a href="<?php echo wc_get_page_permalink('myaccount') ?>woo-wallet/">
                                                            <i class="fal fa-wallet"></i>
                                                            <span>کیف پول: <?php echo woo_wallet()->wallet->get_wallet_balance(get_current_user_id()); ?></span>
                                                        </a>
                                                    <?php endif; ?>

                                                    <a href="<?php echo wc_logout_url() ?>">
                                                        <i class="fal fa-sign-out logout"></i>
                                                        <span>خروج</span>
                                                    </a>
                                                </li>
                                            </ul>
                                        <?php endif; ?>

                                    </div>
                                </div>
                            <?php } else { ?>
                                <div style="margin-left: 8px">
                                    <?php echo do_shortcode('[dm-modal]'); ?>
                                </div>
                            <?php } ?>
                        <?php else : ?>
                            <?php if ($header_button_type == 'dropdown') : ?>

                                <?php
                                if (is_user_logged_in()) { ?>
                                    <div class="auth-holder">

                                        <a href="
                                        
                                        <?php if (is_plugin_active('tutor/tutor.php')) : ?>
                                        #
                                    <?php else : ?>
                                        <?php echo get_permalink(get_option('woocommerce_myaccount_page_id')) ?>
                                    <?php endif; ?>

                                        " class="btn btn-outline auth-drop-opener">
                                            <?php
                                global $current_user;
                                    echo get_avatar($current_user->ID, 30);
                                    ?>
                                            <span class="first"><?php
                                                        echo $current_user->display_name ?></span>
                                        </a>

                                        <div class="auth-drop">
                                            <?php if (is_plugin_active('tutor/tutor.php')) : ?>
                                                <?php
                                        $user_id = get_current_user_id();
                                                $user = get_user_by('ID', $user_id);
                                                $dashboard_page_slug = '';
                                                $dashboard_page_name = '';
                                                if (isset($wp_query->query_vars['tutor_dashboard_page']) && $wp_query->query_vars['tutor_dashboard_page']) {
                                                    $dashboard_page_slug = $wp_query->query_vars['tutor_dashboard_page'];
                                                    $dashboard_page_name = $wp_query->query_vars['tutor_dashboard_page'];
                                                }
                                                /**
                                                 * Getting dashboard sub pages
                                                 */
                                                if (isset($wp_query->query_vars['tutor_dashboard_sub_page']) && $wp_query->query_vars['tutor_dashboard_sub_page']) {
                                                    $dashboard_page_name = $wp_query->query_vars['tutor_dashboard_sub_page'];
                                                    if ($dashboard_page_slug) {
                                                        $dashboard_page_name = $dashboard_page_slug . '/' . $dashboard_page_name;
                                                    }
                                                }
                                                $menu_html = '<ul class="tutor-dashboard-permalinks account-dashboard gva-nav-menu listing-account-nav">';

                                                if (function_exists('tutor')) {
                                                    $dashboard_pages = tutils()->tutor_dashboard_nav_ui_items();
                                                    foreach ($dashboard_pages as $dashboard_key => $dashboard_page) {
                                                        $menu_title = $dashboard_page;
                                                        $menu_link = tutils()->get_tutor_dashboard_page_permalink($dashboard_key);
                                                        $separator = false;
                                                        if (is_array($dashboard_page)) {
                                                            $menu_title = tutils()->array_get('title', $dashboard_page);
                                                            //Add new menu item property "url" for custom link
                                                            if (isset($dashboard_page['url'])) {
                                                                $menu_link = $dashboard_page['url'];
                                                            }
                                                            if (isset($dashboard_page['type']) && $dashboard_page['type'] == 'separator') {
                                                                $separator = true;
                                                            }
                                                        }
                                                        if ($separator) {
                                                            $menu_html .= '<li class="tutor-dashboard-menu-divider"></li>';
                                                            if ($menu_title) {
                                                                $menu_html .= "<li class='tutor-dashboard-menu-divider-header'>{$menu_title}</li>";
                                                            }
                                                        } else {
                                                            $li_class = "tutor-dashboard-menu-{$dashboard_key}";
                                                            $menu_html .= "<li class='{$li_class} '><a href='" . $menu_link . "'> {$menu_title} </a> </li>";
                                                        }
                                                    }
                                                }

                                    $menu_html .= '</ul>';
                                    echo($menu_html);

                                    ?>
                                            <?php else : ?>
                                                <ul>
                                                    <li>
                                                        <?php $account_link = get_permalink(get_option('woocommerce_myaccount_page_id')); ?>
                                                        <a href="<?php echo esc_url($account_link) ?>">
                                                            <i class="fal fa-user"></i>
                                                            <span>پیشخوان</span>
                                                        </a>
                                                        <?php if (class_exists('WeDevs_Dokan')) : ?>
                                                            <?php if (dokan_is_user_seller(get_current_user_id())) : ?>
                                                                <a href="<?php echo dokan_get_navigation_url() ?>">
                                                                    <i class="fal fa-users"></i>
                                                                    <?php if ($file_store_status) : ?>
                                                                        <span>داشبورد فروشندگان</span>
                                                                    <?php else : ?>
                                                                        <span>داشبورد مدرسان</span>
                                                                    <?php endif; ?>
                                                                </a>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                        <a href="<?php echo wc_get_page_permalink('myaccount') ?>orders/">
                                                            <i class="fal fa-shopping-bag"></i>
                                                            <span>سفارش ها</span>
                                                        </a>

                                                        <a href="<?php echo wc_get_page_permalink('myaccount') ?>edit-account/">
                                                            <i class="fal fa-user-edit"></i>
                                                            <span>ویرایش حساب</span>
                                                        </a>

                                                        <?php if (is_plugin_active('woo-wallet/woo-wallet.php')) : ?>
                                                            <a href="<?php echo wc_get_page_permalink('myaccount') ?>woo-wallet/">
                                                                <i class="fal fa-wallet"></i>
                                                                <span>کیف پول: <?php echo woo_wallet()->wallet->get_wallet_balance(get_current_user_id()); ?></span>
                                                            </a>
                                                        <?php endif; ?>

                                                        <a href="<?php echo wc_logout_url() ?>">
                                                            <i class="fal fa-sign-out logout"></i>
                                                            <span>خروج</span>
                                                        </a>
                                                    </li>
                                                </ul>
                                            <?php endif; ?>

                                        </div>

                                    </div>
                                <?php } else { ?>
                                    <a href="#" class="register-modal-opener login-button btn btn-outline"><i class="fal fa-user-alt"></i>
                                        <span class="first"><?php esc_html_e('Get Started', 'emperor'); ?></span>
                                    </a>
                                <?php } ?>

                            <?php elseif ($header_button_link == 'account') : ?>
                                <?php $account_link = get_permalink(get_option('woocommerce_myaccount_page_id'));

                                if (is_user_logged_in()) { ?>
                                    <a href="<?php echo esc_url($account_link); ?>" class="login-button btn btn-outline"><i class="fal fa-user-alt"></i>
                                        <span class="first"><?php echo esc_html($header_button_custom_text_after_login); ?></span>
                                    </a>
                                <?php } else { ?>
                                    <a href="#" class="register-modal-opener login-button btn btn-outline"><i class="fal fa-user-alt"></i>
                                        <span class="first"><?php esc_html_e('Get Started', 'emperor'); ?></span>
                                    </a>
                                <?php } ?>

                            <?php else : ?>
                                <?php if (is_user_logged_in()) { ?>

                                    <a href="<?php echo esc_url($header_button_custom_link_after_login); ?>" class="login-button btn btn-outline"><i class="fal fa-user-alt"></i>
                                        <span class="first"><?php echo esc_html($header_button_custom_text_after_login); ?></span>
                                    </a>
                                <?php } else { ?>
                                    <a href="<?php echo esc_url($header_button_custom_link); ?>" class="btn btn-outline" rel="nofollow">
                                        <span class="first"><?php echo esc_html($header_button_custom_text); ?></span>
                                    </a>
                                <?php } ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <a href="#" class="mobile-nav-toggle">
                    <span class="the-icon"></span>
                </a>

            </div>

        </div>
    </header>
<?php elseif ($header_type == 'elementor') : ?>
    <header class="herowp-page-header">
        <?php

        if ($header) {
            $post = get_post($header);

            $wbp_header_default = true;
            if (class_exists('\Elementor\Plugin')) {
                if (Elementor\Plugin::instance()->db->is_built_with_elementor($header)) {
                    $wbp_header_default = false;
                }
            }
            if (!$wbp_header_default) {
                // Elementor
                if (get_post_status($header)) {
                    if (get_post_type($header) === 'herowpheader') {
                        setup_postdata($header);
                        the_content();
                    }
                }
            }
        }

        wp_reset_postdata();
    ?>
    </header>
<?php endif; ?>