<?php
/**
 * EpixReader - Blog Post Type
 */

defined('ABSPATH') || exit('!');

add_action('init', 'epix_register_blog_post_type', 0);

function epix_register_blog_post_type(): void {
    $labels = [
        'name'               => _x('Blog', 'post type general', 'epixreader'),
        'singular_name'      => _x('Blog Post', 'post type singular', 'epixreader'),
        'menu_name'          => __('Blog', 'epixreader'),
        'all_items'          => __('All Posts', 'epixreader'),
        'add_new'            => __('Add Post', 'epixreader'),
        'add_new_item'       => __('Add New Post', 'epixreader'),
        'edit_item'          => __('Edit Post', 'epixreader'),
        'view_item'          => __('View Post', 'epixreader'),
        'not_found'          => __('No posts found', 'epixreader'),
        'not_found_in_trash' => __('No posts in trash', 'epixreader'),
    ];

    register_post_type('epix_blog', [
        'labels'             => $labels,
        'public'             => true,
        'show_in_rest'       => true,
        'menu_position'      => 6,
        'menu_icon'          => 'dashicons-edit-page',
        'supports'           => ['title', 'editor', 'thumbnail', 'excerpt', 'comments', 'author'],
        'taxonomies'         => ['post_tag', 'category'],
        'has_archive'        => true,
        'rewrite'            => ['slug' => 'blog', 'with_front' => false],
        'capability_type'    => 'post',
    ]);
}