<?php
/**
 * EpixReader - Taxonomies: Collections
 */

defined('ABSPATH') || exit('!');

add_action('init', 'epix_register_collections_taxonomy', 0);

function epix_register_collections_taxonomy(): void {
    $labels = [
        'name'              => _x('Collections', 'taxonomy general', 'epixreader'),
        'singular_name'     => _x('Collection', 'taxonomy singular', 'epixreader'),
        'menu_name'         => __('Collections', 'epixreader'),
        'all_items'         => __('All Collections', 'epixreader'),
        'add_new_item'      => __('Add New Collection', 'epixreader'),
        'edit_item'         => __('Edit Collection', 'epixreader'),
    ];

    register_taxonomy('epix_collection', ['series'], [
        'labels'            => $labels,
        'hierarchical'      => true,
        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'rewrite'           => ['slug' => 'collection'],
    ]);
}
