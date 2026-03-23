<?php
/**
 * EpixReader Dashboard API
 * Full AJAX CRUD handler aligned with theme's Inc/ architecture.
 */

defined('ABSPATH') || exit;

final class Epix_Dashboard_API
{

    public static function init(): void
    {
        add_action('wp_ajax_epix_dash_save_settings', [self::class, 'save_settings']);
        add_action('wp_ajax_epix_dash_purge_cache', [self::class, 'purge_cache']);
        add_action('wp_ajax_epix_dash_rebuild_latest', [self::class, 'rebuild_latest']);
        add_action('wp_ajax_epix_dash_seed_data', [self::class, 'seed_data']);
        add_action('wp_ajax_epix_dash_delete_post', [self::class, 'delete_post']);
        add_action('wp_ajax_epix_dash_save_series', [self::class, 'save_series']);
        add_action('wp_ajax_epix_dash_save_chapter', [self::class, 'save_chapter']);
        add_action('wp_ajax_epix_dash_save_scan', [self::class, 'save_scan']);
        add_action('wp_ajax_epix_dash_delete_user', [self::class, 'delete_user']);
        add_action('wp_ajax_epix_dash_search_creators', [self::class, 'search_creators']);
        add_action('wp_ajax_epix_dash_search_users', [self::class, 'search_users']);
        add_action('wp_ajax_epix_dash_get_media', [self::class, 'get_media_library']);
    }

    /**
     * 🖼️ Fetch media library for the custom picker
     */
    public static function get_media_library()
    {
        check_ajax_referer('epix_dash_nonce', 'nonce');

        $search = sanitize_text_field($_POST['search'] ?? '');
        $page = absint($_POST['page'] ?? 1);
        $per_page = 30;

        $args = [
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'post_status' => 'inherit',
            'posts_per_page' => $per_page,
            'paged' => $page,
            's' => $search,
            'orderby' => 'date',
            'order' => 'DESC',
        ];

        $query = new \WP_Query($args);
        $items = [];

        foreach ($query->posts as $post) {
            $items[] = [
                'id' => $post->ID,
                'url' => wp_get_attachment_image_url($post->ID, 'medium'),
            ];
        }

        wp_send_json_success([
            'items' => $items,
            'more' => $page < $query->max_num_pages,
        ]);
    }

    // ── Auth helper ──────────────────────────────────────────────────────────

    private static function auth(string $cap = 'edit_posts'): void
    {
        check_ajax_referer('epix_dash_nonce', 'nonce');
        if (!current_user_can($cap)) {
            wp_send_json_error('Unauthorized', 403);
        }
    }

    // ── Settings ─────────────────────────────────────────────────────────────

    /**
     * ⚙️ Save dashboard settings with proper sanitization
     */
    public static function save_settings(): void
    {
        self::auth('manage_options');

        $input = $_POST['settings'] ?? [];
        $current = get_option('epix_settings', []);

        $html_keys = [
            'script_header',
            'script_footer',
            'ad_below_menu',
            'ad_above_popular',
            'ad_above_latest',
            'ad_reader_top',
            'ad_reader_bottom',
            'ad_series_info',
            'ad_series_chapters',
            'ad_float_bottom',
            'ad_float_left',
            'ad_float_right',
            'home_shortcode_area',
            'footer_text'
        ];

        $toggles = [
            'breadcrumb',
            'content_warning',
            'photon_covers',
            'photon_reader',
            'blogspot_cdn',
            'cache_enabled',
            'autosearch',
            'autosearch_alt_title',
            'autosearch_content',
            'gallery_series',
            'first_new_chapter',
            'search_chapter',
            'related_series',
            'related_chapter',
            'social_chapter',
            'social_series',
            'weekly_trending',
            'home_recommend',
            'blog_home',
            'blog_featured',
            'lazy_load',
            'progress_bar',
            'rtl_mode',
            'show_views_column'
        ];

        $clean = $current;

        foreach ($input as $key => $value) {
            if (in_array($key, $html_keys)) {
                $clean[$key] = wp_kses_post(wp_unslash($value));
            } else {
                $clean[$key] = sanitize_text_field(wp_unslash($value));
            }
        }

        foreach ($toggles as $key) {
            $clean[$key] = !empty($input[$key]) ? '1' : '0';
        }

        update_option('epix_settings', $clean);
        wp_send_json_success('Settings saved successfully!');
    }

    /**
     * ⚡ Tools: Purge Cache
     */
    public static function purge_cache(): void
    {
        self::auth('manage_options');
        if (class_exists('EpixCache')) {
            EpixCache::flush();
            wp_send_json_success('All cache purged.');
        } else {
            wp_send_json_error('Cache class not found.');
        }
    }

    /**
     * 🔄 Tools: Rebuild Latest Chapters
     */
    public static function rebuild_latest(): void
    {
        self::auth('manage_options');
        $series_ids = get_posts(['post_type' => 'series', 'posts_per_page' => -1, 'fields' => 'ids', 'post_status' => 'publish']);
        $count = 0;
        foreach ($series_ids as $id) {
            if (function_exists('epix_update_latest_chapters')) {
                epix_update_latest_chapters((int) $id);
            }
            $count++;
        }
        wp_send_json_success("Updated $count series.");
    }

    /**
     * 🌱 Tools: Seed Data
     */
    public static function seed_data(): void
    {
        self::auth('manage_options');

        $data = [
            'epix_types' => [
                'Manga',
                'Manhwa',
                'Manhua',
                'Comic',
                'Novel',
                'Webtoon'
            ],
            'epix_status' => [
                'Ongoing',
                'Completed',
                'Hiatus',
                'Dropped',
                'Coming Soon',
                'Special Status'
            ],
            'epix_collection' => [
                'Action Heroes',
                'Top Picks',
                'Classic Works',
                'Hidden Gems',
                'Reader Favorites'
            ],
            'epix_genres' => [
                'Action',
                'Adventure',
                'Comedy',
                'Drama',
                'Fantasy',
                'Horror',
                'Mystery',
                'Romance',
                'Sci-Fi',
                'Thriller'
            ]
        ];

        $total = 0;
        foreach ($data as $tax => $terms) {
            foreach ($terms as $term) {
                if (!term_exists($term, $tax)) {
                    wp_insert_term($term, $tax);
                    $total++;
                }
            }
        }
        wp_send_json_success("Created $total new terms.");
    }

    // ── Delete Post ──────────────────────────────────────────────────────────

    public static function delete_post(): void
    {
        self::auth('edit_posts');

        $post_id = absint($_POST['post_id'] ?? 0);
        if (!$post_id)
            wp_send_json_error('Invalid ID');

        $post = get_post($post_id);
        if (!$post)
            wp_send_json_error('Post not found');

        // Extra check: only allow deleting our own post types
        $allowed_types = ['series', 'chapter', 'epix_scan', 'epix_author', 'epix_artist', 'epix_studio', 'epix_publisher', 'epix_translator'];
        if (!in_array($post->post_type, $allowed_types, true)) {
            wp_send_json_error('Post type not allowed');
        }

        wp_delete_post($post_id, true)
            ? wp_send_json_success('Deleted.')
            : wp_send_json_error('Failed to delete.');
    }

    // ── Save Series ──────────────────────────────────────────────────────────

    public static function save_series(): void
    {
        self::auth('edit_posts');

        $post_id = absint($_POST['post_id'] ?? 0);
        $title = sanitize_text_field($_POST['title'] ?? '');
        $content = wp_kses_post(wp_unslash($_POST['content'] ?? ''));

        if (empty($title)) {
            wp_send_json_error('Title is required.');
        }

        $post_data = [
            'post_title' => $title,
            'post_content' => $content,
            'post_type' => 'series',
            'post_status' => 'publish',
        ];

        if ($post_id) {
            $post_data['ID'] = $post_id;
            $result = wp_update_post($post_data, true);
        } else {
            $result = wp_insert_post($post_data, true);
        }

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        // ── Scalar meta ──────────────────────────────────────────────────────
        $meta_map = [
            '_epix_year' => sanitize_text_field($_POST['year'] ?? ''),
            '_epix_score' => sanitize_text_field($_POST['score'] ?? ''),
            '_epix_serialization' => sanitize_text_field($_POST['serialization'] ?? ''),
            '_epix_mu_id' => sanitize_text_field($_POST['mu_id'] ?? ''),
            '_epix_is_hot' => !empty($_POST['is_hot']) ? '1' : '0',
            '_epix_is_project' => !empty($_POST['is_project']) ? '1' : '0',
            '_epix_is_nsfw' => !empty($_POST['is_nsfw']) ? '1' : '0',
            '_epix_is_licensed' => !empty($_POST['is_licensed']) ? '1' : '0',
        ];

        foreach ($meta_map as $key => $val) {
            update_post_meta($result, $key, $val);
        }

        // ── Featured Image ──────────────────────────────────────────────────
        $thumb_id = absint($_POST['featured_image_id'] ?? 0);
        if ($thumb_id) {
            set_post_thumbnail($result, $thumb_id);
        } else {
            delete_post_thumbnail($result);
        }

        // ── Background Cover ────────────────────────────────────────────────
        $cover_id = absint($_POST['cover_image_id'] ?? 0);
        update_post_meta($result, '_epix_series_cover_id', $cover_id);

        // ── Gallery ─────────────────────────────────────────────────────────
        $gallery_ids = isset($_POST['gallery_ids']) ? array_map('absint', (array) $_POST['gallery_ids']) : [];
        update_post_meta($result, '_epix_series_gallery', $gallery_ids);

        // ── Creators ─────────────────────────────────────────────────────────
        $creator_mapping = [
            'authors' => 'author',
            'artists' => 'artist',
            'studios' => 'studio',
        ];
        $all_creators = [];
        foreach ($creator_mapping as $post_key => $role) {
            $ids = isset($_POST[$post_key]) ? array_map('absint', (array) $_POST[$post_key]) : [];
            // Save separate keys for dashboard UI efficiency
            update_post_meta($result, '_epix_series_' . $post_key, $ids);
            // Save combined key for theme compatibility
            foreach ($ids as $id) {
                $all_creators[] = ['id' => $id, 'role' => $role, 'note' => ''];
            }
        }
        update_post_meta($result, '_epix_series_creators', $all_creators);
        
        // ── Scanlation Teams ────────────────────────────────────────────────
        $current_teams = isset($_POST['current_teams']) ? array_map('absint', (array)$_POST['current_teams']) : [];
        $past_teams    = isset($_POST['past_teams'])    ? array_map('absint', (array)$_POST['past_teams'])    : [];
        
        update_post_meta($result, '_epix_series_current_teams', $current_teams);
        update_post_meta($result, '_epix_series_past_teams',    $past_teams);
        
        $all_scans = [];
        foreach ($current_teams as $id) { $all_scans[] = ['id' => $id, 'type' => 'current']; }
        foreach ($past_teams as $id)    { $all_scans[] = ['id' => $id, 'type' => 'past']; }
        
        update_post_meta($result, '_epix_series_scans', $all_scans);

        // ── Alternative titles ───────────────────────────────────────────────
        if (isset($_POST['_epix_alternative_titles']) && is_array($_POST['_epix_alternative_titles'])) {
            $alt_titles = [];
            foreach ($_POST['_epix_alternative_titles'] as $at) {
                $t = sanitize_text_field($at['title'] ?? '');
                $l = sanitize_text_field($at['lang'] ?? '');
                if ($t)
                    $alt_titles[] = ['title' => $t, 'lang' => $l];
            }
            update_post_meta($result, '_epix_alternative_titles', $alt_titles);
        }

        // ── Taxonomies ───────────────────────────────────────────────────────
        if (!empty($_POST['status'])) {
            wp_set_object_terms($result, sanitize_text_field($_POST['status']), 'epix_status');
        }
        if (!empty($_POST['type'])) {
            wp_set_object_terms($result, absint($_POST['type']), 'epix_types');
        }
        if (!empty($_POST['genres'])) {
            wp_set_object_terms($result, array_map('absint', (array) $_POST['genres']), 'epix_genres');
        } else {
            wp_set_object_terms($result, [], 'epix_genres');
        }
        if (isset($_POST['genres']) && is_array($_POST['genres'])) {
            wp_set_object_terms($result, array_map('sanitize_text_field', $_POST['genres']), 'epix_genres');
        }

        wp_send_json_success(['message' => 'Series saved.', 'post_id' => $result]);
    }

    // ── Save Chapter ─────────────────────────────────────────────────────────

    public static function save_chapter(): void
    {
        self::auth('edit_posts');

        $post_id = absint($_POST['post_id'] ?? 0);
        $series_id = absint($_POST['series_id'] ?? 0);
        $ch_num = sanitize_text_field($_POST['chapter_num'] ?? '');
        $ch_title = sanitize_text_field($_POST['chapter_title'] ?? '');
        $ch_vol = sanitize_text_field($_POST['chapter_volume'] ?? '');
        $ch_season = sanitize_text_field($_POST['chapter_season'] ?? '');
        $dl_link = esc_url_raw($_POST['download_link'] ?? '');
        $img_mode = sanitize_key($_POST['img_mode'] ?? 'meta');
        $cdn_mode = sanitize_key($_POST['cdn_mode'] ?? 'default');

        if (!$series_id || empty($ch_num)) {
            wp_send_json_error('Series and Chapter Number are required.');
        }

        // Build post title following WordPress Admin convention
        $post_title = 'Chapter ' . $ch_num . ($ch_title ? ': ' . $ch_title : '');

        $post_data = [
            'post_title' => $post_title,
            'post_type' => 'chapter',
            'post_status' => 'publish',
        ];

        if ($post_id) {
            $post_data['ID'] = $post_id;
            $result = wp_update_post($post_data, true);
        } else {
            $result = wp_insert_post($post_data, true);
        }

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        // ── Aligned with inc/meta/chapter-meta.php scalars ──────────────────
        update_post_meta($result, '_epix_series_id', $series_id);
        update_post_meta($result, '_epix_chapter_number', $ch_num);
        update_post_meta($result, '_epix_chapter_title', $ch_title);
        update_post_meta($result, '_epix_chapter_volume', $ch_vol);
        update_post_meta($result, '_epix_chapter_season', $ch_season);
        update_post_meta($result, '_epix_download_link', $dl_link);
        update_post_meta($result, '_epix_image_mode', $img_mode);
        update_post_meta($result, '_epix_cdn_mode', $cdn_mode);

        // ── Image URLs ───────────────────────────────────────────────────────
        if (isset($_POST['img_urls'])) {
            $raw = wp_unslash($_POST['img_urls']);
            $lines = explode("\n", $raw);
            $clean = implode("\n", array_map('esc_url_raw', array_filter(array_map('trim', $lines))));
            update_post_meta($result, '_epix_image_urls', $clean);
        }

        // ── Chapter Scans ────────────────────────────────────────────────────
        if (isset($_POST['_epix_chapter_scans']) && is_array($_POST['_epix_chapter_scans'])) {
            $current = array_map('intval', (array) ($_POST['_epix_chapter_scans']['current'] ?? []));
            $past = array_map('intval', (array) ($_POST['_epix_chapter_scans']['past'] ?? []));
            epix_save_chapter_scans($result, $current, $past);
        }

        // ── Chapter Credits ──────────────────────────────────────────────────
        if (isset($_POST['_epix_chapter_credits']) && is_array($_POST['_epix_chapter_credits'])) {
            epix_save_chapter_credits($result, array_values($_POST['_epix_chapter_credits']));
        }

        // ── Update series latest chapter cache & modified date ───────────────
        epix_update_latest_chapters($series_id);
        epix_update_series_modified_date($series_id);

        // Set category pairing (from hooks.php: auto-link chapter to manga via category)
        $series_post = get_post($series_id);
        if ($series_post) {
            $cat = get_category_by_slug($series_post->post_name);
            if (!$cat) {
                $cat_id = wp_insert_category([
                    'cat_name' => $series_post->post_title,
                    'category_nicename' => $series_post->post_name,
                ]);
            } else {
                $cat_id = $cat->term_id;
            }
            if (!is_wp_error($cat_id)) {
                wp_set_post_categories($result, [(int) $cat_id], true);
            }
        }

        wp_send_json_success(['message' => 'Chapter saved.', 'post_id' => $result]);
    }

    // ── Delete User ──────────────────────────────────────────────────────────

    public static function delete_user(): void
    {
        self::auth('manage_options');

        $user_id = absint($_POST['user_id'] ?? 0);
        if (!$user_id || $user_id === get_current_user_id()) {
            wp_send_json_error('Invalid User ID.');
        }

        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($user_id)
            ? wp_send_json_success('Member removed.')
            : wp_send_json_error('Failed to remove member.');
    }

    // ── Search Creators ──────────────────────────────────────────────────────

    public static function search_creators(): void
    {
        self::auth('edit_posts');

        $q = sanitize_text_field($_POST['q'] ?? '');
        $type = sanitize_key($_POST['type'] ?? 'epix_author');

        $posts = get_posts([
            's' => $q,
            'post_type' => $type,
            'posts_per_page' => 20,
            'post_status' => 'publish',
        ]);

        $results = [];
        foreach ($posts as $p) {
            $results[] = [
                'id' => $p->ID,
                'text' => $p->post_title,
            ];
        }

        wp_send_json_success($results);
    }

    /**
     * 👥 Save Scan Team
     */
    public static function save_scan(): void
    {
        self::auth('edit_posts');

        $post_id = absint($_POST['post_id'] ?? 0);
        $title   = sanitize_text_field($_POST['title'] ?? '');
        $content = wp_kses_post(wp_unslash($_POST['content'] ?? ''));

        if (empty($title)) {
            wp_send_json_error('Team Name is required.');
        }

        $post_data = [
            'post_title'   => $title,
            'post_content' => $content,
            'post_type'    => 'epix_scan',
            'post_status'  => 'publish',
        ];

        if ($post_id) {
            $post_data['ID'] = $post_id;
            $result = wp_update_post($post_data, true);
        } else {
            $result = wp_insert_post($post_data, true);
        }

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        // Branding
        $logo_id  = absint($_POST['logo_id'] ?? 0);
        $cover_id = absint($_POST['cover_id'] ?? 0);
        if ($logo_id) set_post_thumbnail($result, $logo_id);
        else delete_post_thumbnail($result);
        update_post_meta($result, '_epix_scan_cover_id', $cover_id);

        // Metadata
        $meta_fields = [
            '_epix_scan_website' => sanitize_text_field($_POST['website'] ?? ''),
            '_epix_scan_discord' => sanitize_text_field($_POST['discord'] ?? ''),
            '_epix_scan_twitter' => sanitize_text_field($_POST['twitter'] ?? ''),
            '_epix_scan_status'  => sanitize_text_field($_POST['status'] ?? 'active'),
            '_epix_scan_founded' => sanitize_text_field($_POST['founded'] ?? ''),
        ];
        foreach ($meta_fields as $key => $val) {
            update_post_meta($result, $key, $val);
        }

        // Members
        if (isset($_POST['members']) && is_array($_POST['members'])) {
            // Use existing theme helper for consistency
            if (function_exists('epix_save_scan_members')) {
                epix_save_scan_members($result, array_values($_POST['members']));
            }
        } else {
            delete_post_meta($result, '_epix_scan_members');
        }

        wp_send_json_success(['message' => 'Team saved.', 'post_id' => $result]);
    }

    /**
     * 🔍 Search Users for TomSelect
     */
    public static function search_users(): void
    {
        self::auth('edit_posts');

        $q = sanitize_text_field($_POST['q'] ?? '');
        
        $users = get_users([
            'search'         => '*' . $q . '*',
            'search_columns' => ['display_name', 'user_login', 'user_nicename'],
            'number'         => 20,
            'orderby'        => 'display_name',
            'order'          => 'ASC'
        ]);

        $results = [];
        foreach ($users as $u) {
            $results[] = [
                'id'   => $u->ID,
                'text' => $u->display_name . ' (@' . $u->user_login . ')'
            ];
        }

        wp_send_json_success($results);
    }
}

Epix_Dashboard_API::init();
