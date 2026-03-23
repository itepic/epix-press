<?php
/**
 * EpixReader - Credits System
 * Centralizes credit display logic for chapters and series pages.
 */

defined('ABSPATH') || exit('!');

/**
 * Render credits block for a chapter.
 * Groups credits by role for clean display.
 */
function epix_render_chapter_credits_block(int $chapter_id): void {
    $credits = epix_get_chapter_credits($chapter_id);
    if (empty($credits)) return;

    // Group by role
    $by_role = [];
    $roles   = epix_get_scan_member_roles();

    foreach ($credits as $c) {
        foreach ($c['roles'] as $role) {
            $by_role[$role][] = $c['user'];
        }
    }

    echo '<div class="epix-credits">';
    echo '<h4 class="epix-credits__title">' . esc_html__('Credits', 'epixreader') . '</h4>';
    echo '<dl class="epix-credits__list">';
    foreach ($by_role as $role => $members) {
        $label = $roles[$role] ?? ucfirst($role);
        echo '<dt>' . esc_html($label) . '</dt>';
        echo '<dd>';
        $names = array_map(function (\WP_User $u) {
            $display  = $u->display_name;
            $website  = $u->user_url;

            return $website
                ? '<a href="' . esc_url($website) . '" target="_blank" rel="noopener">' . esc_html($display) . '</a>'
                : esc_html($display);
        }, $members);
        echo implode(', ', $names);
        echo '</dd>';
    }
    echo '</dl></div>';
}

/**
 * Render scans block for a series or chapter.
 */
function epix_render_scans_block(int $post_id, string $context = 'series'): void {
    $scans = ($context === 'series')
        ? epix_get_series_scans($post_id)
        : epix_get_chapter_scans($post_id);

    $has_current = !empty($scans['current']);
    $has_past    = !empty($scans['past']);

    if (!$has_current && !$has_past) return;

    echo '<div class="epix-scans-block">';

    if ($has_current) {
        echo '<div class="epix-scans-block__group">';
        echo '<strong>' . esc_html__('Scanlation Scan', 'epixreader') . ':</strong> ';
        $names = array_map(function ($tid) {
            $scan = get_post((int)$tid);
            if (!$scan) return '';
            return '<a href="' . esc_url(get_permalink($scan->ID)) . '">' . esc_html($scan->post_title) . '</a>';
        }, (array)$scans['current']);
        echo implode(', ', array_filter($names));
        echo '</div>';
    }

    if ($has_past) {
        echo '<div class="epix-scans-block__group epix-scans-block__group--past">';
        echo '<small>' . esc_html__('Previously by', 'epixreader') . ': ';
        $names = array_map(function ($tid) {
            $scan = get_post((int)$tid);
            if (!$scan) return '';
            return '<a href="' . esc_url(get_permalink($scan->ID)) . '">' . esc_html($scan->post_title) . '</a>';
        }, (array)$scans['past']);
        echo implode(', ', array_filter($names));
        echo '</small></div>';
    }

    echo '</div>';
}

/**
 * Render creators block (Authors / Artists / Studios) for a series.
 */
function epix_render_creators_block(int $series_id): void {
    echo '<div class="epix-creators-block">';
    foreach (['author', 'artist', 'studio'] as $type) {
        $ids = get_post_meta($series_id, "_epix_series_{$type}s", true);
        if (!empty($ids)) {
            $label = ucfirst($type) . (count((array)$ids) > 1 ? 's' : '');
            
            // Allow translation using fixed strings
            if ($type === 'author') $label = count((array)$ids) > 1 ? __('Authors', 'epixreader') : __('Author', 'epixreader');
            if ($type === 'artist') $label = count((array)$ids) > 1 ? __('Artists', 'epixreader') : __('Artist', 'epixreader');
            if ($type === 'studio') $label = count((array)$ids) > 1 ? __('Studios', 'epixreader') : __('Studio', 'epixreader');

            echo '<div class="epix-creators-item">';
            echo '<span class="epix-creators-item__label">' . esc_html($label) . ':</span> ';
            $links = array_map(function ($id) {
                $p = get_post($id);
                if (!$p) return '';
                return '<a href="' . esc_url(get_permalink($p->ID)) . '">' . esc_html($p->post_title) . '</a>';
            }, (array)$ids);
            echo implode(', ', array_filter($links));
            echo '</div>';
        }
    }
    echo '</div>';
}