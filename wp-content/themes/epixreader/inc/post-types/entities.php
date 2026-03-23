<?php
/**
 * EpixReader - Entities (Publishers & Translators)
 */

defined('ABSPATH') || exit('!');

add_action('init', function (): void {
    // Official Publisher
    register_post_type('epix_publisher', [
        'label' => __('Publishers', 'epixreader'),
        'labels' => [
            'name' => __('Publishers', 'epixreader'),
            'singular_name' => __('Publisher', 'epixreader'),
            'all_items' => __('All Publishers', 'epixreader'),
            'add_new_item' => __('Add Publisher', 'epixreader'),
            'edit_item' => __('Edit Publisher', 'epixreader'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'show_in_menu' => 'epix-dashboard',
        'menu_icon' => 'dashicons-id-alt',
        'supports' => ['title', 'editor', 'thumbnail'],
        'has_archive' => true,
        'rewrite' => ['slug' => 'publisher'],
    ]);

    // Official Translator
    register_post_type('epix_translator', [
        'label' => __('Official Translators', 'epixreader'),
        'labels' => [
            'name' => __('Official Translators', 'epixreader'),
            'singular_name' => __('Official Translator', 'epixreader'),
            'all_items' => __('All Translators', 'epixreader'),
            'add_new_item' => __('Add Translator', 'epixreader'),
            'edit_item' => __('Edit Translator', 'epixreader'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'show_in_menu' => 'epix-dashboard',
        'menu_icon' => 'dashicons-translation',
        'supports' => ['title', 'editor', 'thumbnail'],
        'has_archive' => true,
        'rewrite' => ['slug' => 'translator'],
    ]);
}, 0);
