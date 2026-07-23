<?php
namespace LoginX\Platform;

interface SMS {

    public static function send( 
        string $type_slug, 
        string $to, 
        array $vars = array() 
    ): bool;

    public static function send_by_gateway( 
        string $gateway_name, 
        string $type_slug, 
        string $to, 
        array $vars = array() 
    ): bool;
    
}