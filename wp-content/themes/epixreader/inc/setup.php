<?php
/**
 * EpixReader - Theme Setup
 */

defined('ABSPATH') || exit('!');

add_action('after_setup_theme', 'epix_theme_setup');

function epix_theme_setup(): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption']);
    add_theme_support('customize-selective-refresh-widgets');

    // Image sizes
    add_image_size('epix-cover',      300, 430, true);
    add_image_size('epix-cover-sm',   150, 215, true);
    add_image_size('epix-cover-lg',   600, 860, true);
    add_image_size('epix-banner',    1200, 400, true);
    add_image_size('epix-avatar',     150, 150, true);

    // Disable big image threshold
    add_filter('big_image_size_threshold', '__return_false');
    add_filter('wp_calculate_image_srcset', '__return_false');

    // Menus
    register_nav_menus([
        'primary'   => __('Primary Menu',   'epixreader'),
        'top'       => __('Top Menu',       'epixreader'),
        'footer'    => __('Footer Menu',    'epixreader'),
        'social'    => __('Social Links',   'epixreader'),
    ]);

    // Excerpt
    add_filter('excerpt_more',   fn() => '...');
    add_filter('excerpt_length', fn() => 30, 999);

    // Disable gutenberg styles
    add_action('wp_enqueue_scripts', fn() => wp_dequeue_style('wp-block-library'), 100);
}

// Rewrite rules for special pages
add_action('init', function (): void {
    // Random Series
    add_rewrite_rule('random/?$', 'index.php?epix_random=1', 'top');
    // Series list mode (A-Z text list)
    add_rewrite_rule('^series/list-mode/?$', 'index.php?epix_list_mode=true', 'top');
    // Chapter sorter tool
    add_rewrite_rule('^epix-sort-chapters/?$', 'index.php?epix_chapter_sorter=true', 'top');
});

add_filter('query_vars', function (array $vars): array {
    $vars[] = 'epix_random';
    $vars[] = 'epix_list_mode';
    $vars[] = 'epix_chapter_sorter';
    return $vars;
});

// Random Series redirect
add_action('template_redirect', function (): void {
    if (get_query_var('epix_random') == 1) {
        $posts = get_posts(['post_type' => 'series', 'orderby' => 'rand', 'numberposts' => 1]);
        if (!empty($posts)) {
            wp_redirect(get_permalink($posts[0]), 307);
            exit;
        }
    }
});