<?php
/**
 * EpixReader Dashboard Layout — Enhanced UI
 */

defined('ABSPATH') || exit;

$section = $section ?? 'overview';
$action  = $action  ?? 'list';
$post_id = $post_id ?? 0;

$user = wp_get_current_user();

$nav = [
    'overview'  => ['label' => 'Overview',   'icon' => 'layout-dashboard', 'cap' => 'edit_posts'],
    'series'    => ['label' => 'Series',     'icon' => 'book-open',        'cap' => 'edit_posts'],
    'chapters'  => ['label' => 'Chapters',   'icon' => 'layers',           'cap' => 'edit_posts'],
    'scans'     => ['label' => 'Scans',      'icon' => 'users',            'cap' => 'edit_posts'],
    'creators'  => ['label' => 'Creators',   'icon' => 'user-pen',         'cap' => 'edit_posts'],
    'settings'  => ['label' => 'Settings',   'icon' => 'settings-2',       'cap' => 'manage_options'],
];

function epix_dash_url(string $section, string $action = 'list', int $id = 0): string {
    $base = site_url('/dashboard/');
    if ($section === 'overview') return $base;
    if ($action === 'list')     return $base . $section . '/';
    if ($action === 'add')      return $base . $section . '/add';
    if ($action === 'edit')     return $base . $section . '/' . $id . '/edit';
    return $base . $section . '/';
}

function epix_dash_breadcrumbs(string $section, string $action, int $post_id, array $nav): array {
    $crumbs = [['label' => 'Dashboard', 'url' => site_url('/dashboard/')]];
    if ($section !== 'overview') {
        $crumbs[] = ['label' => $nav[$section]['label'] ?? $section, 'url' => epix_dash_url($section)];
    }
    if ($action === 'add')                    $crumbs[] = ['label' => 'Add New', 'url' => ''];
    elseif ($action === 'edit' && $post_id)   $crumbs[] = ['label' => 'Edit #' . $post_id, 'url' => ''];
    return $crumbs;
}

$breadcrumbs = epix_dash_breadcrumbs($section, $action, $post_id, $nav);
$page_title  = $nav[$section]['label'] ?? ucfirst($section);
if ($action === 'add')  $page_title .= ' — Add New';
if ($action === 'edit') $page_title .= ' — Edit';

$view_map = [
    'series'   => ['list' => 'series',   'add' => 'series-form',   'edit' => 'series-form'],
    'chapters' => ['list' => 'chapters', 'add' => 'chapters-form', 'edit' => 'chapters-form'],
    'scans'    => ['list' => 'scans',    'add' => 'scans-form',    'edit' => 'scans-form'],
    'creators' => ['list' => 'creators', 'add' => 'creators-form', 'edit' => 'creators-form'],
    'settings' => ['list' => 'settings', 'add' => 'settings',      'edit' => 'settings'],
    'overview' => ['list' => 'overview'],
];

$view_file_name = $view_map[$section][$action] ?? ($view_map[$section]['list'] ?? 'overview');
$view_path      = EPIX_DIR . '/dashboard/views/' . $view_file_name . '.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html($page_title); ?> — EpixReader</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script src="https://unpkg.com/franc@6/dist/franc.js"></script>
    <?php wp_head(); ?>
</head>
<body class="epix-dashboard">

<div id="epix-toast"></div>

<div class="epix-layout">

    <!-- ── Sidebar ── -->
    <aside id="epix-sidebar" class="epix-sidebar">
        <!-- Logo -->
        <div class="epix-sidebar__header">
            <div class="epix-sidebar__brand">
                <div class="epix-sidebar__logo">📖</div>
                <span class="epix-sidebar__name">EpixReader</span>
            </div>
            <button id="sidebar-close" class="epix-sidebar__close">
                <i data-lucide="x"></i>
            </button>
        </div>

        <!-- Nav -->
        <nav class="epix-sidebar__nav">
            <div class="epix-sidebar__group-label">Main</div>
            <?php foreach ($nav as $slug => $item):
                if (!current_user_can($item['cap'])) continue;
                $is_active = ($section === $slug);
            ?>
                <a href="<?php echo esc_url(epix_dash_url($slug)); ?>" class="epix-sidebar__item<?php echo $is_active ? ' is-active' : ''; ?>">
                    <i data-lucide="<?php echo esc_attr($item['icon']); ?>" class="epix-sidebar__icon"></i>
                    <span><?php echo esc_html($item['label']); ?></span>
                    <?php if ($is_active): ?>
                    <span class="active-dot"></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Bottom links -->
        <div class="epix-sidebar__footer">
            <a href="<?php echo esc_url(admin_url()); ?>" class="epix-sidebar__item" style="font-size:12px; opacity:0.6;">
                <i data-lucide="external-link" class="epix-sidebar__icon"></i> WP Admin
            </a>
            <a href="<?php echo esc_url(wp_logout_url(home_url())); ?>" class="epix-sidebar__item" style="font-size:12px; opacity:0.6;">
                <i data-lucide="log-out" class="epix-sidebar__icon"></i> Logout
            </a>
        </div>
    </aside>

    <!-- ── Overlay ── -->
    <div id="epix-overlay" class="epix-overlay"></div>

    <!-- ── Main ── -->
    <div id="epix-main" class="epix-main">

        <!-- Header -->
        <header id="epix-header" class="epix-header">
            <button id="sidebar-toggle" class="epix-sidebar__toggle">
                <i data-lucide="menu"></i>
            </button>

            <!-- Breadcrumb -->
            <nav class="epix-breadcrumb">
                <?php foreach ($breadcrumbs as $i => $crumb): ?>
                    <?php if ($i > 0): ?><span class="epix-breadcrumb__sep">/</span><?php endif; ?>
                    <?php if (!empty($crumb['url']) && $i < count($breadcrumbs) - 1): ?>
                        <a class="epix-breadcrumb__link" href="<?php echo esc_url($crumb['url']); ?>">
                            <?php echo esc_html($crumb['label']); ?>
                        </a>
                    <?php else: ?>
                        <span class="epix-breadcrumb__current"><?php echo esc_html($crumb['label']); ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <!-- Actions -->
            <div class="epix-header__actions">
                <?php if (current_user_can('edit_posts')): ?>
                <a href="<?php echo esc_url(epix_dash_url('series', 'add')); ?>" class="epix-btn epix-btn--primary" style="height:36px; padding:0 12px; font-size:12px;">
                    <i data-lucide="book-plus" style="width:14px; height:14px;"></i>
                    <span>New Series</span>
                </a>
                <a href="<?php echo esc_url(epix_dash_url('chapters', 'add')); ?>" class="epix-btn epix-btn--accent" style="height:36px; padding:0 12px; font-size:12px;">
                    <i data-lucide="plus" style="width:14px; height:14px;"></i>
                    <span>New Chapter</span>
                </a>
                <?php endif; ?>

                <!-- User -->
                <div class="epix-user-chip">
                    <span class="epix-user-chip__name"><?php echo esc_html($user->display_name); ?></span>
                    <div class="epix-avatar" style="width:28px; height:28px;">
                        <?php echo get_avatar($user->ID, 28, '', '', ['class' => 'epix-avatar']); ?>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="epix-content">
            <?php
            if (file_exists($view_path)) {
                include $view_path;
            } else { ?>
                <div class="construction-wrap anim-in epix-card" style="border-style:dashed;">
                    <div class="construction-icon">
                        <i data-lucide="construction" style="width:28px;height:28px;"></i>
                    </div>
                    <h2 style="font-size:22px; font-weight:800; color:#fff; margin-bottom:8px;">Section Under Construction</h2>
                    <p style="color:var(--c-muted); font-size:14px; max-width:340px; line-height:1.6; margin-bottom:24px;">We're working hard to bring you this section. Check back soon!</p>
                    <a href="<?php echo site_url('/dashboard/'); ?>" class="btn-primary">Back to Dashboard</a>
                </div>
            <?php } ?>
        </main>
    </div>
</div>

<script>
lucide.createIcons();

const sidebar = document.getElementById('epix-sidebar');
const overlay = document.getElementById('epix-overlay');
const toggle  = document.getElementById('sidebar-toggle');
const closeBtn = document.getElementById('sidebar-close');

function openSidebar() {
    sidebar.classList.add('is-open');
    overlay.classList.add('is-open');
}
function closeSidebar() {
    sidebar.classList.remove('is-open');
    overlay.classList.remove('is-open');
}

toggle?.addEventListener('click', openSidebar);
closeBtn?.addEventListener('click', closeSidebar);
overlay?.addEventListener('click', closeSidebar);

// Show mobile controls on small screens
if (window.innerWidth < 1024) {
    toggle && (toggle.style.display = 'flex');
    closeBtn && (closeBtn.style.display = 'flex');
}

// Toast helper — available globally
window.epixToast = function(msg, type = 'success') {
    const t = document.getElementById('epix-toast');
    t.className = 'show ' + type;
    t.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle-2' : 'alert-circle'}" style="width:16px;height:16px;"></i> ${msg}`;
    lucide.createIcons();
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 4000);
};

    window.epixDash = {
        ajaxUrl:   '<?php echo esc_js(admin_url('admin-ajax.php')); ?>',
        restUrl:   '<?php echo esc_js(get_rest_url()); ?>',
        restNonce: '<?php echo esc_js(wp_create_nonce('wp_rest')); ?>',
        nonce:     '<?php echo esc_js(wp_create_nonce('epix_dash_nonce')); ?>',
        pushUrl:   '<?php echo esc_js(site_url('/dashboard/')); ?>',
        section:   '<?php echo esc_js($section); ?>',
        action:    '<?php echo esc_js($action); ?>',
        postId:    <?php echo (int)$post_id; ?>,
    };
</script>
<?php wp_footer(); ?>
</body>
</html>