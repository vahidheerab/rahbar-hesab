<?php

namespace Elementor;

if (!defined('ABSPATH')) exit;

class herowp_Widget_Product_Rate extends Widget_Base
{

    public function get_name()
    {
        return 'product_rate';
    }

    public function get_title()
    {
        return esc_html__('امتیاز محصول (کوچک)', 'emperor');
    }

    public function get_icon()
    {
        return 'eicon-product-images';
    }

    public function get_categories()
    {
        return ['emperor-product-elements'];
    }

    protected function _register_controls()
    {

    }

    protected function render($instance = [])
    {
        global $product;
        ?>

        <div class="product-rate-el">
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

        <?php
    }
}

Plugin::instance()->widgets_manager->register_widget_type(new herowp_Widget_Product_Rate);