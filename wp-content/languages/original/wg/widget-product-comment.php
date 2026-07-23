<?php

namespace Elementor;

if (!defined('ABSPATH')) exit;

class herowp_Widget_Product_Comment extends Widget_Base
{

    public function get_name()
    {
        return 'product_comment';
    }

    public function get_title()
    {
        return esc_html__('نظرات', 'emperor');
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

        if ( ! comments_open() ) {
            return;
        }

        ?>

               <div class="product-comment-el">
                   <?php comments_template(); ?>
               </div>

        <?php
    }
}

Plugin::instance()->widgets_manager->register_widget_type(new herowp_Widget_Product_Comment);