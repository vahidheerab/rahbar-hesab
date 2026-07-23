<?php
/**
 * Localization
 *
 * @package  Masoud darvishi (THEMEFOUR.COM)
 * @category Enqueue
 * @author   ThemeFour Team
 * @license  GPL-2.0
 */

class themefour_rank_math_pro_load_textdomain{
	
       function __construct(){
       function load_rank_math_pro_persian_language(){ 
	
		// Textdomain 1	
        $domain='rank-math-pro';
		$facode= 'fa_IR.mo';
        $mofile= TF_RANKMATH_LANG. $domain.'-'.$facode;
        load_textdomain($domain,$mofile );
		
		// Textdomain 2	
        $domain='rank-math';
		$facode= 'fa_IR.mo';
        $mofile= TF_RANKMATH_LANG. $domain.'-'.$facode;
        load_textdomain($domain,$mofile );


       }
	      
       if(get_locale()=='fa_IR'){
       load_rank_math_pro_persian_language();
	   }
      }
    }
	
if(class_exists('themefour_rank_math_pro_load_textdomain') ){
$themefour_rank_math_pro_load_textdomain=new themefour_rank_math_pro_load_textdomain;
}


/* Call to Calss Rank Math */

if ( ! function_exists( 'is_plugin_active' ) ) {
    require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
}

if ( is_plugin_active( 'seo-by-rank-math/rank-math.php' ) ) {
    class themefour_remove_rank_math_localization {
        function __construct() {
            require_once( WP_CONTENT_DIR . '/plugins/seo-by-rank-math/rank-math.php' );
            remove_action( 'after_setup_theme', [ RankMath::get(), 'localization_setup'], 1 );
            remove_action( 'after_setup_theme', [ RankMathPro::get(), 'localization_setup'] );
        }
    }

    if ( class_exists( 'themefour_remove_rank_math_localization' ) && get_locale() == 'fa_IR' ) {
        $themefour_remove_rank_math_localization = new themefour_remove_rank_math_localization;
    }
}
