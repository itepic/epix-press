<?php
/**
 * EpixReader - Theme Hooks
 */

defined('ABSPATH') || exit('!');

/**
 * Filter search to include creator aliases and alternative series titles.
 */
add_filter('posts_clauses', function ($clauses, $query) {
    global $wpdb;

    if (!is_admin() && $query->is_main_query() && $query->is_search()) {
        $s = $query->get('s');
        if (empty($s))
            return $clauses;

        // Join postmeta for aliases and alt titles
        $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS epix_pm ON ({$wpdb->posts}.ID = epix_pm.post_id)";

        $search_term = '%' . $wpdb->esc_like($s) . '%';

        // Add to where clause
        $clauses['where'] .= $wpdb->prepare(
            " OR (epix_pm.meta_key IN ('_epix_creator_aliases', '_epix_alternative_titles') AND epix_pm.meta_value LIKE %s)",
            $search_term
        );

        // Group by ID to prevent duplicates
        $clauses['groupby'] = "{$wpdb->posts}.ID";
    }
    return $clauses;
}, 10, 2);



// ─── AJAX: Live Search ────────────────────────────────────────────────────────

add_action('wp_ajax_epix_live_search', 'epix_ajax_live_search');
add_action('wp_ajax_nopriv_epix_live_search', 'epix_ajax_live_search');

function epix_ajax_live_search(): void
{
    $s = sanitize_text_field(wp_unslash($_POST['q'] ?? ''));
    $limit = min(10, absint($_POST['limit'] ?? 10));

    if (strlen($s) < 2) {
        wp_send_json_success([]);
    }

    $posts = get_posts([
        's' => $s,
        'post_type' => 'manga',
        'posts_per_page' => $limit,
        'post_status' => 'publish',
        'suppress_filters' => false,
    ]);

    $data = array_map(function ($p) {
        $cached = EpixCache::get('search_item_' . $p->ID);
        if ($cached)
            return $cached;

        $item = [
            'id' => $p->ID,
            'title' => $p->post_title,
            'type' => get_post_meta($p->ID, '_epix_type', true),
            'status' => get_post_meta($p->ID, '_epix_status', true),
            'cover' => get_the_post_thumbnail_url($p->ID, 'epix-cover-sm') ?: '',
            'url' => get_permalink($p->ID),
            'latest' => epix_get_latest_chapters($p->ID, 1)[0]['number'] ?? '',
            'genres' => strip_tags(get_the_term_list($p->ID, 'epix_genres', '', ', ', '')),
        ];

        EpixCache::set('search_item_' . $p->ID, $item, 86400);
        return $item;
    }, $posts);

    wp_send_json_success($data);
}

// ─── AJAX: Get Chapters (dropdown) ───────────────────────────────────────────

add_action('wp_ajax_epix_get_chapters', 'epix_ajax_get_chapters');
add_action('wp_ajax_nopriv_epix_get_chapters', 'epix_ajax_get_chapters');

function epix_ajax_get_chapters(): void
{
    $manga_id = (int) (sanitize_text_field($_POST['manga_id'] ?? 0));
    if (!$manga_id)
        wp_die();

    $chapters = epix_get_series_chapters($manga_id);
    $html = '';
    foreach ($chapters as $ch) {
        $num = get_post_meta($ch->ID, '_epix_chapter_number', true);
        $title = get_post_meta($ch->ID, '_epix_chapter_title', true);
        $url = get_permalink($ch->ID);
        $label = 'Ch. ' . $num . ($title ? ' - ' . $title : '');
        $html .= '<option value="' . esc_url($url) . '">' . esc_html($label) . '</option>';
    }
    echo $html;
    wp_die();
}

// ─── AJAX: Track Views ────────────────────────────────────────────────────────

add_action('wp_ajax_epix_track_view', 'epix_ajax_track_view');
add_action('wp_ajax_nopriv_epix_track_view', 'epix_ajax_track_view');

function epix_ajax_track_view(): void
{
    $post_id = (int) (sanitize_text_field($_POST['post_id'] ?? 0));
    if (!$post_id)
        wp_die('0');

    epix_increment_views($post_id);
    wp_die('1');
}

// ─── AJAX: Bookmark ───────────────────────────────────────────────────────────

add_action('wp_ajax_epix_bookmark_push', 'epix_ajax_bookmark_push');
add_action('wp_ajax_nopriv_epix_bookmark_push', 'epix_ajax_bookmark_push');

function epix_ajax_bookmark_push(): void
{
    $id = (int) (sanitize_text_field($_POST['id'] ?? 0));
    if (!$id) {
        wp_send_json_error('Invalid ID');
    }

    $count = (int) get_post_meta($id, '_epix_bookmark_count', true) + 1;
    if ($count > 2000000000)
        $count = 2000000000;
    update_post_meta($id, '_epix_bookmark_count', $count);
    wp_send_json_success(['count' => $count]);
}

add_action('wp_ajax_epix_bookmark_remove', 'epix_ajax_bookmark_remove');
add_action('wp_ajax_nopriv_epix_bookmark_remove', 'epix_ajax_bookmark_remove');

function epix_ajax_bookmark_remove(): void
{
    $id = (int) (sanitize_text_field($_POST['id'] ?? 0));
    if (!$id) {
        wp_send_json_error('Invalid ID');
    }

    $count = max(0, (int) get_post_meta($id, '_epix_bookmark_count', true) - 1);
    update_post_meta($id, '_epix_bookmark_count', $count);
    wp_send_json_success(['count' => $count]);
}

// ─── Head & Footer ────────────────────────────────────────────────────────────

add_action('wp_head', function (): void {
    ?>
    <script>
        var epixConfig = {
            baseurl: "<?php echo esc_js(home_url('/')); ?>",
            ajaxurl: "<?php echo esc_js(admin_url('admin-ajax.php')); ?>",
            maxBookmarks: <?php echo (int) Epix::get('max_bookmarks', 50); ?>,
            maxHistory: 20,
            defaultTheme: "<?php echo esc_js(Epix::get('default_theme', 'darkmode')); ?>",
            logoDark: "<?php echo esc_js(Epix::get('logo_dark', '')); ?>",
            logoLight: "<?php echo esc_js(Epix::get('logo_light', '')); ?>",
        };
    </script>
    <?php
    // Custom header scripts
    $script_header = Epix::get('script_header');
    if (!empty($script_header)) {
        echo $script_header; // Sanitized on save
    }
}, 5);

add_action('wp_footer', function (): void {
    $script_footer = Epix::get('script_footer');
    if (!empty($script_footer)) {
        echo $script_footer;
    }
}, 99);

// ─── Chapter Save: Auto-link to manga via category ───────────────────────────

add_action('save_post_post', function (int $post_id): void {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id))
        return;

    $manga_id = (int) get_post_meta($post_id, '_epix_manga_id', true);
    if (!$manga_id)
        return;

    $manga = get_post($manga_id);
    if (!$manga)
        return;

    // Auto-assign WP category matching manga slug (for chapter lookup)
    $cat = get_category_by_slug($manga->post_name);
    if (!$cat) {
        $cat_id = wp_insert_category([
            'cat_name' => $manga->post_title,
            'category_nicename' => $manga->post_name,
        ]);
    } else {
        $cat_id = $cat->term_id;
    }

    if (!is_wp_error($cat_id)) {
        wp_set_post_categories($post_id, [$cat_id], true);
    }
}, 20);

// ─── ADMIN: Search Creators (AJAX) ──────────────────────────────────────────

add_action('wp_ajax_epix_search_creators', 'epix_ajax_search_creators');

function epix_ajax_search_creators(): void
{
    if (!current_user_can('edit_posts'))
        wp_die();

    $s = sanitize_text_field(wp_unslash($_GET['q'] ?? ''));

    $args = [
        'post_type' => ['epix_author', 'epix_artist', 'epix_studio'],
        'posts_per_page' => 20,
        's' => $s,
        'post_status' => 'publish',
        'suppress_filters' => false, // Important to allow search filters for aliases
    ];

    if (empty($s))
        unset($args['s']);

    $posts = get_posts($args);
    $results = [];

    foreach ($posts as $p) {
        $type_label = '';
        switch ($p->post_type) {
            case 'epix_author':
                $type_label = __('Author', 'epixreader');
                break;
            case 'epix_artist':
                $type_label = __('Artist', 'epixreader');
                break;
            case 'epix_studio':
                $type_label = __('Studio', 'epixreader');
                break;
        }

        $results[] = [
            'id' => $p->ID,
            'text' => $p->post_title . ' (' . $type_label . ')',
        ];
    }

    wp_send_json_success($results);
}

add_action('wp_ajax_epix_search_series', 'epix_ajax_search_series');

function epix_ajax_search_series(): void
{
    if (!current_user_can('edit_posts'))
        wp_die();

    $s = sanitize_text_field(wp_unslash($_GET['q'] ?? ''));

    $args = [
        'post_type' => 'series',
        'posts_per_page' => 20,
        's' => $s,
        'post_status' => 'publish',
        'suppress_filters' => false,
    ];

    if (empty($s))
        unset($args['s']);

    $posts = get_posts($args);
    $results = [];

    foreach ($posts as $p) {
        $results[] = [
            'id' => $p->ID,
            'text' => $p->post_title,
        ];
    }

    wp_send_json_success($results);
}

// ─── Custom Translation System ────────────────────────────────────────────────

add_filter('gettext', function ($translated_text, $text, $domain) {
    if ($domain === 'epixreader' || $domain === 'default') {
        return Epix::translate($text);
    }
    return $translated_text;
}, 20, 3);


// ─── Disable Block Editor ───────────────────────────────────────────────────
add_filter('use_block_editor_for_post', '__return_false');

// ─── Remove Unnecessary Head Elements ───────────────────────────────────────
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'rest_output_link_wp_head');

