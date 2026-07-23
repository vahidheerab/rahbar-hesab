<?php
/**
 * Theme functions and definitions
 *
 * @package HelloElementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'HELLO_ELEMENTOR_VERSION', '3.4.9' );
define( 'EHP_THEME_SLUG', 'hello-elementor' );

define( 'HELLO_THEME_PATH', get_template_directory() );
define( 'HELLO_THEME_URL', get_template_directory_uri() );
define( 'HELLO_THEME_ASSETS_PATH', HELLO_THEME_PATH . '/assets/' );
define( 'HELLO_THEME_ASSETS_URL', HELLO_THEME_URL . '/assets/' );
define( 'HELLO_THEME_SCRIPTS_PATH', HELLO_THEME_ASSETS_PATH . 'js/' );
define( 'HELLO_THEME_SCRIPTS_URL', HELLO_THEME_ASSETS_URL . 'js/' );
define( 'HELLO_THEME_STYLE_PATH', HELLO_THEME_ASSETS_PATH . 'css/' );
define( 'HELLO_THEME_STYLE_URL', HELLO_THEME_ASSETS_URL . 'css/' );
define( 'HELLO_THEME_IMAGES_PATH', HELLO_THEME_ASSETS_PATH . 'images/' );
define( 'HELLO_THEME_IMAGES_URL', HELLO_THEME_ASSETS_URL . 'images/' );

if ( ! isset( $content_width ) ) {
	$content_width = 800; // Pixels.
}

if ( ! function_exists( 'hello_elementor_setup' ) ) {
	/**
	 * Set up theme support.
	 *
	 * @return void
	 */
	function hello_elementor_setup() {
		if ( is_admin() ) {
			hello_maybe_update_theme_version_in_db();
		}

		if ( apply_filters( 'hello_elementor_register_menus', true ) ) {
			register_nav_menus( [ 'menu-1' => esc_html__( 'Header', 'hello-elementor' ) ] );
			register_nav_menus( [ 'menu-2' => esc_html__( 'Footer', 'hello-elementor' ) ] );
		}

		if ( apply_filters( 'hello_elementor_post_type_support', true ) ) {
			add_post_type_support( 'page', 'excerpt' );
		}

		if ( apply_filters( 'hello_elementor_add_theme_support', true ) ) {
			add_theme_support( 'post-thumbnails' );
			add_theme_support( 'automatic-feed-links' );
			add_theme_support( 'title-tag' );
			add_theme_support(
				'html5',
				[
					'search-form',
					'comment-form',
					'comment-list',
					'gallery',
					'caption',
					'script',
					'style',
					'navigation-widgets',
				]
			);
			add_theme_support(
				'custom-logo',
				[
					'height'      => 100,
					'width'       => 350,
					'flex-height' => true,
					'flex-width'  => true,
				]
			);
			add_theme_support( 'align-wide' );
			add_theme_support( 'responsive-embeds' );

			/*
			 * Editor Styles
			 */
			add_theme_support( 'editor-styles' );
			add_editor_style( 'assets/css/editor-styles.css' );

			/*
			 * WooCommerce.
			 */
			if ( apply_filters( 'hello_elementor_add_woocommerce_support', true ) ) {
				// WooCommerce in general.
				add_theme_support( 'woocommerce' );
				// Enabling WooCommerce product gallery features (are off by default since WC 3.0.0).
				// zoom.
				add_theme_support( 'wc-product-gallery-zoom' );
				// lightbox.
				add_theme_support( 'wc-product-gallery-lightbox' );
				// swipe.
				add_theme_support( 'wc-product-gallery-slider' );
			}
		}
	}
}
add_action( 'after_setup_theme', 'hello_elementor_setup' );

function hello_maybe_update_theme_version_in_db() {
	$theme_version_option_name = 'hello_theme_version';
	// The theme version saved in the database.
	$hello_theme_db_version = get_option( $theme_version_option_name );

	// If the 'hello_theme_version' option does not exist in the DB, or the version needs to be updated, do the update.
	if ( ! $hello_theme_db_version || version_compare( $hello_theme_db_version, HELLO_ELEMENTOR_VERSION, '<' ) ) {
		update_option( $theme_version_option_name, HELLO_ELEMENTOR_VERSION );
	}
}

if ( ! function_exists( 'hello_elementor_display_header_footer' ) ) {
	/**
	 * Check whether to display header footer.
	 *
	 * @return bool
	 */
	function hello_elementor_display_header_footer() {
		$hello_elementor_header_footer = true;

		return apply_filters( 'hello_elementor_header_footer', $hello_elementor_header_footer );
	}
}

if ( ! function_exists( 'hello_elementor_scripts_styles' ) ) {
	/**
	 * Theme Scripts & Styles.
	 *
	 * @return void
	 */
	function hello_elementor_scripts_styles() {
		if ( apply_filters( 'hello_elementor_enqueue_style', true ) ) {
			wp_enqueue_style(
				'hello-elementor',
				HELLO_THEME_STYLE_URL . 'reset.css',
				[],
				HELLO_ELEMENTOR_VERSION
			);
		}

		if ( apply_filters( 'hello_elementor_enqueue_theme_style', true ) ) {
			wp_enqueue_style(
				'hello-elementor-theme-style',
				HELLO_THEME_STYLE_URL . 'theme.css',
				[],
				HELLO_ELEMENTOR_VERSION
			);
		}

		if ( hello_elementor_display_header_footer() ) {
			wp_enqueue_style(
				'hello-elementor-header-footer',
				HELLO_THEME_STYLE_URL . 'header-footer.css',
				[],
				HELLO_ELEMENTOR_VERSION
			);
		}
	}
}
add_action( 'wp_enqueue_scripts', 'hello_elementor_scripts_styles' );

if ( ! function_exists( 'hello_elementor_register_elementor_locations' ) ) {
	/**
	 * Register Elementor Locations.
	 *
	 * @param ElementorPro\Modules\ThemeBuilder\Classes\Locations_Manager $elementor_theme_manager theme manager.
	 *
	 * @return void
	 */
	function hello_elementor_register_elementor_locations( $elementor_theme_manager ) {
		if ( apply_filters( 'hello_elementor_register_elementor_locations', true ) ) {
			$elementor_theme_manager->register_all_core_location();
		}
	}
}
add_action( 'elementor/theme/register_locations', 'hello_elementor_register_elementor_locations' );

if ( ! function_exists( 'hello_elementor_content_width' ) ) {
	/**
	 * Set default content width.
	 *
	 * @return void
	 */
	function hello_elementor_content_width() {
		$GLOBALS['content_width'] = apply_filters( 'hello_elementor_content_width', 800 );
	}
}
add_action( 'after_setup_theme', 'hello_elementor_content_width', 0 );

if ( ! function_exists( 'hello_elementor_add_description_meta_tag' ) ) {
	/**
	 * Add description meta tag with excerpt text.
	 *
	 * @return void
	 */
	function hello_elementor_add_description_meta_tag() {
		if ( ! apply_filters( 'hello_elementor_description_meta_tag', true ) ) {
			return;
		}

		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		if ( empty( $post->post_excerpt ) ) {
			return;
		}

		echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $post->post_excerpt ) ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'hello_elementor_add_description_meta_tag' );

// Settings page
require get_template_directory() . '/includes/settings-functions.php';

// Header & footer styling option, inside Elementor
require get_template_directory() . '/includes/elementor-functions.php';

if ( ! function_exists( 'hello_elementor_customizer' ) ) {
	// Customizer controls
	function hello_elementor_customizer() {
		if ( ! is_customize_preview() ) {
			return;
		}

		if ( ! hello_elementor_display_header_footer() ) {
			return;
		}

		require get_template_directory() . '/includes/customizer-functions.php';
	}
}
add_action( 'init', 'hello_elementor_customizer' );

if ( ! function_exists( 'hello_elementor_check_hide_title' ) ) {
	/**
	 * Check whether to display the page title.
	 *
	 * @param bool $val default value.
	 *
	 * @return bool
	 */
	function hello_elementor_check_hide_title( $val ) {
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			$current_doc = Elementor\Plugin::instance()->documents->get( get_the_ID() );
			if ( $current_doc && 'yes' === $current_doc->get_settings( 'hide_title' ) ) {
				$val = false;
			}
		}
		return $val;
	}
}
add_filter( 'hello_elementor_page_title', 'hello_elementor_check_hide_title' );

/**
 * BC:
 * In v2.7.0 the theme removed the `hello_elementor_body_open()` from `header.php` replacing it with `wp_body_open()`.
 * The following code prevents fatal errors in child themes that still use this function.
 */
if ( ! function_exists( 'hello_elementor_body_open' ) ) {
	function hello_elementor_body_open() {
		wp_body_open();
	}
}

require HELLO_THEME_PATH . '/theme.php';

HelloTheme\Theme::instance();










/**
 * به محصولات ووکامرس افزودن متاباکس
 کلید = ha_list
 */


add_action('add_meta_boxes', 'add_ha_list_metabox');
function add_ha_list_metabox() {
    add_meta_box(
        'ha_list_metabox',
        'سرفصل‌های دوره',
        'render_ha_list_metabox',
        'product',
        'normal',
        'high'
    );
}

function render_ha_list_metabox($post) {
   
    wp_nonce_field('ha_list_metabox_save', 'ha_list_metabox_nonce');
    
    $value = get_post_meta($post->ID, 'ha_list', true);

    wp_editor($value, 'ha_list_editor', array(
        'textarea_name' => 'ha_list_editor',
        'textarea_rows' => 10,
        'media_buttons' => true,
        'teeny'         => false,
        'tinymce'       => true
    ));
}

add_action('save_post_product', 'save_ha_list_metabox', 10, 2);
function save_ha_list_metabox($post_id, $post) {
    if (!isset($_POST['ha_list_metabox_nonce']) || 
        !wp_verify_nonce($_POST['ha_list_metabox_nonce'], 'ha_list_metabox_save')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if ('product' !== $post->post_type) {
        return;
    }

    if (isset($_POST['ha_list_editor'])) {
        $content = wp_kses_post($_POST['ha_list_editor']);
        if (!empty($content)) {
            update_post_meta($post_id, 'ha_list', $content);
        } else {
            delete_post_meta($post_id, 'ha_list');
        }
    } else {
        delete_post_meta($post_id, 'ha_list');
    }
}

add_shortcode('ha_list', 'ha_list_shortcode_handler');
function ha_list_shortcode_handler($atts) {

    if (!is_singular('product')) {
        return '';
    }

    global $post;

    static $is_rendering = false;
    if ($is_rendering) {
        return '';
    }
    
    $is_rendering = true;

    $raw_content = get_post_meta($post->ID, 'ha_list', true);
    if (empty($raw_content)) {
        $is_rendering = false;
        return '';
    }

    $content = wptexturize($raw_content);
    $content = wpautop($content);
    $content = shortcode_unautop($content);
    $content = wp_filter_content_tags($content);
    $content = do_shortcode($content);
    $content = convert_smilies($content);
    $is_rendering = false;  
    return $content;
}

/**
 * پایان متاباکس

 */


/**
 * افزودن متاباکس مدت زمان ویدیو 
 * کلید: time_video
 */

add_action('add_meta_boxes', 'add_time_video_metabox');
function add_time_video_metabox() {
    add_meta_box(
        'time_video_metabox',
        'مدت زمان ویدیو (ساعت)',
        'render_time_video_metabox',
        'product',
        'side',
        'default'
    );
}

function render_time_video_metabox($post) {
    wp_nonce_field('time_video_metabox_action', 'time_video_metabox_nonce');
    
    $value = get_post_meta($post->ID, 'time_video', true);
    echo '<label for="time_video">مثلاً: ۹۰</label>';
    echo '<input type="number" id="time_video" name="time_video" value="' . esc_attr($value) . '" style="width:100%;" min="0" step="0.5" />';
}

add_action('save_post_product', 'save_time_video_metabox');
function save_time_video_metabox($post_id) {
    if (!isset($_POST['time_video_metabox_nonce']) || 
        !wp_verify_nonce($_POST['time_video_metabox_nonce'], 'time_video_metabox_action')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_product', $post_id)) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (isset($_POST['time_video'])) {
        $value = sanitize_text_field($_POST['time_video']);
        update_post_meta($post_id, 'time_video', $value);
    } else {
        delete_post_meta($post_id, 'time_video');
    }
}

/**
 * متاباکس تعداد جلسات  
 * کلید: jalasat
 */
add_action('add_meta_boxes', 'add_jalasat_metabox');
function add_jalasat_metabox() {
    add_meta_box(
        'jalasat_metabox',
        'تعداد جلسات دوره',
        'render_jalasat_metabox',
        'product',
        'side',
        'default'
    );
}

function render_jalasat_metabox($post) {
    wp_nonce_field('jalasat_metabox_action', 'jalasat_metabox_nonce');
    
    $value = get_post_meta($post->ID, 'jalasat', true);
    echo '<label for="jalasat">مثلاً: ۸ جلسه</label>';
    echo '<input type="number" id="jalasat" name="jalasat" value="' . esc_attr($value) . '" style="width:100%;" min="0" step="1" />';
}

add_action('save_post_product', 'save_jalasat_metabox');
function save_jalasat_metabox($post_id) {
    if (!isset($_POST['jalasat_metabox_nonce']) || 
        !wp_verify_nonce($_POST['jalasat_metabox_nonce'], 'jalasat_metabox_action')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_product', $post_id)) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }


    if (isset($_POST['jalasat'])) {
        $value = sanitize_text_field($_POST['jalasat']);
        update_post_meta($post_id, 'jalasat', $value);
    } else {
        delete_post_meta($post_id, 'jalasat');
    }
}


/**
 *   جلسات پایان متاباکس
 */

/**


/**
 * محاسبه و ذخیره درصد تخفیف محصول
 * کلید: discount_percentage
 */
function fb_calculate_discount_percentage($product_id) {
    static $processing = [];
    if (isset($processing[$product_id])) {
        return;
    }
    $processing[$product_id] = true;

    $transient_key = 'fb_discount_lock_' . $product_id;
    if (get_transient($transient_key)) {
        unset($processing[$product_id]);
        return;
    }
    set_transient($transient_key, true, 1);

    $product = wc_get_product($product_id);

    if (!$product) {
        unset($processing[$product_id]);
        return;
    }

    if ($product->is_type('variation')) {
        $parent_id = $product->get_parent_id();
        
        if (!$parent_id) {
            unset($processing[$product_id]);
            return;
        }
        
        $product_id = $parent_id;
        $product = wc_get_product($product_id);
        
        if (!$product) {
            unset($processing[$product_id]);
            return;
        }
    }

    if ($product->is_type('variable')) {
        $variation_ids = $product->get_children(['post_status' => 'publish']);
        $max_discount_percentage = 0;

        if (count($variation_ids) > 200) {
            global $wpdb;
            
            $ids_placeholder = implode(',', array_fill(0, count($variation_ids), '%d'));
            
            $results = $wpdb->get_results($wpdb->prepare("
                SELECT 
                    p.ID,
                    MAX(CAST(pm1.meta_value AS DECIMAL(10,2))) as regular_price,
                    MAX(CAST(pm2.meta_value AS DECIMAL(10,2))) as sale_price,
                    MAX(pm3.meta_value) as stock_status
                FROM {$wpdb->posts} p
                LEFT JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_regular_price'
                LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_sale_price'
                LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_stock_status'
                WHERE p.ID IN ($ids_placeholder)
                GROUP BY p.ID
            ", ...$variation_ids));

            foreach ($results as $row) {
                if ($row->stock_status !== 'instock') {
                    continue;
                }

                $regular_price = (float) $row->regular_price;
                $sale_price = (float) $row->sale_price;

                if ($sale_price > 0 && $regular_price > 0 && $regular_price > $sale_price) {
                    $discount_percentage = round((($regular_price - $sale_price) / $regular_price) * 100);

                    if ($discount_percentage > $max_discount_percentage) {
                        $max_discount_percentage = $discount_percentage;
                    }
                }
            }
        } else {
            foreach ($variation_ids as $variation_id) {
                $variation_product = wc_get_product($variation_id);
                
                if (!$variation_product || !$variation_product->is_in_stock()) {
                    continue;
                }

                $regular_price = (float) $variation_product->get_regular_price();
                $sale_price = (float) $variation_product->get_sale_price();

                if ($sale_price > 0 && $regular_price > 0 && $regular_price > $sale_price) {
                    $discount_percentage = round((($regular_price - $sale_price) / $regular_price) * 100);

                    if ($discount_percentage > $max_discount_percentage) {
                        $max_discount_percentage = $discount_percentage;
                    }
                }
            }
        }

        if ($max_discount_percentage > 0) {
            update_post_meta($product_id, 'discount_percentage', $max_discount_percentage);
        } else {
            delete_post_meta($product_id, 'discount_percentage');
        }

    } else {
        if ($product->is_in_stock()) {
            $regular_price = (float) $product->get_regular_price();
            $sale_price = (float) $product->get_sale_price();

            if ($sale_price > 0 && $regular_price > 0 && $regular_price > $sale_price) {
                $discount_percentage = round((($regular_price - $sale_price) / $regular_price) * 100);
                update_post_meta($product_id, 'discount_percentage', $discount_percentage);
            } else {
                delete_post_meta($product_id, 'discount_percentage');
            }
        } else {
            delete_post_meta($product_id, 'discount_percentage');
        }
    }

    unset($processing[$product_id]);
}

add_action('woocommerce_update_product', 'fb_calculate_discount_percentage', 10, 1);

add_action('woocommerce_update_product_variation', 'fb_calculate_discount_percentage', 10, 1);

add_action('woocommerce_new_product', 'fb_calculate_discount_percentage', 10, 1);

add_action('woocommerce_product_set_stock_status', 'fb_calculate_discount_percentage', 10, 1);

add_action('woocommerce_variation_set_stock_status', 'fb_sync_variation_stock_change', 10, 3);

function fb_sync_variation_stock_change($variation_id, $stock_status, $product) {
    if ($product && $product->is_type('variation')) {
        $parent_id = $product->get_parent_id();
        if ($parent_id) {
            fb_calculate_discount_percentage($parent_id);
        }
    }
}

add_action('woocommerce_before_delete_product_variation', 'fb_sync_on_variation_delete', 10, 1);

function fb_sync_on_variation_delete($variation_id) {
    $variation = wc_get_product($variation_id);
    if ($variation) {
        $parent_id = $variation->get_parent_id();
        if ($parent_id) {
            fb_calculate_discount_percentage($parent_id);
        }
    }
}


/**
 *   ویدیو نمایش متاباکس در محصول و پست تایپ
* شورت کد   [reza_video_player]
 */

add_action('add_meta_boxes', 'reza_add_video_metabox');
function reza_add_video_metabox() {
    $post_types = ['product', 'qa'];

    foreach ($post_types as $type) {
        add_meta_box(
            'reza_video_metabox',
            '🎬 ویدیو هاست دانلود + تصویر کاور',
            'reza_video_metabox_callback',
            $type,
            'normal',
            'high'
        );
    }
}

function reza_video_metabox_callback($post) {
    wp_nonce_field('reza_video_meta_nonce', 'reza_video_meta_nonce_field');

    $video_url = get_post_meta($post->ID, 'reza_video_url', true);
    $poster_url = get_post_meta($post->ID, 'reza_video_poster', true);
    ?>
    <p>
        <label for="reza_video_url">🔗 لینک ویدیو:</label><br>
        <input type="url" name="reza_video_url" id="reza_video_url" value="<?php echo esc_attr($video_url); ?>" style="width:100%;" placeholder="https://example.com/video.mp4">
    </p>
    <p>
        <label for="reza_video_poster">🖼️ لینک تصویر کاور:</label><br>
        <input type="url" name="reza_video_poster" id="reza_video_poster" value="<?php echo esc_attr($poster_url); ?>" style="width:100%;" placeholder="https://example.com/poster.jpg">
    </p>
    <?php
}

add_action('save_post_product', 'reza_save_video_meta_product');
function reza_save_video_meta_product($post_id) {
    reza_save_video_meta($post_id);
}

add_action('save_post_qa', 'reza_save_video_meta_qa');
function reza_save_video_meta_qa($post_id) {
    reza_save_video_meta($post_id);
}

function reza_save_video_meta($post_id) {
   
    if (!isset($_POST['reza_video_meta_nonce_field']) || 
        !wp_verify_nonce($_POST['reza_video_meta_nonce_field'], 'reza_video_meta_nonce')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (isset($_POST['reza_video_url']) && !empty($_POST['reza_video_url'])) {
        update_post_meta($post_id, 'reza_video_url', esc_url_raw($_POST['reza_video_url']));
    } else {
        delete_post_meta($post_id, 'reza_video_url');
    }

    if (isset($_POST['reza_video_poster']) && !empty($_POST['reza_video_poster'])) {
        update_post_meta($post_id, 'reza_video_poster', esc_url_raw($_POST['reza_video_poster']));
    } else {
        delete_post_meta($post_id, 'reza_video_poster');
    }
}

add_shortcode('reza_video_player', 'reza_video_player_shortcode');
function reza_video_player_shortcode($atts) {
   
    if (!is_singular(['product', 'qa'])) {
        return '';
    }

    $post_id = get_the_ID();
    if (!$post_id) {
        return '';
    }

    $video_url = get_post_meta($post_id, 'reza_video_url', true);

    if (empty($video_url)) {
        return '';
    }

    $poster_url = get_post_meta($post_id, 'reza_video_poster', true);

    return wp_video_shortcode([
        'src'    => esc_url($video_url),
        'poster' => !empty($poster_url) ? esc_url($poster_url) : '',
        'width'  => 720,
        'height' => 400,
    ]);
}


/**
 *   پست تایپ تالار فقط با برچسب
 */
function hamid_register_qa_post_type() {
    $labels = array(
        'name' => 'کافه سوال رهبر حساب',
        'singular_name' => 'پرسش',
        'menu_name' => 'تالار گفتمان',
        'name_admin_bar' => 'پرسش جدید',
        'add_new' => 'افزودن پرسش',
        'add_new_item' => 'افزودن پرسش جدید',
        'new_item' => 'پرسش جدید',
        'edit_item' => 'ویرایش پرسش',
        'view_item' => 'مشاهده پرسش',
        'all_items' => 'همه پرسش‌ها',
        'search_items' => 'جستجوی پرسش‌ها',
        'not_found' => 'چیزی پیدا نشد.',
        'not_found_in_trash' => 'در زباله‌دان چیزی نیست.',
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-editor-help',
        'rewrite' => array('slug' => 'questions'),
        'supports' => array('title', 'editor', 'author', 'thumbnail', 'comments'),
        'taxonomies' => array('post_tag'), // فقط برچسب
        'show_in_rest' => true,
    );

    register_post_type('qa', $args);
}
add_action('init', 'hamid_register_qa_post_type');

/**
 * متاباکس جواب پست تایپ تالار
 * شورت کد: [qa_answer]
 */
add_action('add_meta_boxes', 'hamid_add_answer_metabox');
function hamid_add_answer_metabox() {
    add_meta_box(
        'qa_answer_metabox',
        'جواب پرسش‌ها',
        'hamid_render_answer_metabox',
        'qa',       // پست تایپ هدف
        'normal',
        'high'
    );
}

function hamid_render_answer_metabox($post) {
    $answer = get_post_meta($post->ID, '_qa_answer', true);
    wp_nonce_field('hamid_save_answer_metabox', 'hamid_answer_nonce');

    wp_editor(
        $answer, // مقدار ذخیره‌شده قبلی
        'qa_answer_editor',
        [
            'textarea_name' => 'qa_answer',
            'media_buttons' => true,
            'textarea_rows' => 10,
            'tinymce' => true
        ]
    );
}

add_action('save_post_qa', 'hamid_save_answer_metabox');
function hamid_save_answer_metabox($post_id) {
    // امنیت
    if (!isset($_POST['hamid_answer_nonce']) || !wp_verify_nonce($_POST['hamid_answer_nonce'], 'hamid_save_answer_metabox')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    if (isset($_POST['qa_answer'])) {
        // اینجا می‌تونی wp_kses_post نگه داری یا خام ذخیره کنی
        update_post_meta($post_id, '_qa_answer', wp_kses_post($_POST['qa_answer']));
    }
}

add_shortcode('qa_answer', function($atts = []) {
    if (!is_singular('qa')) return '';
    global $post;
    $content = get_post_meta($post->ID, '_qa_answer', true);
    return wpautop(wp_kses_post($content));
});




/**
تبدیل صفر به رایگان در محصول *   
 */
add_filter( 'woocommerce_get_price_html', 'rahbarhesab_free_price_label', 100, 2 );
function rahbarhesab_free_price_label( $price, $product ) {
    if ( $product->get_price() == 0 ) {
        return '<span class="free-price">رایگان</span>';
    }
    return $price;
}

// فعال‌سازی فیلد نام نویسنده در Quick Edit برای محصولات
function add_author_support_to_products() {
    add_post_type_support( 'product', 'author' );
}
add_action( 'init', 'add_author_support_to_products' );







/**
 * #------------------------------------------------------------------------
 * # [LAW CPT] :: کتابخانه قوانین
 * #------------------------------------------------------------------------
 * # @author Reza Askari
 * # @version 5.0.2
 * #------------------------------------------------------------------------
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'LL_POST_TYPE',    'law_library' );
define( 'LL_TAX_CAT',      'law_category' );
define( 'LL_TAX_TAG',      'law_tag' );
define( 'LL_BASE_SLUG',    'laws' );
define( 'LL_VERSION',      '5.0.2' );
define( 'LL_CACHE_GROUP',  'law_library' );
define( 'LL_CACHE_TTL',    86400 );

add_action( 'init', 'll_register_content_types', 0 );

function ll_register_content_types() {
    register_post_type( LL_POST_TYPE, array(
        'labels'             => array(
            'name'               => 'کتابخانه قوانین',
            'singular_name'      => 'قانون',
            'menu_name'          => 'کتابخانه قوانین',
            'add_new'            => 'افزودن قانون جدید',
            'add_new_item'       => 'افزودن قانون جدید',
            'edit_item'          => 'ویرایش قانون',
            'new_item'           => 'قانون جدید',
            'view_item'          => 'مشاهده قانون',
            'view_items'         => 'مشاهده قوانین',
            'search_items'       => 'جستجوی قانون',
            'not_found'          => 'قانونی یافت نشد',
            'not_found_in_trash' => 'قانونی در زباله‌دان یافت نشد',
            'all_items'          => 'همه قوانین',
            'archives'           => 'آرشیو قوانین',
            'attributes'         => 'ویژگی‌های قانون',
            'insert_into_item'   => 'افزودن به قانون',
            'uploaded_to_this_item' => 'بارگذاری‌شده برای این قانون',
            'filter_items_list'  => 'فیلتر فهرست قوانین',
            'items_list'         => 'فهرست قوانین',
            'item_published'     => 'قانون منتشر شد.',
            'item_updated'       => 'قانون به‌روز شد.',
        ),
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'show_in_nav_menus'  => true,
        'show_in_admin_bar'  => true,
        'show_in_rest'       => true,
        'rest_base'          => 'laws',
        'menu_position'      => 26,
        'menu_icon'          => 'dashicons-book-alt',
        'capability_type'    => 'post',
        'hierarchical'       => false,
        'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' ),
        'has_archive'        => LL_BASE_SLUG,
        'rewrite'            => array(
            'slug'       => LL_BASE_SLUG,
            'with_front' => false,
            'feeds'      => true,
            'pages'      => true,
        ),
        'query_var'          => true,
        'delete_with_user'   => false,
    ) );

    register_taxonomy( LL_TAX_CAT, array( LL_POST_TYPE ), array(
        'labels'             => array(
            'name'                       => 'دسته‌بندی قوانین',
            'singular_name'              => 'دسته‌بندی قانون',
            'menu_name'                  => 'دسته‌بندی‌ها',
            'all_items'                  => 'همه دسته‌بندی‌ها',
            'edit_item'                  => 'ویرایش دسته‌بندی',
            'view_item'                  => 'مشاهده دسته‌بندی',
            'update_item'                => 'به‌روزرسانی دسته‌بندی',
            'add_new_item'               => 'افزودن دسته‌بندی جدید',
            'new_item_name'              => 'نام دسته‌بندی جدید',
            'parent_item'                => 'دسته‌بندی والد',
            'parent_item_colon'          => 'دسته‌بندی والد:',
            'search_items'               => 'جستجوی دسته‌بندی',
            'not_found'                  => 'دسته‌بندی‌ای یافت نشد',
            'back_to_items'              => '← بازگشت به دسته‌بندی‌ها',
            'no_terms'                   => 'بدون دسته‌بندی',
            'items_list'                 => 'فهرست دسته‌بندی‌ها',
            'items_list_navigation'      => 'ناوبری فهرست دسته‌بندی‌ها',
        ),
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'show_in_nav_menus'  => true,
        'show_in_rest'       => true,
        'rest_base'          => 'law-category',
        'show_admin_column'  => true,
        'hierarchical'       => true,
        'rewrite'            => array(
            'slug'         => LL_BASE_SLUG,
            'with_front'   => false,
            'hierarchical' => true,
        ),
        'query_var'          => true,
    ) );

    register_taxonomy( LL_TAX_TAG, array( LL_POST_TYPE ), array(
        'labels'             => array(
            'name'                       => 'برچسب‌های قوانین',
            'singular_name'              => 'برچسب قانون',
            'menu_name'                  => 'برچسب‌ها',
            'all_items'                  => 'همه برچسب‌ها',
            'edit_item'                  => 'ویرایش برچسب',
            'view_item'                  => 'مشاهده برچسب',
            'update_item'                => 'به‌روزرسانی برچسب',
            'add_new_item'               => 'افزودن برچسب جدید',
            'new_item_name'              => 'نام برچسب جدید',
            'search_items'               => 'جستجوی برچسب',
            'popular_items'              => 'برچسب‌های پرکاربرد',
            'separate_items_with_commas' => 'برچسب‌ها را با کاما جدا کنید',
            'add_or_remove_items'        => 'افزودن یا حذف برچسب',
            'choose_from_most_used'      => 'انتخاب از پرکاربردترین‌ها',
            'not_found'                  => 'برچسبی یافت نشد',
            'back_to_items'              => '← بازگشت به برچسب‌ها',
            'no_terms'                   => 'بدون برچسب',
            'items_list'                 => 'فهرست برچسب‌ها',
            'items_list_navigation'      => 'ناوبری فهرست برچسب‌ها',
        ),
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'show_in_nav_menus'  => true,
        'show_in_rest'       => true,
        'rest_base'          => 'law-tag',
        'show_admin_column'  => true,
        'hierarchical'       => false,
        'rewrite'            => array(
            'slug'       => 'law-tag',
            'with_front' => false,
        ),
        'query_var'          => true,
    ) );
}

function ll_cache_key( $slug ) {
    return 'law_slug_' . md5( $slug );
}

add_action( 'wp_insert_post_data', 'll_capture_old_post_slug', 10, 2 );
function ll_capture_old_post_slug( $data, $postarr ) {
    if ( isset( $data['post_type'] ) && LL_POST_TYPE === $data['post_type'] && ! empty( $postarr['ID'] ) ) {
        $old_post = get_post( $postarr['ID'] );
        if ( $old_post && LL_POST_TYPE === $old_post->post_type ) {
            set_transient( 'll_old_post_' . $postarr['ID'], $old_post->post_name, 60 );
        }
    }
    return $data;
}

add_action( 'save_post_' . LL_POST_TYPE, 'll_purge_post_cache', 10, 2 );
function ll_purge_post_cache( $post_id, $post ) {
    $slug = $post->post_name;
    wp_cache_delete( ll_cache_key( $slug ), LL_CACHE_GROUP );
    $old_slug = get_transient( 'll_old_post_' . $post_id );
    if ( $old_slug && $old_slug !== $slug ) {
        wp_cache_delete( ll_cache_key( $old_slug ), LL_CACHE_GROUP );
        delete_transient( 'll_old_post_' . $post_id );
    }
}

add_action( 'delete_post', 'll_purge_deleted_post_cache' );
function ll_purge_deleted_post_cache( $post_id ) {
    $post = get_post( $post_id );
    if ( $post && LL_POST_TYPE === $post->post_type ) {
        wp_cache_delete( ll_cache_key( $post->post_name ), LL_CACHE_GROUP );
    }
}

add_action( 'edit_terms', 'll_capture_old_term_slug', 10, 2 );
function ll_capture_old_term_slug( $term_id, $taxonomy ) {
    if ( LL_TAX_CAT === $taxonomy ) {
        $term = get_term( $term_id, $taxonomy );
        if ( $term && ! is_wp_error( $term ) ) {
            set_transient( 'll_old_term_' . $term_id, $term->slug, 60 );
        }
    }
}

add_action( 'edited_' . LL_TAX_CAT, 'll_purge_term_cache' );
function ll_purge_term_cache( $term_id ) {
    $term = get_term( $term_id, LL_TAX_CAT );
    if ( $term && ! is_wp_error( $term ) ) {
        wp_cache_delete( ll_cache_key( $term->slug ), LL_CACHE_GROUP );
        $old_slug = get_transient( 'll_old_term_' . $term_id );
        if ( $old_slug && $old_slug !== $term->slug ) {
            wp_cache_delete( ll_cache_key( $old_slug ), LL_CACHE_GROUP );
            delete_transient( 'll_old_term_' . $term_id );
        }
    }
}

add_action( 'delete_' . LL_TAX_CAT, 'll_purge_deleted_term_cache', 10, 3 );
function ll_purge_deleted_term_cache( $term_id, $tt_id, $deleted_term ) {
    if ( ! is_wp_error( $deleted_term ) ) {
        wp_cache_delete( ll_cache_key( $deleted_term->slug ), LL_CACHE_GROUP );
    }
}

add_filter( 'request', 'll_slug_resolver', 999 );
function ll_slug_resolver( $query_vars ) {
    if ( is_admin() ) {
        return $query_vars;
    }

    global $wp;
    $request_path = trim( $wp->request, '/' );

    if ( $request_path !== LL_BASE_SLUG && strpos( $request_path, LL_BASE_SLUG . '/' ) !== 0 ) {
        return $query_vars;
    }

    $laws_path = substr( $request_path, strlen( LL_BASE_SLUG ) );
    $laws_path = trim( $laws_path, '/' );

    if ( empty( $laws_path ) ) {
        unset( $query_vars['law_category'], $query_vars['name'], $query_vars['pagename'] );
        $query_vars['post_type'] = LL_POST_TYPE;
        return $query_vars;
    }

    $paged = 1;
    if ( preg_match( '/\/page\/([0-9]+)\/?$/', $laws_path, $matches ) ) {
        $paged = (int) $matches[1];
        $laws_path = preg_replace( '/\/page\/([0-9]+)\/?$/', '', $laws_path );
    }

    $path_parts = array_filter( explode( '/', $laws_path ) );
    $leaf_slug = end( $path_parts );
    $cache_key = ll_cache_key( $leaf_slug );
    $cached = wp_cache_get( $cache_key, LL_CACHE_GROUP );

    if ( false === $cached ) {
        $term = get_term_by( 'slug', $leaf_slug, LL_TAX_CAT );
        if ( $term && ! is_wp_error( $term ) ) {
            $cached = array( 'type' => 'term', 'id' => $term->term_id );
        } else {
            $posts = get_posts( array(
                'name'             => $leaf_slug,
                'post_type'        => LL_POST_TYPE,
                'post_status'      => 'publish',
                'posts_per_page'   => 1,
                'fields'           => 'ids',
                'suppress_filters' => false,
            ) );
            $cached = ! empty( $posts )
                ? array( 'type' => 'post', 'id' => (int) $posts[0] )
                : array( 'type' => 'none' );
        }
        wp_cache_set( $cache_key, $cached, LL_CACHE_GROUP, LL_CACHE_TTL );
    }

    if ( isset( $cached['type'] ) && 'term' === $cached['type'] ) {
        $term = get_term( $cached['id'], LL_TAX_CAT );
        if ( $term && ! is_wp_error( $term ) ) {
            $built_path = ll_build_term_path( $term );
            if ( $built_path !== $laws_path ) {
                return $query_vars;
            }
            unset( $query_vars['law_library'], $query_vars['name'], $query_vars['post_type'], $query_vars['attachment'], $query_vars['pagename'] );
            $query_vars['law_category'] = $built_path;
            $query_vars['taxonomy']     = LL_TAX_CAT;
            $query_vars['term']         = $term->slug;
            if ( $paged > 1 ) {
                $query_vars['paged'] = $paged;
            }
            return $query_vars;
        }
    }

    if ( isset( $cached['type'] ) && 'post' === $cached['type'] ) {
        unset( $query_vars['law_category'], $query_vars['taxonomy'], $query_vars['term'], $query_vars['pagename'] );
        $query_vars['post_type']   = LL_POST_TYPE;
        $query_vars['name']        = $leaf_slug;
        $query_vars['law_library'] = $leaf_slug;
        if ( $paged > 1 ) {
            $query_vars['page'] = $paged;
        }
        return $query_vars;
    }

    return $query_vars;
}

function ll_build_term_path( $term ) {
    $slugs = array( $term->slug );
    while ( $term->parent != 0 ) {
        $term = get_term( $term->parent, LL_TAX_CAT );
        if ( ! $term || is_wp_error( $term ) ) {
            break;
        }
        array_unshift( $slugs, $term->slug );
    }
    return implode( '/', $slugs );
}

add_filter( 'post_type_link', 'll_filter_post_link', 10, 2 );
function ll_filter_post_link( $link, $post ) {
    if ( LL_POST_TYPE !== $post->post_type ) {
        return $link;
    }
    return home_url( trailingslashit( LL_BASE_SLUG . '/' . $post->post_name ) );
}

add_filter( 'term_link', 'll_filter_term_link', 10, 3 );
function ll_filter_term_link( $link, $term, $taxonomy ) {
    if ( LL_TAX_CAT !== $taxonomy ) {
        return $link;
    }
    $path = ll_build_term_path( $term );
    return home_url( trailingslashit( LL_BASE_SLUG . '/' . $path ) );
}

add_filter( 'get_the_archive_title', 'll_fix_archive_title' );
function ll_fix_archive_title( $title ) {
    if ( is_tax( LL_TAX_CAT ) ) {
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            return esc_html( $term->name );
        }
    }
    if ( is_post_type_archive( LL_POST_TYPE ) ) {
        return 'کتابخانه قوانین';
    }
    return $title;
}

add_action( 'wp_loaded', 'll_maybe_flush_rewrites' );
function ll_maybe_flush_rewrites() {
    if ( get_option( 'll_rewrite_version' ) !== LL_VERSION ) {
        if ( ! wp_doing_ajax() && ! defined( 'WP_CLI' ) ) {
            flush_rewrite_rules( false );
        }
        update_option( 'll_rewrite_version', LL_VERSION, 'no' );
    }
}

add_action( 'after_switch_theme', function() {
    delete_option( 'll_rewrite_version' );
} );

add_filter( 'elementor_pro/utils/get_public_post_types', function( $post_types ) {
    if ( ! in_array( LL_POST_TYPE, $post_types, true ) ) {
        $post_types[] = LL_POST_TYPE;
    }
    return $post_types;
} );

add_filter( 'get_previous_post_where', function( $where, $in_same_term, $excluded_terms, $taxonomy, $post ) {
    if ( ! $post || 'law_library' !== $post->post_type ) {
        return $where;
    }
    return $where . " AND tt.taxonomy = '" . LL_TAX_CAT . "'";
}, 10, 5 );

add_filter( 'get_next_post_where', function( $where, $in_same_term, $excluded_terms, $taxonomy, $post ) {
    if ( ! $post || 'law_library' !== $post->post_type ) {
        return $where;
    }
    return $where . " AND tt.taxonomy = '" . LL_TAX_CAT . "'";
}, 10, 5 );
/**
 * #---------------------------- END OF MODULE -----------------------------#
 */







/**
 * #------------------------------------------------------------------------
 * # تایمر فروش شمارش معکوس با دو تایمر مجزا که نکته دارد 
 * #------------------------------------------------------------------------
 * # @author Reza Askari
 * # @version 11.1.8
 * #------------------------------------------------------------------------
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'Askari_Timer_Sale_Countdown_ThemeCSS' ) ) {

final class Askari_Timer_Sale_Countdown_ThemeCSS {

    private const SHORTCODE = 'askari_timer_product_sale_countdown';

    private static $js_printed = false;
    private static $shortcode_rendered = false;

    public static function bootstrap(): void {
        add_action( 'init', [ __CLASS__, 'register_shortcode' ] );
        add_filter( 'woocommerce_available_variation', [ __CLASS__, 'inject_variation_sale_dates' ], 10, 3 );
        add_action( 'wp_footer', [ __CLASS__, 'maybe_print_js' ], 999 );
    }

    public static function register_shortcode(): void {
        add_shortcode( self::SHORTCODE, [ __CLASS__, 'render' ] );
    }

    public static function render( $atts ): string {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return '';
        }

        $atts = shortcode_atts( [ 'product_id' => 0 ], (array) $atts, self::SHORTCODE );

        $product = self::resolve_product( $atts );
        if ( ! ( $product instanceof WC_Product ) ) {
            return '';
        }

        $price = $product->get_price();
        if ( $price === '' || $price === null ) {
            return '';
        }

        $window = self::get_sale_window( $product );
        $start  = (int) ( $window['start'] ?? 0 );
        $end    = (int) ( $window['end'] ?? 0 );

        if ( $end <= 0 || $end < time() ) {
            return '';
        }

        self::$shortcode_rendered = true;

        $uid = 'askari-timer-cd-' . (int) $product->get_id() . '-' . self::unique_id();

        return sprintf(
            '<div id="%1$s"
                  class="askari-timer-sale-countdown"
                  role="timer"
                  aria-live="polite"
                  aria-atomic="true"
                  aria-label="%5$s"
                  data-product="%2$d"
                  data-start="%3$d"
                  data-end="%4$d"
                  data-default-start="%3$d"
                  data-default-end="%4$d">
                <div class="askari-timer-sale-countdown__title"></div>
                <div class="askari-timer-sale-countdown__boxes">
                    <span class="askari-timer-sale-countdown__loader" aria-hidden="true">⏳</span>
                </div>
             </div>',
            esc_attr( $uid ),
            esc_attr( (int) $product->get_id() ),
            esc_attr( $start ),
            esc_attr( $end ),
            esc_attr( __( 'زمان باقی‌ مانده تا شروع تخفیف', 'askari-timer' ) )
        );
    }

    public static function inject_variation_sale_dates( $data, $product, $variation ) {
        if ( ! is_array( $data ) || ! ( $variation instanceof WC_Product_Variation ) ) {
            return $data;
        }

        $data['askari_sale_from'] = (int) ( self::extract_timestamp( $variation, 'from' ) ?: 0 );
        $data['askari_sale_to']   = (int) ( self::extract_timestamp( $variation, 'to' ) ?: 0 );

        return $data;
    }

    public static function maybe_print_js(): void {
        if ( self::$js_printed || ! self::$shortcode_rendered ) {
            return;
        }

        self::$js_printed = true;

        $labels = [
            'd' => __( 'روز', 'askari-timer' ),
            'h' => __( 'ساعت', 'askari-timer' ),
            'm' => __( 'دقیقه', 'askari-timer' ),
            's' => __( 'ثانیه', 'askari-timer' ),
            'active' => __( 'زمان باقی‌ مانده تا پایان تخفیف', 'askari-timer' ),
            'upcoming' => __( 'زمان باقی‌ مانده تا شروع تخفیف', 'askari-timer' ),
        ];

        echo "<script id='askari-timer-sale-countdown-js'>\n";
        echo 'window.AskariSaleCountdownL10n=' . wp_json_encode( $labels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ";\n";
        echo self::js();
        echo "\n</script>\n";
    }

    private static function resolve_product( array $atts ): ?WC_Product {
        $pid = isset( $atts['product_id'] ) ? (int) $atts['product_id'] : 0;

        if ( $pid > 0 ) {
            $p = wc_get_product( $pid );
            return ( $p instanceof WC_Product ) ? $p : null;
        }

        $global = $GLOBALS['product'] ?? null;
        return ( $global instanceof WC_Product ) ? $global : null;
    }

    private static function get_sale_window( WC_Product $product ): array {
        if ( $product->is_type( 'variable' ) ) {
            return self::get_variable_sale_window( $product );
        }

        return [
            'start' => self::extract_timestamp( $product, 'from' ) ?: 0,
            'end'   => self::extract_timestamp( $product, 'to' ) ?: 0,
        ];
    }

    private static function get_variable_sale_window( WC_Product $product ): array {
        $children = (array) $product->get_children();
        if ( empty( $children ) ) {
            return [ 'start' => 0, 'end' => 0 ];
        }

        update_meta_cache( 'post', $children );

        $defaults = (array) $product->get_default_attributes();
        $now      = time();

        if ( ! empty( $defaults ) ) {
            foreach ( $children as $child_id ) {
                $v = wc_get_product( (int) $child_id );
                if ( ! ( $v instanceof WC_Product_Variation ) || ! self::matches_defaults( $v, $defaults ) ) {
                    continue;
                }

                $start = (int) ( self::extract_timestamp( $v, 'from' ) ?: 0 );
                $end   = (int) ( self::extract_timestamp( $v, 'to' ) ?: 0 );

                if ( $end > 0 ) {
                    return [ 'start' => $start, 'end' => $end ];
                }
                break;
            }
        }

        $best_active = [ 'start' => 0, 'end' => 0 ];
        $best_up     = [ 'start' => 0, 'end' => 0 ];

        foreach ( $children as $child_id ) {
            $v = wc_get_product( (int) $child_id );
            if ( ! ( $v instanceof WC_Product_Variation ) ) {
                continue;
            }

            $start = (int) ( self::extract_timestamp( $v, 'from' ) ?: 0 );
            $end   = (int) ( self::extract_timestamp( $v, 'to' ) ?: 0 );

            if ( $end <= 0 ) {
                continue;
            }

            $has_sale_price = ( $v->get_sale_price() !== '' && $v->get_sale_price() !== null );
            $is_upcoming = $has_sale_price && $start > $now;
            $is_active   = $v->is_on_sale() && $end > $now;

            if ( $is_active ) {
                if ( $best_active['end'] === 0 || $end < $best_active['end'] ) {
                    $best_active = [ 'start' => $start, 'end' => $end ];
                }
            } elseif ( $is_upcoming ) {
                if ( $best_up['start'] === 0 || $start < $best_up['start'] ) {
                    $best_up = [ 'start' => $start, 'end' => $end ];
                }
            }
        }

        if ( $best_active['end'] > 0 ) return $best_active;
        if ( $best_up['end'] > 0 ) return $best_up;

        return [ 'start' => 0, 'end' => 0 ];
    }

    private static function extract_timestamp( WC_Product $product, string $direction ): ?int {
        $method = 'get_date_on_sale_' . $direction;
        if ( method_exists( $product, $method ) ) {
            $date = $product->$method();
            if ( $date instanceof WC_DateTime ) {
                return (int) $date->getTimestamp();
            }
        }

        $meta_key = ( $direction === 'from' ) ? '_sale_price_dates_from' : '_sale_price_dates_to';
        $raw = get_post_meta( (int) $product->get_id(), $meta_key, true );
        return ( is_numeric( $raw ) && (int) $raw > 0 ) ? (int) $raw : null;
    }

    private static function matches_defaults( WC_Product_Variation $variation, array $defaults ): bool {
        $attrs = (array) $variation->get_variation_attributes();

        foreach ( $defaults as $key => $value ) {
            $normalized = strtolower( sanitize_title( (string) $key ) );

            $actual = '';
            if ( isset( $attrs[ $normalized ] ) ) {
                $actual = (string) $attrs[ $normalized ];
            } elseif ( isset( $attrs[ 'attribute_' . $normalized ] ) ) {
                $actual = (string) $attrs[ 'attribute_' . $normalized ];
            }

            if ( strtolower( trim( $actual ) ) !== strtolower( trim( (string) $value ) ) ) {
                return false;
            }
        }
        return true;
    }

    private static function unique_id(): string {
        return function_exists( 'wp_unique_id' ) ? (string) wp_unique_id() : substr( str_replace( '.', '', uniqid( '', true ) ), -10 );
    }

    private static function js(): string {
        return <<<'JS'
(function(w,d){
  "use strict";

  var L10N = w.AskariSaleCountdownL10n || {
    d:"روز",
    h:"ساعت",
    m:"دقیقه",
    s:"ثانیه",
    active:"زمان باقی‌ مانده تا پایان تخفیف",
    upcoming:"زمان باقی‌ مانده تا شروع تخفیف"
  };

  function safeInt(v){ v = parseInt(v,10); return isNaN(v) ? 0 : v; }
  function pad2(n){ return n < 10 ? ("0"+n) : String(n); }

  function buildBoxes(el){
    var boxesContainer = el.querySelector('.askari-timer-sale-countdown__boxes');
    if (!boxesContainer) return;

    var units = [
      { key:"d", label: L10N.d || "روز" },
      { key:"h", label: L10N.h || "ساعت" },
      { key:"m", label: L10N.m || "دقیقه" },
      { key:"s", label: L10N.s || "ثانیه" }
    ];

    var frag = d.createDocumentFragment();
    for (var i=0;i<units.length;i++){
      var box = d.createElement("div");
      box.className = "askari-timer-cd__box";
      box.setAttribute("data-unit", units[i].key);

      var digit = d.createElement("span");
      digit.className = "askari-timer-cd__num";
      digit.textContent = "00";

      var label = d.createElement("span");
      label.className = "askari-timer-cd__label";
      label.textContent = units[i].label;

      box.appendChild(digit);
      box.appendChild(label);
      frag.appendChild(box);

      if (i < units.length - 1){
        var sep = d.createElement("span");
        sep.className = "askari-timer-cd__sep";
        sep.textContent = ":";
        frag.appendChild(sep);
      }
    }

    boxesContainer.innerHTML = "";
    boxesContainer.appendChild(frag);
  }

  function computeState(startSec, endSec, nowSec){
    if (!endSec || endSec <= nowSec) return {state:"ended", target:0};
    if (startSec && startSec > nowSec) return {state:"upcoming", target:startSec};
    return {state:"active", target:endSec};
  }

  function applyState(el, st){
    el.classList.remove(
      "askari-timer-sale-countdown--active",
      "askari-timer-sale-countdown--upcoming",
      "askari-timer-sale-countdown--ended"
    );
    el.classList.add("askari-timer-sale-countdown--" + st.state);
    el.setAttribute("data-state", st.state);
    el.setAttribute("data-target", String(st.target || 0));

    var titleEl = el.querySelector('.askari-timer-sale-countdown__title');
    if (titleEl) {
      if (st.state === "active") {
        titleEl.textContent = L10N.active || "زمان باقی‌ مانده تا پایان تخفیف";
      } else if (st.state === "upcoming") {
        titleEl.textContent = L10N.upcoming || "زمان باقی‌ مانده تا شروع تخفیف";
      } else {
        titleEl.textContent = "";
      }
    }
  }

  function initOne(el){
    if (!el || el.nodeType !== 1) return;

    if (el._askariInt){ clearInterval(el._askariInt); el._askariInt = null; }

    if (el.getAttribute("data-init") === "1") return;
    el.setAttribute("data-init","1");

    buildBoxes(el);

    function q(u){ return el.querySelector('[data-unit="'+u+'"] .askari-timer-cd__num'); }
    var boxD = q("d"), boxH = q("h"), boxM = q("m"), boxS = q("s");

    function tick(){
      if (!el.isConnected){
        if (el._askariInt){ clearInterval(el._askariInt); el._askariInt = null; }
        return;
      }

      var startSec = safeInt(el.getAttribute("data-start"));
      var endSec   = safeInt(el.getAttribute("data-end"));
      var nowSec   = Math.floor(Date.now()/1000);

      var st = computeState(startSec, endSec, nowSec);

      if (st.state === "ended"){
        applyState(el, st);
        if (boxD) boxD.textContent = "00";
        if (boxH) boxH.textContent = "00";
        if (boxM) boxM.textContent = "00";
        if (boxS) boxS.textContent = "00";
        if (el._askariInt){ clearInterval(el._askariInt); el._askariInt = null; }
        return;
      }

      applyState(el, st);

      var diff = st.target - nowSec;
      if (diff < 0) diff = 0;

      var dLeft = Math.floor(diff / 86400);
      var hLeft = Math.floor((diff % 86400) / 3600);
      var mLeft = Math.floor((diff % 3600) / 60);
      var sLeft = diff % 60;

      if (boxD) boxD.textContent = String(dLeft);
      if (boxH) boxH.textContent = pad2(hLeft);
      if (boxM) boxM.textContent = pad2(mLeft);
      if (boxS) boxS.textContent = pad2(sLeft);
    }

    tick();
    el._askariInt = setInterval(tick, 1000);
  }

  function scan(root){
    var ctx = root && root.querySelectorAll ? root : d;
    var els = ctx.querySelectorAll(".askari-timer-sale-countdown:not([data-init])");
    for (var i=0;i<els.length;i++) initOne(els[i]);
  }

  function observeAdds(){
    if (!("MutationObserver" in w) || !d.body) return;
    var t = null;
    var obs = new MutationObserver(function(muts){
      var nodes = [];
      for (var i=0;i<muts.length;i++){
        var added = muts[i].addedNodes;
        for (var j=0;j<added.length;j++){
          if (added[j] && added[j].nodeType === 1) nodes.push(added[j]);
        }
      }
      if (!nodes.length) return;
      clearTimeout(t);
      t = setTimeout(function(){
        for (var k=0;k<nodes.length;k++){
          if (nodes[k].classList && nodes[k].classList.contains("askari-timer-sale-countdown")) initOne(nodes[k]);
          scan(nodes[k]);
        }
      }, 120);
    });
    obs.observe(d.body, { childList:true, subtree:true });
  }

  function bindVariationSync(){
    if (!w.jQuery) return;
    var $ = w.jQuery;

    function applyVariation($form, variation){
      var pid = parseInt($form.data("product_id") || $form.attr("data-product_id") || 0, 10);
      if (!pid) return;

      var from = variation && variation.askari_sale_from ? parseInt(variation.askari_sale_from, 10) : 0;
      var to   = variation && variation.askari_sale_to ? parseInt(variation.askari_sale_to, 10) : 0;

      var els = d.querySelectorAll('.askari-timer-sale-countdown[data-product="'+pid+'"]');
      for (var i=0;i<els.length;i++){
        els[i].setAttribute("data-start", String(from || 0));
        els[i].setAttribute("data-end", String(to || 0));
        els[i].removeAttribute("data-init");
        initOne(els[i]);
      }
    }

    $(d).on("found_variation show_variation", ".variations_form", function(e, variation){
      try{ applyVariation($(this), variation); }catch(err){}
    });

    $(d).on("reset_data", ".variations_form", function(){
      try{
        var $form = $(this);
        var pid = parseInt($form.data("product_id") || $form.attr("data-product_id") || 0, 10);
        if (!pid) return;

        var els = d.querySelectorAll('.askari-timer-sale-countdown[data-product="'+pid+'"]');
        for (var i=0;i<els.length;i++){
          var ds = safeInt(els[i].getAttribute("data-default-start"));
          var de = safeInt(els[i].getAttribute("data-default-end"));
          els[i].setAttribute("data-start", String(ds || 0));
          els[i].setAttribute("data-end", String(de || 0));
          els[i].removeAttribute("data-init");
          initOne(els[i]);
        }
      }catch(err2){}
    });
  }

  function boot(){
    scan(d);
    observeAdds();
    bindVariationSync();
  }

  if (d.readyState === "loading") d.addEventListener("DOMContentLoaded", boot);
  else boot();

  if (w.jQuery){
    w.jQuery(d).on("elementor/popup/show", function(){ scan(d); });
    w.jQuery(w).on("elementor/frontend/init", function(){ scan(d); });
  }

})(window, document);
JS;
    }
}

Askari_Timer_Sale_Countdown_ThemeCSS::bootstrap();

}
/**
 * #---------------------------- END -----------------------------#
 */