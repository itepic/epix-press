<?php
/**
 * EpixReader - Series Post Type
 */

defined('ABSPATH') || exit('!');

add_action('init', 'epix_register_series_post_type', 0);

function epix_register_series_post_type(): void {
    $labels = [
        'name'               => _x('Series', 'post type general', 'epixreader'),
        'singular_name'      => _x('Series', 'post type singular', 'epixreader'),
        'menu_name'          => __('Series', 'epixreader'),
        'all_items'          => __('All Series', 'epixreader'),
        'add_new'            => __('Add Series', 'epixreader'),
        'add_new_item'       => __('Add New Series', 'epixreader'),
        'edit_item'          => __('Edit Series', 'epixreader'),
        'view_item'          => __('View Series', 'epixreader'),
        'search_items'       => __('Search Series', 'epixreader'),
        'not_found'          => __('No series found', 'epixreader'),
        'not_found_in_trash' => __('No series in trash', 'epixreader'),
    ];

    register_post_type('series', [
        'labels'              => $labels,
        'description'         => __('Reading Series', 'epixreader'),
        'public'              => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_nav_menus'   => true,
        'show_in_admin_bar'   => true,
        'show_in_rest'        => true,
        'menu_position'       => 5,
        'menu_icon'           => 'dashicons-book-alt',
        'capability_type'     => 'post',
        'supports'            => ['title', 'editor', 'thumbnail', 'comments', 'excerpt'],
        'taxonomies'          => ['epix_genres', 'epix_themes', 'epix_types'],
        'has_archive'         => true,
        'rewrite'             => ['slug' => 'series', 'with_front' => false],
        'can_export'          => true,
        'delete_with_user'    => false,
    ]);
}


// Flush cache on save/delete
add_action('save_post_series', function (int $post_id): void {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;
    EpixCache::flush_related($post_id);
    EpixCache::fragment_flush('home_slider');
    EpixCache::fragment_flush('home_latest');
});

add_action('before_delete_post', function (int $post_id): void {
    if (get_post_type($post_id) !== 'series') return;
    EpixCache::flush_related($post_id);
});

// Prevent post_modified from updating when only meta changes
add_filter('wp_insert_post_data', function (array $data, array $postarr): array {
    if (empty($postarr['ID']) || (int)$postarr['ID'] === 0) return $data;
    if (get_post_type($postarr['ID']) !== 'series') return $data;

    $before = get_post($postarr['ID']);
    if (!$before) return $data;

    // Only preserve modified date if content & title unchanged
    if (
        wp_unslash($data['post_content']) === $before->post_content &&
        wp_unslash($data['post_title'])   === $before->post_title
    ) {
        $data['post_modified']     = $before->post_modified;
        $data['post_modified_gmt'] = $before->post_modified_gmt;
    }

    return $data;
}, 10, 2);