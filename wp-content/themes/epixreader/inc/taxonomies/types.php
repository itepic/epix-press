<?php
/**
 * EpixReader - Taxonomies: Types
 */

defined('ABSPATH') || exit('!');

add_action('init', 'epix_register_types_taxonomy', 0);

function epix_register_types_taxonomy(): void {
    $labels = [
        'name'              => _x('Types', 'taxonomy general', 'epixreader'),
        'singular_name'     => _x('Type', 'taxonomy singular', 'epixreader'),
        'menu_name'         => __('Types', 'epixreader'),
        'all_items'         => __('All Types', 'epixreader'),
        'add_new_item'      => __('Add New Type', 'epixreader'),
        'edit_item'         => __('Edit Type', 'epixreader'),
        'not_found'         => __('No types found', 'epixreader'),
    ];

    // Connect it to the new 'series' post type
    register_taxonomy('epix_types', ['series'], [
        'labels'            => $labels,
        'hierarchical'      => false,
        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_nav_menus' => true,
        'show_in_rest'      => true,
        'rewrite'           => ['slug' => 'type'],
    ]);
}
