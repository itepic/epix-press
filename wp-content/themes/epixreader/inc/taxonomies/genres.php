<?php
/**
 * EpixReader - Taxonomies: Genres
 */

defined('ABSPATH') || exit('!');

add_action('init', 'epix_register_genres_taxonomy', 0);

function epix_register_genres_taxonomy(): void
{
    $labels = [
        'name' => _x('Genres', 'taxonomy general', 'epixreader'),
        'singular_name' => _x('Genre', 'taxonomy singular', 'epixreader'),
        'menu_name' => __('Genres', 'epixreader'),
        'all_items' => __('All Genres', 'epixreader'),
        'add_new_item' => __('Add New Genre', 'epixreader'),
        'edit_item' => __('Edit Genre', 'epixreader'),
        'not_found' => __('No genres found', 'epixreader'),
    ];

    register_taxonomy('epix_genres', ['series'], [
        'labels' => $labels,
        'hierarchical' => false,
        'public' => true,
        'show_ui' => true,
        'show_admin_column' => true,
        'show_in_nav_menus' => true,
        'show_in_rest' => true,
        'rewrite' => ['slug' => 'genre'],
    ]);
}

// Theme taxonomy (Isekai, School Life, etc.)
add_action('init', function (): void {
    register_taxonomy('epix_themes', ['series'], [
        'label' => __('Themes', 'epixreader'),
        'hierarchical' => false,
        'public' => true,
        'show_admin_column' => true,
        'show_in_rest' => true,
        'rewrite' => ['slug' => 'theme'],
    ]);
}, 0);