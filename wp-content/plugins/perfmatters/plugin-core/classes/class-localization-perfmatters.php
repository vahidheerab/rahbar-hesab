<?php
/**
 * Localization
 *
 * @package  Masoud darvishi (THEMEFOUR.COM)
 * @category Enqueue
 * @author   ThemeFour Team
 * @license  GPL-2.0
 */
 
 
if (!defined('ABSPATH')) {
    exit;
}

class themefour_perfmatters_load_textdomain{
	
    function __construct(){
    function themefour_perfmatters_load_persian_language(){
		
		// Textdomain 1	
        $domain='perfmatters';
		$facode= 'fa_IR.mo';
        $mofile= TF_PFMTS_LANG. $domain.'-'.$facode;
        load_textdomain($domain,$mofile );
		
		} 
		
    if(get_locale()=='fa_IR'){
    themefour_perfmatters_load_persian_language();
	}
   }
 }
 
if(class_exists('themefour_perfmatters_load_textdomain')){
$themefour_perfmatters_load_textdomain = new themefour_perfmatters_load_textdomain;
}