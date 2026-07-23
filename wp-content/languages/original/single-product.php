<?php
/**
 * Theme Designed By: Herowp
 * Email: ah.ashrafi@yahoo.com
 * Author Website: https://www.rtl-theme.com/user-profile/ah-ashrafi/
 */

get_header();

$prefix = '_herowp_';
global $product;
$product_page_style = get_post_meta($product->get_id(), $prefix . 'emperor_single_product_style', true);

?>

<?php if ($product_page_style == 'elementor'): ?>
    <div class="product-elementor-holder">
        <?php get_template_part('/woocommerce/content-single-product'); ?>
    </div>
<?php else: ?>
    <div class="main-page-content default-margin" id="content">

        <div class="site-content-inner container" role="main">
            <?php get_template_part('/woocommerce/content-single-product'); ?>
        </div>

    </div>
<?php endif; ?>


<?php get_footer(); ?>
