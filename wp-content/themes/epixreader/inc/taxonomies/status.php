<?php
/**
 * EpixReader - Taxonomies: Status
 */

defined('ABSPATH') || exit('!');

add_action('init', 'epix_register_status_taxonomy', 0);

function epix_register_status_taxonomy(): void {
    $labels = [
        'name'              => _x('Statuses', 'taxonomy general', 'epixreader'),
        'singular_name'     => _x('Status', 'taxonomy singular', 'epixreader'),
        'menu_name'         => __('Statuses', 'epixreader'),
        'all_items'         => __('All Statuses', 'epixreader'),
        'add_new_item'      => __('Add New Status', 'epixreader'),
        'edit_item'         => __('Edit Status', 'epixreader'),
        'not_found'         => __('No statuses found', 'epixreader'),
    ];

    register_taxonomy('epix_status', ['series'], [
        'labels'            => $labels,
        'hierarchical'      => false,
        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_nav_menus' => true,
        'show_in_rest'      => true,
        'rewrite'           => ['slug' => 'series-status'],
    ]);
}
