<?php
/**
 * EpixReader - Scans System
 *
 * Scans (scanlation groups) with:
 *  - Members with roles (translator, cleaner, typesetter, proofreader, raw_provider, quality_checker)
 *  - Link to chapters (current scan & past scans per chapter/series)
 */

defined('ABSPATH') || exit('!');

// ─── Scan Post Type ───────────────────────────────────────────────────────────

add_action('init', function (): void {
    register_post_type('epix_scan', [
        'label'           => __('Scans', 'epixreader'),
        'labels'          => [
            'name'          => __('Scans',      'epixreader'),
            'singular_name' => __('Scan',       'epixreader'),
            'add_new_item'  => __('Add Scan',   'epixreader'),
            'edit_item'     => __('Edit Scan',  'epixreader'),
            'all_items'     => __('All Scans',  'epixreader'),
        ],
        'public'          => true,
        'show_in_rest'    => true,
        'show_in_menu'    => 'epix-dashboard',
        'menu_icon'       => 'dashicons-groups',
        'supports'        => ['title', 'editor', 'thumbnail'],
        'rewrite'         => ['slug' => 'scan'],
        'has_archive'     => true,
        'capability_type' => 'post',
    ]);
}, 0);




function epix_get_scan_member_roles(): array {
    return [
        'translator'      => __('Translator',       'epixreader'),
        'cleaner'         => __('Cleaner',           'epixreader'),
        'typesetter'      => __('Typesetter',        'epixreader'),
        'proofreader'     => __('Proofreader',       'epixreader'),
        'raw_provider'    => __('Raw Provider',      'epixreader'),
        'quality_checker' => __('Quality Checker',   'epixreader'),
        'redrawer'        => __('Redrawer',          'epixreader'),
        'editor'          => __('Editor',            'epixreader'),
    ];
}

function epix_get_team_staff_roles(): array {
    return [
        'leader' => __('Team Leader', 'epixreader'),
        'deputy' => __('Deputy Leader', 'epixreader'),
        'member' => __('Member', 'epixreader'),
    ];
}

// ─── Scan Data Helpers ────────────────────────────────────────────────────────

/**
 * Get all members of a scan with their roles.
 *
 * Stored on scan post as:
 * _epix_scan_members = [
 *   ['member_id' => 10, 'staff_role' => 'leader', 'roles' => ['translator', 'proofreader']],
 *   ['member_id' => 15, 'staff_role' => 'member', 'roles' => ['cleaner']],
 * ]
 */
function epix_get_scan_members(int $scan_id): array {
    $members = get_post_meta($scan_id, '_epix_scan_members', true);
    if (!is_array($members)) return [];

    $result = [];
    foreach ($members as $m) {
        $user = get_userdata((int)($m['member_id'] ?? 0));
        if (!$user) continue;
        $result[] = [
            'user'       => $user,
            'staff_role' => $m['staff_role'] ?? 'member',
            'roles'      => (array)($m['roles'] ?? []),
        ];
    }
    return $result;
}

function epix_save_scan_members(int $scan_id, array $members): void {
    $allowed = array_keys(epix_get_scan_member_roles());
    $clean   = [];

    foreach ($members as $m) {
        $mid   = (int)($m['member_id'] ?? 0);
        $srole = sanitize_text_field($m['staff_role'] ?? 'member');
        $roles = array_intersect((array)($m['roles'] ?? []), $allowed);
        if ($mid > 0) {
            $clean[] = [
                'member_id'  => $mid,
                'staff_role' => $srole,
                'roles'      => array_values($roles)
            ];
        }
    }

    update_post_meta($scan_id, '_epix_scan_members', $clean);
}

// ─── Chapter Scan Relations ───────────────────────────────────────────────────

/**
 * Get scans linked to a chapter (post type: post).
 *
 * _epix_chapter_scans = [
 *   'current' => [scan_id, ...],
 *   'past'    => [scan_id, ...],
 * ]
 */
function epix_get_chapter_scans(int $chapter_id): array {
    $data = get_post_meta($chapter_id, '_epix_chapter_scans', true);
    return wp_parse_args($data, ['current' => [], 'past' => []]);
}

function epix_save_chapter_scans(int $chapter_id, array $current_ids, array $past_ids = []): void {
    update_post_meta($chapter_id, '_epix_chapter_scans', [
        'current' => array_map('intval', $current_ids),
        'past'    => array_map('intval', $past_ids),
    ]);
}

/**
 * Get scans linked to a series (series level).
 * _epix_series_scans = ['current' => [id,...], 'past' => [id,...]]
 */
function epix_get_series_scans(int $series_id): array {
    $data = get_post_meta($series_id, '_epix_series_scans', true);
    return wp_parse_args($data, ['current' => [], 'past' => []]);
}

function epix_save_series_scans(int $series_id, array $current_ids, array $past_ids = []): void {
    update_post_meta($series_id, '_epix_series_scans', [
        'current' => array_map('intval', $current_ids),
        'past'    => array_map('intval', $past_ids),
    ]);
}

// ─── Chapter Credits ──────────────────────────────────────────────────────────

/**
 * Per-chapter member credits (who did what for this specific chapter).
 *
 * _epix_chapter_credits = [
 *   ['member_id' => 10, 'roles' => ['translator']],
 *   ['member_id' => 15, 'roles' => ['cleaner', 'typesetter']],
 * ]
 */
function epix_get_chapter_credits(int $chapter_id): array {
    $credits = get_post_meta($chapter_id, '_epix_chapter_credits', true);
    if (!is_array($credits)) return [];

    $result = [];
    $roles  = epix_get_scan_member_roles();

    foreach ($credits as $c) {
        $member = get_userdata((int)($c['member_id'] ?? 0));
        if (!$member) continue;
        $result[] = [
            'user'        => $member,
            'roles'       => (array)($c['roles'] ?? []),
            'role_labels' => array_map(fn($r) => $roles[$r] ?? $r, (array)($c['roles'] ?? [])),
        ];
    }
    return $result;
}

function epix_save_chapter_credits(int $chapter_id, array $credits): void {
    $allowed = array_keys(epix_get_scan_member_roles());
    $clean   = [];

    foreach ($credits as $c) {
        $mid   = (int)($c['member_id'] ?? 0);
        $roles = array_intersect((array)($c['roles'] ?? []), $allowed);
        if ($mid > 0) {
            $clean[] = ['member_id' => $mid, 'roles' => array_values($roles)];
        }
    }

    update_post_meta($chapter_id, '_epix_chapter_credits', $clean);
}