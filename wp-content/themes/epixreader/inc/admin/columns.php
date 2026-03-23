<?php
/**
 * EpixReader - Admin List Columns
 */

defined('ABSPATH') || exit('!');

// ─── Series Columns ────────────────────────────────────────────────────────────

add_filter('manage_series_posts_columns', function (array $cols): array {
    $new = [];
    $new['cb']          = $cols['cb'];
    $new['thumbnail']   = __('Cover', 'epixreader');
    $new['title']       = $cols['title'];
    $new['epix_authors']= __('Authors', 'epixreader');
    $new['epix_type']   = __('Type',    'epixreader');
    $new['epix_status'] = __('Status',  'epixreader');
    $new['epix_chapters']= __('Chapters','epixreader');
    $new['epix_views']  = __('Views',   'epixreader');
    $new['epix_flags']  = __('Flags',   'epixreader');
    $new['date']        = $cols['date'];
    return $new;
});

add_action('manage_series_posts_custom_column', function (string $col, int $post_id): void {
    switch ($col) {
        case 'thumbnail':
            $url = get_the_post_thumbnail_url($post_id, 'thumbnail');
            if ($url) echo '<img src="' . esc_url($url) . '" style="width:45px;height:65px;object-fit:cover;border-radius:3px;">';
            else       echo '<span style="color:#ccc;font-size:11px;">—</span>';
            break;

        case 'epix_authors':
            $authors = get_post_meta($post_id, '_epix_series_authors', true);
            if (!empty($authors)) {
                $names = array_map(fn($id) => get_the_title($id), (array)$authors);
                echo esc_html(implode(', ', $names));
            } else {
                echo '—';
            }
            break;

        case 'epix_type':
            echo esc_html(get_post_meta($post_id, '_epix_type', true) ?: '—');
            break;

        case 'epix_status':
            $s = get_post_meta($post_id, '_epix_status', true);
            $cls = sanitize_title($s);
            echo $s ? '<span class="epix-badge epix-badge--' . esc_attr($cls) . '">' . esc_html($s) . '</span>' : '—';
            break;

        case 'epix_chapters':
            global $wpdb;
            $series  = get_post($post_id);
            $count  = 0;
            if ($series) {
                $count = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->posts} p
                     INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
                     INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                     INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
                     WHERE t.slug = %s AND tt.taxonomy = 'category' AND p.post_type = 'chapter' AND p.post_status = 'publish'",
                    $series->post_name
                ));
            }
            echo '<a href="' . esc_url(admin_url('edit.php?category_name=' . ($series->post_name ?? '') . '&post_type=chapter')) . '">' . number_format($count) . '</a>';
            break;

        case 'epix_views':
            echo number_format(epix_get_views($post_id, 'total'));
            break;

        case 'epix_flags':
            $flags = [];
            if (get_post_meta($post_id, '_epix_is_hot',      true) === '1') $flags[] = '🔥';
            if (get_post_meta($post_id, '_epix_is_project',  true) === '1') $flags[] = '📌';
            if (get_post_meta($post_id, '_epix_is_nsfw',     true) === '1') $flags[] = '🔞';
            if (get_post_meta($post_id, '_epix_is_licensed', true) === '1') $flags[] = '©️';
            echo $flags ? implode(' ', $flags) : '—';
            break;
    }
}, 10, 2);

// Sortable columns
add_filter('manage_edit-series_sortable_columns', function (array $cols): array {
    $cols['epix_views']  = 'epix_views';
    $cols['epix_status'] = 'epix_status';
    return $cols;
});

// ─── Chapter (post) Columns ───────────────────────────────────────────────────

add_filter('manage_chapter_posts_columns', function (array $cols): array {
    $new = [];
    $new['cb']             = $cols['cb'];
    $new['title']          = $cols['title'];
    $new['epix_series']     = __('Series',   'epixreader');
    $new['epix_chapter']   = __('Chapter', 'epixreader');
    $new['epix_scan']      = __('Scan',    'epixreader');
    $new['epix_views']     = __('Views',   'epixreader');
    $new['date']           = $cols['date'];
    return $new;
});

add_action('manage_chapter_posts_custom_column', function (string $col, int $post_id): void {
    switch ($col) {
        case 'epix_series':
            $series_id = get_post_meta($post_id, '_epix_series_id', true);
            if ($series_id) {
                echo '<a href="' . esc_url(get_edit_post_link($series_id)) . '">' . esc_html(get_the_title($series_id)) . '</a>';
            } else {
                echo '—';
            }
            break;

        case 'epix_chapter':
            $num   = get_post_meta($post_id, '_epix_chapter_number', true);
            $title = get_post_meta($post_id, '_epix_chapter_title',  true);
            echo $num ? '<span class="epix-badge" style="background:#e2e8f0;color:#333;">Ch. ' . esc_html($num) . '</span>' : '—';
            if ($title) echo ' <span style="color:#666;font-size:11px;">' . esc_html($title) . '</span>';
            break;

        case 'epix_scan':
            $scans_data  = epix_get_chapter_scans($post_id);
            $current_ids = (array)($scans_data['current'] ?? []);
            $names = array_map(fn($id) => get_the_title($id), array_filter($current_ids));
            echo $names ? esc_html(implode(', ', $names)) : '—';
            break;

        case 'epix_views':
            echo number_format(epix_get_views($post_id));
            break;
    }
}, 10, 2);

// ─── Scan Columns ─────────────────────────────────────────────────────────────

add_filter('manage_epix_scan_posts_columns', function (array $cols): array {
    $cols['epix_members'] = __('Members', 'epixreader');
    return $cols;
});

add_action('manage_epix_scan_posts_custom_column', function (string $col, int $post_id): void {
    if ($col === 'epix_members') {
        $members = epix_get_scan_members($post_id);
        echo count($members);
    }
}, 10, 2);

// ─── Creator Columns ──────────────────────────────────────────────────────────

foreach (['author', 'artist', 'studio'] as $pt) {
    add_filter("manage_epix_{$pt}_posts_columns", function (array $cols): array {
        $cols['epix_creator_works'] = __('Works', 'epixreader');
        return $cols;
    });

    add_action("manage_epix_{$pt}_posts_custom_column", function (string $col, int $post_id) use ($pt): void {
        if ($col === 'epix_creator_works') {
            global $wpdb;
            // Count series linked to this creator
            $meta_key = '_epix_series_' . $pt . 's';
            $count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
                $meta_key,
                '%"' . $post_id . '"%'
            ));
            echo (int)$count;
        }
    }, 10, 2);
}

// ─── Sorting by views ────────────────────────────────────────────────────────

add_action('pre_get_posts', function (\WP_Query $query): void {
    if (!is_admin() || !$query->is_main_query()) return;

    $orderby = $query->get('orderby');
    if ($orderby === 'epix_views') {
        $query->set('meta_key', '_epix_views_total');
        $query->set('orderby',  'meta_value_num');
    }
});