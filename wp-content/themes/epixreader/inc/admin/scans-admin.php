<?php
/**
 * EpixReader - Scans Admin Meta Boxes
 */

defined('ABSPATH') || exit('!');

add_action('add_meta_boxes', 'epix_register_scan_meta_boxes');

function epix_register_scan_meta_boxes(): void {
    add_meta_box('epix_scan_info',    __('Scan Info',    'epixreader'), 'epix_scan_info_cb',    'epix_scan', 'normal', 'high');
    add_meta_box('epix_scan_members', __('Members',      'epixreader'), 'epix_scan_members_cb', 'epix_scan', 'normal', 'default');
    add_meta_box('epix_scan_series',   __('Series (read-only)', 'epixreader'), 'epix_scan_series_cb', 'epix_scan', 'side', 'default');
}

// ─── Scan Info ────────────────────────────────────────────────────────────────

function epix_scan_info_cb(\WP_Post $post): void {
    wp_nonce_field('epix_scan_meta', 'epix_scan_nonce');

    $fields = [
        '_epix_scan_website' => ['label' => __('Website',  'epixreader'), 'type' => 'url'],
        '_epix_scan_discord' => ['label' => __('Discord',  'epixreader'), 'type' => 'url', 'placeholder' => 'https://discord.gg/...'],
        '_epix_scan_twitter' => ['label' => __('Twitter',  'epixreader'), 'type' => 'text', 'placeholder' => '@handle'],
        '_epix_scan_status'  => ['label' => __('Status',   'epixreader'), 'type' => 'select', 'options' => [
            'active'   => __('Active',   'epixreader'),
            'inactive' => __('Inactive', 'epixreader'),
            'hiatus'   => __('Hiatus',   'epixreader'),
        ]],
        '_epix_scan_founded' => ['label' => __('Founded',  'epixreader'), 'type' => 'text', 'placeholder' => 'YYYY'],
    ];

    echo '<div class="epix-meta-grid">';
    foreach ($fields as $key => $f) {
        $val = get_post_meta($post->ID, $key, true);
        echo '<div class="epix-meta-field">';
        echo '<label for="' . esc_attr($key) . '">' . esc_html($f['label']) . '</label>';
        if ($f['type'] === 'select') {
            echo '<select name="' . esc_attr($key) . '" style="width:100%;">';
            foreach ($f['options'] as $v => $l) {
                echo '<option value="' . esc_attr($v) . '"' . selected($val, $v, false) . '>' . esc_html($l) . '</option>';
            }
            echo '</select>';
        } else {
            echo '<input type="' . esc_attr($f['type']) . '" name="' . esc_attr($key) . '" id="' . esc_attr($key) . '" value="' . esc_attr($val) . '" placeholder="' . esc_attr($f['placeholder'] ?? '') . '" style="width:100%;">';
        }
        echo '</div>';
    }
    echo '</div>';
}

// ─── Scan Members ─────────────────────────────────────────────────────────────

function epix_scan_members_cb(\WP_Post $post): void {
    $members_meta = get_post_meta($post->ID, '_epix_scan_members', true);
    if (!is_array($members_meta)) $members_meta = [];

    $role_opts   = epix_get_scan_member_roles();
    $all_members = get_users([
        'orderby'        => 'display_name',
        'order'          => 'ASC',
    ]);

    echo '<p class="description">' . __('Add scan members and their roles within this scan.', 'epixreader') . '</p>';
    echo '<div id="epix-scan-member-rows">';

    $idx = 0;
    foreach ($members_meta as $m) {
        epix_render_scan_member_row($idx++, $m, $all_members, $role_opts);
    }

    echo '</div>';
    echo '<button type="button" id="epix-add-scan-member" class="button">+ ' . __('Add User', 'epixreader') . '</button>';
    echo ' <a href="' . esc_url(admin_url('user-new.php')) . '" target="_blank" class="button">' . __('Create New User', 'epixreader') . '</a>';

    echo '<script type="text/template" id="epix-scan-member-row-tpl">';
    epix_render_scan_member_row('{{IDX}}', [], $all_members, $role_opts);
    echo '</script>';

    // Inline JS for this specific repeater
    ?>
    <script>
    jQuery(function($){
        $('#epix-add-scan-member').on('click', function(){
            var tpl = $('#epix-scan-member-row-tpl').html();
            var idx = $('.epix-scan-member-row').length;
            tpl = tpl.replace(/\{\{IDX\}\}/g, idx);
            $('#epix-scan-member-rows').append(tpl);
        });
    });
    </script>
    <?php
}

function epix_render_scan_member_row(mixed $idx, array $m, array $all_members, array $role_opts): void {
    $selected_member = (int)($m['member_id'] ?? 0);
    $selected_srole  = $m['staff_role'] ?? 'member';
    $selected_roles  = (array)($m['roles'] ?? []);
    $staff_roles     = epix_get_team_staff_roles();

    echo '<div class="epix-scan-member-row" style="display:flex;gap:12px;align-items:flex-start;margin-bottom:10px;padding:10px;background:#f9f9f9;border:1px solid #ddd;border-radius:4px;">';

    echo '<div style="flex:1;">';
    echo '<label>' . __('Member', 'epixreader') . '</label><br>';
    echo '<select name="_epix_scan_members[' . $idx . '][member_id]" style="width:100%;">';
    echo '<option value="">' . __('— Select —', 'epixreader') . '</option>';
    foreach ($all_members as $mem) {
        $username = $mem->display_name;
        echo '<option value="' . esc_attr($mem->ID) . '"' . selected($selected_member, $mem->ID, false) . '>' . esc_html($username) . ' (' . esc_html($mem->user_login) . ')</option>';
    }
    echo '</select>';
    echo '</div>';

    echo '<div style="flex:1;">';
    echo '<label>' . __('Staff Role', 'epixreader') . '</label><br>';
    echo '<select name="_epix_scan_members[' . $idx . '][staff_role]" style="width:100%;">';
    foreach ($staff_roles as $rk => $rv) {
        echo '<option value="' . esc_attr($rk) . '"' . selected($selected_srole, $rk, false) . '>' . esc_html($rv) . '</option>';
    }
    echo '</select>';
    echo '</div>';

    echo '<div style="flex:2;">';
    echo '<label>' . __('Roles in this scan', 'epixreader') . '</label><br>';
    echo '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
    foreach ($role_opts as $role_key => $role_label) {
        $checked = in_array($role_key, $selected_roles, true) ? 'checked' : '';
        echo '<label style="display:flex;align-items:center;gap:3px;font-size:12px;">';
        echo '<input type="checkbox" name="_epix_scan_members[' . $idx . '][roles][]" value="' . esc_attr($role_key) . '" ' . $checked . '>';
        echo esc_html($role_label);
        echo '</label>';
    }
    echo '</div></div>';

    echo '<div><button type="button" class="button epix-remove-row" style="margin-top:20px;">✕</button></div>';
    echo '</div>';
}

// ─── Series associated with this scan (read-only sidebar) ─────────────────────

function epix_scan_series_cb(\WP_Post $post): void {
    global $wpdb;

    $scan_id = $post->ID;

    // Find series where this scan appears in _epix_series_scans
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta}
         WHERE meta_key = '_epix_series_scans'
         AND meta_value LIKE %s",
        '%i:' . $scan_id . ';%'
    ));

    if (empty($ids)) {
        echo '<p style="color:#999;">' . __('No series linked yet.', 'epixreader') . '</p>';
        return;
    }

    $series_list = get_posts(['post_type' => 'series', 'post__in' => array_map('intval', $ids), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    echo '<ul style="margin:0;padding-left:16px;">';
    foreach ($series_list as $m) {
        echo '<li><a href="' . esc_url(get_edit_post_link($m->ID)) . '">' . esc_html($m->post_title) . '</a></li>';
    }
    echo '</ul>';
}

// ─── Save Scan Meta ───────────────────────────────────────────────────────────

add_action('save_post_epix_scan', 'epix_save_scan_meta', 10);

function epix_save_scan_meta(int $post_id): void {
    if (!isset($_POST['epix_scan_nonce']) || !wp_verify_nonce($_POST['epix_scan_nonce'], 'epix_scan_meta')) return;
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;
    if (!current_user_can('edit_post', $post_id)) return;

    // Scalar
    $scalars = ['_epix_scan_website', '_epix_scan_discord', '_epix_scan_twitter', '_epix_scan_status', '_epix_scan_founded'];
    foreach ($scalars as $key) {
        if (isset($_POST[$key])) {
            update_post_meta($post_id, $key, sanitize_text_field(wp_unslash($_POST[$key])));
        }
    }

    // Members
    if (isset($_POST['_epix_scan_members']) && is_array($_POST['_epix_scan_members'])) {
        epix_save_scan_members($post_id, array_values($_POST['_epix_scan_members']));
    } else {
        delete_post_meta($post_id, '_epix_scan_members');
    }
}