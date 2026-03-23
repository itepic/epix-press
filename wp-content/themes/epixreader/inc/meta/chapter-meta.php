<?php
/**
 * EpixReader - Chapter Meta Boxes (post type: post)
 */

defined('ABSPATH') || exit('!');

add_action('add_meta_boxes', 'epix_register_chapter_meta_boxes');

function epix_register_chapter_meta_boxes(): void {
    add_meta_box('epix_chapter_info',    __('Chapter Info',    'epixreader'), 'epix_chapter_info_cb',    'chapter', 'normal', 'high');
    add_meta_box('epix_chapter_scans',   __('Chapter Scans',   'epixreader'), 'epix_chapter_scans_cb',   'chapter', 'normal', 'default');
    add_meta_box('epix_chapter_credits', __('Chapter Credits', 'epixreader'), 'epix_chapter_credits_cb', 'chapter', 'normal', 'default');
    add_meta_box('epix_chapter_images',  __('Reader Images',   'epixreader'), 'epix_chapter_images_cb',  'chapter', 'normal', 'default');
}

// ─── Chapter Info ─────────────────────────────────────────────────────────────

function epix_chapter_info_cb(\WP_Post $post): void {
    wp_nonce_field('epix_chapter_meta', 'epix_chapter_nonce');

    $series_id       = get_post_meta($post->ID, '_epix_series_id',       true);
    $chapter_number = get_post_meta($post->ID, '_epix_chapter_number', true);
    $chapter_title  = get_post_meta($post->ID, '_epix_chapter_title',  true);
    $download_link  = get_post_meta($post->ID, '_epix_download_link',  true);
    $chapter_volume = get_post_meta($post->ID, '_epix_chapter_volume', true);
    $chapter_season = get_post_meta($post->ID, '_epix_chapter_season', true);

    // Series selector
    $seriess = get_posts(['post_type' => 'series', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => 'publish']);

    echo '<div class="epix-meta-grid">';

    echo '<div class="epix-meta-field epix-meta-field--full">';
    echo '<label for="_epix_series_id">' . __('Parent Series *', 'epixreader') . '</label>';
    echo '<select name="_epix_series_id" id="_epix_series_id" required style="width:100%;">';
    echo '<option value="">' . __('— Select Series —', 'epixreader') . '</option>';
    foreach ($seriess as $m) {
        echo '<option value="' . esc_attr($m->ID) . '"' . selected($series_id, $m->ID, false) . '>' . esc_html($m->post_title) . '</option>';
    }
    echo '</select>';
    echo '</div>';

    $fields = [
        '_epix_chapter_number' => ['label' => __('Chapter Number', 'epixreader'), 'type' => 'text',   'val' => $chapter_number, 'placeholder' => '1, 1.5, 10'],
        '_epix_chapter_volume' => ['label' => __('Volume',         'epixreader'), 'type' => 'number', 'val' => $chapter_volume, 'placeholder' => '1'],
        '_epix_chapter_season' => ['label' => __('Season',         'epixreader'), 'type' => 'number', 'val' => $chapter_season, 'placeholder' => '1'],
        '_epix_chapter_title'  => ['label' => __('Chapter Title',  'epixreader'), 'type' => 'text',   'val' => $chapter_title,  'placeholder' => __('Optional', 'epixreader')],
        '_epix_download_link'  => ['label' => __('Download Link',  'epixreader'), 'type' => 'url',    'val' => $download_link,  'placeholder' => 'https://'],
    ];

    foreach ($fields as $key => $f) {
        echo '<div class="epix-meta-field">';
        echo '<label for="' . esc_attr($key) . '">' . esc_html($f['label']) . '</label>';
        echo '<input type="' . esc_attr($f['type']) . '" name="' . esc_attr($key) . '" id="' . esc_attr($key) . '" value="' . esc_attr($f['val']) . '" placeholder="' . esc_attr($f['placeholder'] ?? '') . '" style="width:100%;">';
        echo '</div>';
    }

    echo '</div>';
}

// ─── Chapter Scans ────────────────────────────────────────────────────────────

function epix_chapter_scans_cb(\WP_Post $post): void {
    $scans_data = epix_get_chapter_scans($post->ID);
    $all_scans  = get_posts(['post_type' => 'epix_scan', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);

    echo '<p class="description">' . __('Which scan(s) worked on this specific chapter?', 'epixreader') . '</p>';

    foreach (['current' => __('Current Scans', 'epixreader'), 'past' => __('Past Scans', 'epixreader')] as $type => $label) {
        echo '<div style="margin-bottom:14px;">';
        echo '<strong>' . esc_html($label) . '</strong><br>';
        echo '<select name="_epix_chapter_scans[' . $type . '][]" multiple style="width:100%;min-height:70px;">';
        foreach ($all_scans as $t) {
            $sel = in_array($t->ID, (array)($scans_data[$type] ?? []), false) ? 'selected' : '';
            echo '<option value="' . esc_attr($t->ID) . '" ' . $sel . '>' . esc_html($t->post_title) . '</option>';
        }
        echo '</select>';
        echo '</div>';
    }
}

// ─── Chapter Credits ──────────────────────────────────────────────────────────

function epix_chapter_credits_cb(\WP_Post $post): void {
    $credits     = get_post_meta($post->ID, '_epix_chapter_credits', true);
    if (!is_array($credits)) $credits = [];

    $role_opts   = epix_get_scan_member_roles();
    $all_members = get_users([
        'orderby'        => 'display_name',
        'order'          => 'ASC',
    ]);

    echo '<p class="description">' . __('Individual credits for this chapter. Can have multiple people per role.', 'epixreader') . '</p>';

    echo '<div id="epix-credits-rows">';
    $idx = 0;
    foreach ($credits as $credit) {
        epix_render_credit_row($idx++, $credit, $all_members, $role_opts);
    }
    echo '</div>';

    echo '<button type="button" id="epix-add-credit" class="button">' . __('+ Add Credit Row', 'epixreader') . '</button>';
    echo ' <a href="' . esc_url(admin_url('user-new.php')) . '" target="_blank" class="button">' . __('Create User', 'epixreader') . '</a>';

    echo '<script type="text/template" id="epix-credit-row-tpl">';
    epix_render_credit_row('{{IDX}}', [], $all_members, $role_opts);
    echo '</script>';
}

function epix_render_credit_row(mixed $idx, array $credit, array $all_members, array $role_opts): void {
    $selected_member = (int)($credit['member_id'] ?? 0);
    $selected_roles  = (array)($credit['roles'] ?? []);

    echo '<div class="epix-credit-row" style="display:flex;gap:12px;align-items:flex-start;margin-bottom:10px;padding:10px;background:#f9f9f9;border:1px solid #ddd;border-radius:4px;">';

    echo '<div style="flex:1;">';
    echo '<label>' . __('Member', 'epixreader') . '</label><br>';
    echo '<select name="_epix_chapter_credits[' . $idx . '][member_id]" style="width:100%;">';
    echo '<option value="">' . __('— Select Member —', 'epixreader') . '</option>';
    foreach ($all_members as $m) {
        echo '<option value="' . esc_attr($m->ID) . '"' . selected($selected_member, $m->ID, false) . '>' . esc_html($m->display_name) . ' (' . esc_html($m->user_login) . ')</option>';
    }
    echo '</select>';
    echo '</div>';

    echo '<div style="flex:2;">';
    echo '<label>' . __('Roles', 'epixreader') . '</label><br>';
    echo '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
    foreach ($role_opts as $role_key => $role_label) {
        $checked = in_array($role_key, $selected_roles, true) ? 'checked' : '';
        echo '<label style="display:flex;align-items:center;gap:3px;font-size:12px;">';
        echo '<input type="checkbox" name="_epix_chapter_credits[' . $idx . '][roles][]" value="' . esc_attr($role_key) . '" ' . $checked . '>';
        echo esc_html($role_label);
        echo '</label>';
    }
    echo '</div></div>';

    echo '<div><button type="button" class="button epix-remove-row" style="margin-top:20px;">✕</button></div>';
    echo '</div>';
}

// ─── Reader Images ────────────────────────────────────────────────────────────

function epix_chapter_images_cb(\WP_Post $post): void {
    $image_mode = get_post_meta($post->ID, '_epix_image_mode', true) ?: 'content';
    $cdn_mode   = get_post_meta($post->ID, '_epix_cdn_mode',   true) ?: 'default';

    echo '<div style="display:flex;gap:24px;">';

    echo '<div>';
    echo '<label><strong>' . __('Image Source', 'epixreader') . '</strong></label><br>';
    foreach (['content' => __('Post Content (img tags)', 'epixreader'), 'meta' => __('Meta URL list', 'epixreader')] as $v => $l) {
        echo '<label style="display:block;margin-top:6px;"><input type="radio" name="_epix_image_mode" value="' . esc_attr($v) . '"' . checked($image_mode, $v, false) . '> ' . esc_html($l) . '</label>';
    }
    echo '</div>';

    echo '<div>';
    echo '<label><strong>' . __('Photon CDN Override', 'epixreader') . '</strong></label><br>';
    foreach (['default' => __('Default (theme setting)', 'epixreader'), 'enable' => __('Force Enable', 'epixreader'), 'disable' => __('Force Disable', 'epixreader')] as $v => $l) {
        echo '<label style="display:block;margin-top:6px;"><input type="radio" name="_epix_cdn_mode" value="' . esc_attr($v) . '"' . checked($cdn_mode, $v, false) . '> ' . esc_html($l) . '</label>';
    }
    echo '</div>';

    echo '</div>';

    // Image URL list (meta source)
    $image_urls = get_post_meta($post->ID, '_epix_image_urls', true);
    echo '<div style="margin-top:14px;">';
    echo '<label for="_epix_image_urls"><strong>' . __('Image URLs (one per line, for Meta mode)', 'epixreader') . '</strong></label><br>';
    echo '<textarea name="_epix_image_urls" id="_epix_image_urls" rows="6" style="width:100%;font-family:monospace;font-size:12px;">' . esc_textarea($image_urls) . '</textarea>';
    echo '</div>';
}

// ─── Save ─────────────────────────────────────────────────────────────────────

add_action('save_post_post', 'epix_save_chapter_meta', 10, 2);

function epix_save_chapter_meta(int $post_id, \WP_Post $post): void {
    if (!isset($_POST['epix_chapter_nonce']) || !wp_verify_nonce($_POST['epix_chapter_nonce'], 'epix_chapter_meta')) return;
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;
    if (!current_user_can('edit_post', $post_id)) return;

    // Scalar
    $scalars = ['_epix_series_id', '_epix_chapter_number', '_epix_chapter_volume', '_epix_chapter_season', '_epix_chapter_title', '_epix_download_link', '_epix_image_mode', '_epix_cdn_mode'];
    foreach ($scalars as $key) {
        if (isset($_POST[$key])) {
            update_post_meta($post_id, $key, sanitize_text_field(wp_unslash($_POST[$key])));
        }
    }

    // Image URLs (textarea - keep newlines, sanitize each line)
    if (isset($_POST['_epix_image_urls'])) {
        $lines = explode("\n", wp_unslash($_POST['_epix_image_urls']));
        $clean = implode("\n", array_map('esc_url_raw', array_filter(array_map('trim', $lines))));
        update_post_meta($post_id, '_epix_image_urls', $clean);
    }

    // Scans
    if (isset($_POST['_epix_chapter_scans'])) {
        $current = array_map('intval', (array)($_POST['_epix_chapter_scans']['current'] ?? []));
        $past    = array_map('intval', (array)($_POST['_epix_chapter_scans']['past']    ?? []));
        epix_save_chapter_scans($post_id, $current, $past);
    }

    // Credits
    if (isset($_POST['_epix_chapter_credits']) && is_array($_POST['_epix_chapter_credits'])) {
        epix_save_chapter_credits($post_id, array_values($_POST['_epix_chapter_credits']));
    }

    // Update parent series latest chapters
    $series_id = (int) get_post_meta($post_id, '_epix_series_id', true);
    if ($series_id) {
        epix_update_latest_chapters($series_id);
        epix_update_series_modified_date($series_id);
    }
}

function epix_update_series_modified_date(int $series_id): void {
    global $wpdb;
    if (!$series_id) return;

    $now     = current_time('mysql');
    $now_gmt = current_time('mysql', true);

    $wpdb->update(
        $wpdb->posts,
        ['post_modified' => $now, 'post_modified_gmt' => $now_gmt],
        ['ID' => $series_id],
        ['%s', '%s'],
        ['%d']
    );
    clean_post_cache($series_id);
}

// Auto-update when chapter is published (scheduled → publish)
add_action('transition_post_status', function (string $new, string $old, \WP_Post $post): void {
    if ($new === 'publish' && $old !== 'publish' && $post->post_type === 'chapter') {
        $series_id = (int) get_post_meta($post->ID, '_epix_series_id', true);
        if ($series_id) {
            epix_update_latest_chapters($series_id);
            epix_update_series_modified_date($series_id);
        }
    }
}, 10, 3);