<?php

namespace Elementor;

if (!defined('ABSPATH')) exit;

class herowp_Widget_Product_Desc extends Widget_Base
{

    public function get_name()
    {
        return 'product_desc';
    }

    public function get_title()
    {
        return esc_html__('توضیح کوتاه محصول', 'emperor');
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
        $this->start_controls_section(
            'product_desc_section',
            [
                'label' => esc_html__('توضیح کوتاه محصول', 'emperor'),
                'type' => Controls_Manager::SECTION,
            ]
        );


        $this->add_control(
            'size',
            [
                'label' => __( 'سایز', 'emperor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '14',
                'selectors' => [
                    '{{WRAPPER}} .product-desc-el p' => 'font-size: {{VALUE}}px !important;',
                ],
            ]
        );


        $this->add_control(
            'color',
            [
                'label' => __( 'رنگ', 'emperor' ),
                'type' => Controls_Manager::COLOR,
                'default' => '#7b868a',
                'selectors' => [
                    '{{WRAPPER}} .product-desc-el p' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'wight',
            [
                'label' => __( 'ضخامت', 'emperor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '400',
                'selectors' => [
                    '{{WRAPPER}} .product-desc-el p' => 'font-weight: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render($instance = [])
    {
        ?>

        <div class="product-desc-el">
            <?php the_excerpt() ?>
        </div>

        <?php
    }
}

Plugin::instance()->widgets_manager->register_widget_type(new herowp_Widget_Product_Desc);