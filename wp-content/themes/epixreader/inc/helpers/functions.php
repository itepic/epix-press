<?php
/**
 * EpixReader - Helper Functions
 */

defined('ABSPATH') || exit('!');

// ─── URL Helpers ──────────────────────────────────────────────────────────────

function epix_chapter_url(string $postname): string {
    return trailingslashit(home_url($postname));
}

function epix_remove_photon(string $url): string {
    $cdn_hosts = ['i0.wp.com/', 'i1.wp.com/', 'i2.wp.com/', 'i3.wp.com/'];
    return str_ireplace($cdn_hosts, '', $url);
}

function epix_add_photon(string $url, int $w = 0, int $h = 0): string {
    if (!$url || strpos($url, '?') !== false) return $url;

    $hostname = parse_url($url, PHP_URL_HOST);
    if (!$hostname || str_contains($hostname, '.wp.com')) return $url;

    $hosts    = array_map(fn($i) => "i{$i}.wp.com/{$hostname}", range(0, 3));
    $selected = $hosts[abs(crc32(basename($url)) % count($hosts))];
    $new_url  = str_replace($hostname, $selected, $url);

    if ($w && $h) return $new_url . "?resize={$w},{$h}";
    if ($w)       return $new_url . "?w={$w}";
    if ($h)       return $new_url . "?h={$h}";

    return $new_url;
}

function epix_blogger_fix(string $url): string {
    $blogspot = ['1.bp.blogspot.com','2.bp.blogspot.com','3.bp.blogspot.com','4.bp.blogspot.com'];
    return str_replace($blogspot, 'i0.wp.com/lh3.googleusercontent.com', $url);
}

// ─── Image Helpers ────────────────────────────────────────────────────────────

function epix_get_thumbnail_url(int $post_id, string $size = 'epix-cover'): string {
    $url = get_the_post_thumbnail_url($post_id, $size);
    if (!$url) return EPIX_ASSETS . '/img/placeholder.jpg';

    if (epix_option('photon_covers') === '1') {
        $url = epix_add_photon($url);
    }
    return $url;
}

function epix_get_thumbnail_html(int $post_id, string $size = 'epix-cover', array $attr = []): string {
    $url   = epix_get_thumbnail_url($post_id, $size);
    $title = get_the_title($post_id);
    $attr  = wp_parse_args($attr, ['class' => 'epix-cover', 'loading' => 'lazy', 'alt' => esc_attr($title)]);

    $attrs = '';
    foreach ($attr as $k => $v) {
        $attrs .= ' ' . esc_attr($k) . '="' . esc_attr($v) . '"';
    }
    return '<img src="' . esc_url($url) . '"' . $attrs . '>';
}

// ─── Post Helpers ─────────────────────────────────────────────────────────────

function epix_get_series_chapters(int $series_id, array $args = []): array {
    $defaults = ['showposts' => 5000, 'order' => 'DESC', 'orderby' => 'date'];
    $args     = wp_parse_args($args, $defaults);

    $post  = get_post($series_id);
    if (!$post) return [];

    $query_args = [
        'category_name'          => $post->post_name,
        'order'                  => $args['order'],
        'orderby'                => $args['orderby'],
        'showposts'              => $args['showposts'],
        'post_type'              => 'chapter',
        'post_status'            => 'publish',
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
        'update_post_meta_cache' => false,
        'cache_results'          => false,
    ];

    return get_posts($query_args);
}

function epix_get_latest_chapters(int $series_id, int $limit = 3): array {
    $chapters = get_post_meta($series_id, '_epix_latest_chapters', true);
    if (!is_array($chapters)) return [];

    return array_slice($chapters, 0, $limit);
}

function epix_update_latest_chapters(int $series_id): void {
    $post = get_post($series_id);
    if (!$post || $post->post_type !== 'series') return;

    $chapters = epix_get_series_chapters($series_id, ['showposts' => 3]);
    $data     = [];

    foreach ($chapters as $ch) {
        $data[] = [
            'id'        => $ch->ID,
            'number'    => get_post_meta($ch->ID, '_epix_chapter_number', true),
            'title'     => get_post_meta($ch->ID, '_epix_chapter_title', true),
            'permalink' => $ch->post_name,
            'time'      => get_the_time('U', $ch->ID),
        ];
    }

    update_post_meta($series_id, '_epix_latest_chapters', $data);
    EpixCache::flush_related($series_id);
}

// ─── Views / Stats ────────────────────────────────────────────────────────────

function epix_increment_views(int $post_id): void {
    $count = (int) get_post_meta($post_id, '_epix_views_total', true);
    update_post_meta($post_id, '_epix_views_total', $count + 1);

    // Daily view tracking
    $today = date('Ymd');
    $daily = get_post_meta($post_id, '_epix_views_daily', true);
    if (!is_array($daily)) $daily = [];

    $daily[$today] = ($daily[$today] ?? 0) + 1;

    // Keep only last 30 days
    ksort($daily);
    if (count($daily) > 30) {
        $daily = array_slice($daily, -30, 30, true);
    }

    update_post_meta($post_id, '_epix_views_daily', $daily);

    // Weekly & monthly aggregates
    $seven_days  = date('Ymd', strtotime('-7 days'));
    $thirty_days = date('Ymd', strtotime('-30 days'));

    $weekly  = array_sum(array_filter($daily, fn($k) => $k >= $seven_days,  ARRAY_FILTER_USE_KEY));
    $monthly = array_sum(array_filter($daily, fn($k) => $k >= $thirty_days, ARRAY_FILTER_USE_KEY));

    update_post_meta($post_id, '_epix_views_weekly',  $weekly);
    update_post_meta($post_id, '_epix_views_monthly', $monthly);
}

function epix_get_views(int $post_id, string $period = 'total'): int {
    $key_map = [
        'total'   => '_epix_views_total',
        'weekly'  => '_epix_views_weekly',
        'monthly' => '_epix_views_monthly',
    ];
    $key = $key_map[$period] ?? '_epix_views_total';
    return (int) get_post_meta($post_id, $key, true);
}

// ─── Theme Options ────────────────────────────────────────────────────────────

function epix_option(string $key, $default = ''): mixed {
    $options = get_option('epix_settings', []);
    return $options[$key] ?? $default;
}

function epix_update_option(string $key, mixed $value): void {
    $options      = get_option('epix_settings', []);
    $options[$key] = $value;
    update_option('epix_settings', $options);
}

// ─── Breadcrumb ───────────────────────────────────────────────────────────────

function epix_breadcrumb(): void {
    if (epix_option('breadcrumb') !== '1') return;

    $items   = [];
    $items[] = ['url' => home_url('/'), 'label' => get_bloginfo('name')];

    if (is_singular('series')) {
        $items[] = ['url' => get_the_permalink(), 'label' => get_the_title()];
    } elseif (is_singular('chapter')) {
        $series_id = (int) get_post_meta(get_the_ID(), '_epix_series_id', true);
        if ($series_id) {
            $items[] = ['url' => get_the_permalink($series_id), 'label' => get_the_title($series_id)];
        }
        $items[] = ['url' => get_the_permalink(), 'label' => get_the_title()];
    }

    echo '<nav class="epix-breadcrumb" aria-label="Breadcrumb"><ol itemscope itemtype="http://schema.org/BreadcrumbList">';
    foreach ($items as $i => $item) {
        $pos = $i + 1;
        echo '<li itemprop="itemListElement" itemscope itemtype="http://schema.org/ListItem">';
        echo '<a itemprop="item" href="' . esc_url($item['url']) . '"><span itemprop="name">' . esc_html($item['label']) . '</span></a>';
        echo '<meta itemprop="position" content="' . $pos . '">';
        echo '</li>';
        if ($pos < count($items)) echo '<li aria-hidden="true">›</li>';
    }
    echo '</ol></nav>';
}

/**
 * Dashboard Helpers
 */
function epix_get_chapter_count(int $series_id): int {
    $query = new WP_Query([
        'post_type'      => 'chapter',
        'meta_query'     => [['key' => '_epix_series_id', 'value' => $series_id]],
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);
    return (int) $query->post_count;
}

function truncate_post_title(string $string, int $limit = 30): string {
    if (mb_strlen($string) > $limit) {
        return mb_substr($string, 0, $limit) . '...';
    }
    return $string;
}