<?php
/**
 * EpixReader - Chapter Post Type
 */

defined('ABSPATH') || exit('!');

add_action('init', 'epix_register_chapter_post_type', 0);

function epix_register_chapter_post_type(): void
{
    $labels = [
        'name' => _x('Chapters', 'post type general', 'epixreader'),
        'singular_name' => _x('Chapter', 'post type singular', 'epixreader'),
        'menu_name' => __('Chapters', 'epixreader'),
        'all_items' => __('All Chapters', 'epixreader'),
        'add_new' => __('Add Chapter', 'epixreader'),
        'add_new_item' => __('Add New Chapter', 'epixreader'),
        'edit_item' => __('Edit Chapter', 'epixreader'),
        'view_item' => __('View Chapter', 'epixreader'),
        'search_items' => __('Search Chapters', 'epixreader'),
        'not_found' => __('No chapters found', 'epixreader'),
        'not_found_in_trash' => __('No chapters in trash', 'epixreader'),
    ];

    register_post_type('chapter', [
        'labels' => $labels,
        'description' => __('series Chapters', 'epixreader'),
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_nav_menus' => false,
        'show_in_admin_bar' => true,
        'show_in_rest' => true,
        'menu_position' => 6,
        'menu_icon' => 'dashicons-media-document',
        'capability_type' => 'post',
        'supports' => ['title', 'editor', 'comments'],
        'has_archive' => false,
        // Optional prefix like /chapter/slug if desired:
        'rewrite' => ['slug' => 'chapter', 'with_front' => false],
        'can_export' => true,
        'delete_with_user' => false,
    ]);
}