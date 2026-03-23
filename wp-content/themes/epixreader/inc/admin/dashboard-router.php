<?php
/**
 * EpixReader Dashboard Router (Improved)
 */

defined('ABSPATH') || exit;

final class Epix_Dashboard_Router {

    /**
     * Registered sections and capabilities
     */
    const SECTIONS = [
        'overview' => 'edit_posts',
        'series'   => 'edit_posts',
        'chapters' => 'edit_posts',
        'scans'    => 'edit_posts',
        'creators' => 'edit_posts',
        'settings' => 'manage_options',
    ];

    /**
     * Allowed actions
     */
    const ACTIONS = ['list', 'add', 'edit', 'view'];

    /**
     * Boot
     */
    public static function init(): void {
        add_action('init',            [self::class, 'add_rewrite_rules']);
        add_filter('query_vars',      [self::class, 'add_query_vars']);
        add_action('template_include',[self::class, 'load_template']);
    }

    /**
     * Rewrite rules
     */
    public static function add_rewrite_rules(): void {

        add_rewrite_rule(
            '^dashboard/([a-z_]+)/(\d+)/(edit|view)/?$',
            'index.php?epix_dash=1&epix_dash_section=$matches[1]&epix_dash_id=$matches[2]&epix_dash_action=$matches[3]',
            'top'
        );

        add_rewrite_rule(
            '^dashboard/([a-z_]+)/add/?$',
            'index.php?epix_dash=1&epix_dash_section=$matches[1]&epix_dash_action=add',
            'top'
        );

        add_rewrite_rule(
            '^dashboard/([a-z_]+)/?$',
            'index.php?epix_dash=1&epix_dash_section=$matches[1]&epix_dash_action=list',
            'top'
        );

        add_rewrite_rule(
            '^dashboard/?$',
            'index.php?epix_dash=1&epix_dash_section=overview&epix_dash_action=list',
            'top'
        );
    }

    /**
     * Query vars
     */
    public static function add_query_vars(array $vars): array {
        return array_merge($vars, [
            'epix_dash',
            'epix_dash_section',
            'epix_dash_id',
            'epix_dash_action',
        ]);
    }

    /**
     * Template loader
     */
    public static function load_template(string $template): string {

        if (!get_query_var('epix_dash')) {
            return $template;
        }

        // 🔐 Auth
        if (!is_user_logged_in()) {
            wp_redirect(wp_login_url(home_url('/dashboard/')));
            exit;
        }

        $section = sanitize_key(get_query_var('epix_dash_section') ?: 'overview');
        $action  = sanitize_key(get_query_var('epix_dash_action')  ?: 'list');
        $post_id = absint(get_query_var('epix_dash_id'));

        // ✅ Validate section
        if (!array_key_exists($section, self::SECTIONS)) {
            $section = 'overview';
            $action  = 'list';
        }

        // ✅ Validate action
        if (!in_array($action, self::ACTIONS, true)) {
            $action = 'list';
        }

        // 🔐 Capability
        $required_cap = self::SECTIONS[$section];

        if (!current_user_can($required_cap)) {
            wp_die(__('You do not have permission to access this page.', 'epixreader'));
        }

        // 🔍 Validate entity (extensible)
        if (in_array($action, ['edit', 'view'], true) && $post_id) {

            $is_valid = apply_filters('epix_validate_entity', true, $post_id, $section);

            // default fallback (WP posts)
            if ($is_valid === true) {
                $post = get_post($post_id);
                if (!$post || $post->post_status === 'trash') {
                    $is_valid = false;
                }
            }

            if (!$is_valid) {
                wp_redirect(site_url('/dashboard/' . $section));
                exit;
            }
        }

        // 🧠 Global context بدل define
        $GLOBALS['epix_dash'] = [
            'section' => $section,
            'action'  => $action,
            'id'      => $post_id,
        ];

        // 🧩 Middleware hook
        do_action('epix_dashboard_before_load', $section, $action, $post_id);

        // 📦 Load dashboard entry
        $index = EPIX_DIR . '/dashboard/index.php';

        if (file_exists($index)) {
            return $index;
        }

        return $template;
    }
}

Epix_Dashboard_Router::init();