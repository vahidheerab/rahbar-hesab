<?php

namespace Elementor;

if (!defined('ABSPATH')) exit;

class herowp_Widget_Product_Shortlink extends Widget_Base
{

    public function get_name()
    {
        return 'product_shortlink';
    }

    public function get_title()
    {
        return esc_html__('لینک کوتاه محصول', 'emperor');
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
        global $post;
        ?>

        <div class="product-view-el">
            <div class="short-url-box">
                <input type="text" class="short-url-link"
                       value="<?php echo get_bloginfo('url') . "/?p=" . $post->ID; ?>" id="myInput">
            </div>
        </div>

        <?php
    }
}

Plugin::instance()->widgets_manager->register_widget_type(new herowp_Widget_Product_Shortlink);