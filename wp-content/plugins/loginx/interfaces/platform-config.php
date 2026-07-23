<?php
namespace LoginX\Platform;

interface Config {

    public static function register( 
        string $config_path, 
        string $config_version 
    ): void;

    public static function unregister( 
        string $config_path 
    ): bool;

    public static function register_category( 
        string $category_slug, 
        array $args = array() 
    ): void;

    public static function unregister_category( 
        string $category_slug 
    ): bool;

    public static function delete_category(
        string $category_slug
    ): bool;

    public static function register_type(
        string $type_slug, array $args = array()
    ): void;

    public static function unregister_type(
        string $type_slug
    ): bool;

    public static function delete_type(
        string $type_slug
    ): bool;

    public static function get_type_by_slug(
        string $type_slug,
        string $select = '*'
    ): object|bool;

    public static function get_type_category_by_slug(
        string $category_slug,
        string $select = '*'
    ): object|bool;
    
}