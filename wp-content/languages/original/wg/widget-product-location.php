<?php

namespace Elementor;

if (!defined('ABSPATH')) exit;

class herowp_Widget_Product_Location extends Widget_Base
{

    public function get_name()
    {
        return 'product_location';
    }

    public function get_title()
    {
        return esc_html__('محل (برگزاری) محصول', 'emperor');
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
        $prefix = '_herowp_';
        $location_google_map = get_post_meta(get_the_ID(), $prefix . 'location_google_map', true);
        ?>

        <?php if ($location_google_map) : ?>
            <div class="product-location-el">
                <?php echo($location_google_map); ?>
            </div>
        <?php endif; ?>

        <?php
    }
}

Plugin::instance()->widgets_manager->register_widget_type(new herowp_Widget_Product_Location);