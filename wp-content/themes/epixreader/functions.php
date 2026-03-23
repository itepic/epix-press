<?php
/**
 * EpixReader Theme - Main Bootstrap
 * @version 1.0.0
 */

defined('ABSPATH') || exit('!');

function randomVersion() {
    $randomVersion = rand(1, 1000000);
    return $randomVersion;
}

// ─── Constants ────────────────────────────────────────────────────────────────
define('EPIX_VERSION', randomVersion());
define('EPIX_NAME', 'EpixReader');
define('EPIX_DIR', get_template_directory());
define('EPIX_URI', get_template_directory_uri());
define('EPIX_INC', EPIX_DIR . '/inc');
define('EPIX_ASSETS', EPIX_URI . '/assets');

// ─── Disable admin bar ────────────────────────────────────────────────────────
add_filter('show_admin_bar', '__return_false');


// ─── Auto-loader ──────────────────────────────────────────────────────────────
$epix_modules = [

    // Helpers
    'helpers/functions' => EPIX_INC . '/helpers/functions.php',
    'helpers/cache'     => EPIX_INC . '/helpers/cache.php',
    'helpers/settings'  => EPIX_INC . '/helpers/settings-helper.php',

    // Post Types
    'post-types/series'   => EPIX_INC . '/post-types/series.php',
    'post-types/chapter'  => EPIX_INC . '/post-types/chapter.php',
    'post-types/blog'     => EPIX_INC . '/post-types/blog.php',
    'post-types/creators' => EPIX_INC . '/post-types/creators.php',
    'post-types/entities' => EPIX_INC . '/post-types/entities.php',

    // Taxonomies
    'taxonomies/genres'      => EPIX_INC . '/taxonomies/genres.php',
    'taxonomies/types'       => EPIX_INC . '/taxonomies/types.php',
    'taxonomies/status'      => EPIX_INC . '/taxonomies/status.php',
    'taxonomies/collections' => EPIX_INC . '/taxonomies/collections.php',

    // Meta
    'meta/series-meta'   => EPIX_INC . '/meta/series-meta.php',
    'meta/chapter-meta'  => EPIX_INC . '/meta/chapter-meta.php',
    'meta/creators-meta' => EPIX_INC . '/meta/creators-meta.php',

    // Teams & Credits
    'teams/scans'     => EPIX_INC . '/teams/scans.php',
    'credits/credits' => EPIX_INC . '/credits/credits.php',

    // API
    'api/rest' => EPIX_INC . '/api/rest.php',

    // Admin
    'admin/dashboard'         => EPIX_INC . '/admin/dashboard.php',
    'admin/settings'          => EPIX_INC . '/admin/settings.php',
    'admin/series-admin'      => EPIX_INC . '/admin/series-admin.php',
    'admin/scans-admin'       => EPIX_INC . '/admin/scans-admin.php',
    'admin/creators-admin'    => EPIX_INC . '/admin/creators-admin.php',
    'admin/columns'           => EPIX_INC . '/admin/columns.php',
    'admin/dashboard-router'  => EPIX_INC . '/admin/dashboard-router.php',
    'admin/dashboard-api'     => EPIX_INC . '/admin/dashboard-api.php',
    'admin/enqueue'           => EPIX_INC . '/admin/enqueue.php',

    // Core
    'setup' => EPIX_INC . '/setup.php',
    'hooks' => EPIX_INC . '/hooks.php',
];

foreach ($epix_modules as $module => $path) {
    if (file_exists($path)) {
        require_once $path;
    } else {
        // 🔍 Useful for debugging
        error_log("[Epix] Missing module: {$module}");
    }
}


// ─── Flush rewrite rules (Theme activation) ───────────────────────────────────
add_action('after_switch_theme', function () {
    if (class_exists('Epix_Dashboard_Router')) {
        Epix_Dashboard_Router::add_rewrite_rules();
    }
    flush_rewrite_rules();
});


// ─── Flush on theme switch (optional cleanup) ─────────────────────────────────
add_action('switch_theme', function () {
    flush_rewrite_rules();
});