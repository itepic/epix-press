<?php
/**
 * EpixReader Dashboard — Bootstrap Entry
 */

defined('ABSPATH') || exit;

/**
 * 🧠 Get context from router
 */
$ctx = $GLOBALS['epix_dash'] ?? [
    'section' => 'overview',
    'action'  => 'list',
    'id'      => 0,
];

$section = sanitize_key($ctx['section'] ?? 'overview');
$action  = sanitize_key($ctx['action']  ?? 'list');
$post_id = absint($ctx['id'] ?? 0);

/**
 * 🔐 Extra safety (optional but recommended)
 */
$allowed_actions = ['list', 'add', 'edit', 'view'];

if (!in_array($action, $allowed_actions, true)) {
    $action = 'list';
}

/**
 * 🧩 Hook before render (extensible)
 */
do_action('epix_dashboard_before_render', $section, $action, $post_id);

/**
 * 📦 Load layout
 */
$layout = EPIX_DIR . '/dashboard/layout.php';

if (file_exists($layout)) {
    require $layout;
} else {
    wp_die('Dashboard layout not found.');
}