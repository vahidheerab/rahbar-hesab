<?php
/**
Theme Designed By: Amir Ashrafi
Email: ah.ashrafi@yahoo.com
Author Website: herowp.ir
 */

$prefix = '_herowp_';
$post_id = get_the_ID();

$footer_type = 'default';
if (class_exists('Redux')) {
    $footer_type = herowp_option('footer_type');
}


$back_to_top = true;
$fixed_btn = false;
$header_call = true;
$custom_js = '';

if (class_exists('Redux')) {
    $back_to_top = herowp_option('scroll_top_btn');
    $fixed_btn = herowp_option('fixed_right_btn_status');
    $fixed_right_btn_title = herowp_option('fixed_right_btn_title');
    $header_call = herowp_option('header_call');
    $custom_js = herowp_option('emperor_custom_js');
}

if($footer_type == 'default') {
    $footer_selected = 'footer1';
    $footer_widgets_opt = true;
    $footer_copyrights_opt = true;

    if (class_exists('Redux')) {
        $footer_selected = herowp_option('footer_selected');
        $footer_widgets_opt = herowp_option('footer_widgets');
        $footer_copyrights_opt = herowp_option('disable_copyrights');
    }
} elseif ($footer_type == 'elementor') {
    $footer = false;
    if (!empty(herowp_option('herowp-footer'))) {
        $footer = herowp_option('herowp-footer');
    }
    if ((get_post_type() == 'page' || get_post_type() == 'product') && get_post_meta(get_the_ID(), $prefix . 'herowp-page-footer', true)) {
        $footer = get_post_meta(get_the_ID(), $prefix . 'herowp-page-footer', true);
    }
    if ($footer == 'disable') {
        $footer = false;
    }
}


?>
<?php if (herowp_needs_footer()): ?>

    <?php if ($footer_type == 'default'): ?>

        <footer id="footer" class="site-footer <?php echo $footer_selected != 'footer1' ? 'footer2' : '' ?>">

            <?php if ($footer_widgets_opt) {
                get_template_part('inc/templates/footer-widgets');
            } ?>

            <?php if ($footer_copyrights_opt) {
                get_template_part('inc/templates/footer-copyrights');
            } ?>

        </footer>

    <?php elseif ($footer_type == 'elementor'): ?>

        <footer class="herowp-page-footer">
            <?php

            if ($footer) {

                $post = get_post($footer);


                $wbp_footer_default = true;
                if (class_exists('\Elementor\Plugin')) {
                    if (Elementor\Plugin::instance()->db->is_built_with_elementor($footer)) {
                        $wbp_footer_default = false;
                    }
                }
                if (!$wbp_footer_default) {
                    // Elementor
                    if (get_post_status($footer)) {
                        if (get_post_type($footer) === 'herowpfooter') {
                            setup_postdata($footer);
                            the_content();
                        }
                    }
                }

                wp_reset_postdata();
                $cpost = the_post();
            }
        ?>
        </footer>

    <?php endif; ?>

<?php endif; ?>


<?php if ($back_to_top) : ?>
    <a id="back-to-top" class="back-to-top">
        <i class="fal fa-chevron-up"></i>
    </a>
<?php endif; ?>

<?php if($fixed_btn): ?>
    <div class="fixed-contact-button">
        <a href="#" class="icon advice-modal-opener" data-modal="contact"><i class="fal fa-phone "></i></a>
        <div class="tooltip"><?php echo $fixed_right_btn_title ?></div>
    </div>
<?php endif; ?>

<?php if ($fixed_btn || $header_call) : ?>
    <?php
    get_template_part('/woocommerce/advice-modal');
    ?>
<?php endif; ?>

<?php if ((isset($custom_js)) && strlen($custom_js) > 0) : ?>
    <script type="text/javascript">
        <?php echo $custom_js; ?>
    </script>
<?php endif; ?>

<?php wp_footer(); ?>

</body>
</html>