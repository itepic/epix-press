<?php
/**
 * EpixReader - Creators (Author, Artist, Studio)
 */

defined('ABSPATH') || exit('!');

// ─── Custom Post Types: Author, Artist, Studio ────────────────────────────────

add_action('init', function (): void {
    // Author
    register_post_type('epix_author', [
        'label' => __('Authors', 'epixreader'),
        'labels' => [
            'name' => __('Authors', 'epixreader'),
            'singular_name' => __('Author', 'epixreader'),
            'add_new_item' => __('Add Author', 'epixreader'),
            'edit_item' => __('Edit Author', 'epixreader'),
            'all_items' => __('All Authors', 'epixreader'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'show_in_menu' => 'epix-dashboard',
        'menu_icon' => 'dashicons-edit-large',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt'],
        'rewrite' => ['slug' => 'author'],
        'has_archive' => true,
        'capability_type' => 'post',
    ]);

    // Artist
    register_post_type('epix_artist', [
        'label' => __('Artists', 'epixreader'),
        'labels' => [
            'name' => __('Artists', 'epixreader'),
            'singular_name' => __('Artist', 'epixreader'),
            'add_new_item' => __('Add Artist', 'epixreader'),
            'edit_item' => __('Edit Artist', 'epixreader'),
            'all_items' => __('All Artists', 'epixreader'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'show_in_menu' => 'epix-dashboard',
        'menu_icon' => 'dashicons-art',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt'],
        'rewrite' => ['slug' => 'artist'],
        'has_archive' => true,
        'capability_type' => 'post',
    ]);

    // Studio
    register_post_type('epix_studio', [
        'label' => __('Studios', 'epixreader'),
        'labels' => [
            'name' => __('Studios', 'epixreader'),
            'singular_name' => __('Studio', 'epixreader'),
            'add_new_item' => __('Add Studio', 'epixreader'),
            'edit_item' => __('Edit Studio', 'epixreader'),
            'all_items' => __('All Studios', 'epixreader'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'show_in_menu' => 'epix-dashboard',
        'menu_icon' => 'dashicons-building',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt'],
        'rewrite' => ['slug' => 'studio'],
        'has_archive' => true,
        'capability_type' => 'post',
    ]);
}, 0);

// ─── Data Helpers ──────────────────────────────────────────────────────────────

/**
 * Get linked series for a creator (author, artist, studio).
 */
function epix_get_creator_series(int $creator_id, string $type = 'author', int $limit = -1): array
{
    global $wpdb;

    $meta_key = '_epix_series_' . $type . 's'; // e.g. _epix_series_authors

    $sql = "SELECT post_id FROM {$wpdb->postmeta}
            WHERE meta_key = %s
            AND meta_value LIKE %s";

    $ids = $wpdb->get_col($wpdb->prepare($sql, $meta_key, '%"' . $creator_id . '"%'));

    if (empty($ids)) return [];

    return get_posts([
        'post_type' => 'series',
        'post_status' => 'publish',
        'post__in' => array_map('intval', $ids),
        'posts_per_page' => $limit,
        'orderby' => 'title',
        'order' => 'ASC',
        'no_found_rows' => true,
    ]);
}
