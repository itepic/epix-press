<?php
/**
 * EpixReader - Admin Dashboard
 */

defined('ABSPATH') || exit('!');

add_action('admin_menu', 'epix_register_admin_menus', 0); // Priority 0 to ensure subpages are first

function epix_register_admin_menus(): void {
    // Main menu
    add_menu_page(
        'EpixReader',
        'EpixReader',
        'manage_options',
        'epix-dashboard',
        'epix_dashboard_page',
        'dashicons-book-alt',
        3
    );

    // Sub-pages - Dashboard must be first with same slug as parent
    add_submenu_page('epix-dashboard', __('Dashboard', 'epixreader'), __('Dashboard', 'epixreader'), 'manage_options', 'epix-dashboard', 'epix_dashboard_page');
    
    $subpages = [
        ['epix-settings',       'Settings',        'epix_settings_page',       'manage_options'],
        ['epix-ads',            'Ads & Scripts',   'epix_ads_page',            'manage_options'],
        ['epix-tools',          'Tools',           'epix_tools_page',          'manage_options'],
        ['epix-stats',          'Statistics',      'epix_stats_page',          'manage_options'],
    ];

    foreach ($subpages as [$slug, $title, $callback, $cap]) {
        add_submenu_page('epix-dashboard', $title, $title, $cap, $slug, $callback);
    }
}

// ─── Dashboard Page ───────────────────────────────────────────────────────────

function epix_dashboard_page(): void {
    // Quick stats
    $series_count    = wp_count_posts('series')->publish;
    $chapter_count   = wp_count_posts('chapter')->publish;
    $scan_count      = wp_count_posts('epix_scan')->publish;
    $user_count      = count_users();
    $author_count    = wp_count_posts('epix_author')->publish;
    $artist_count    = wp_count_posts('epix_artist')->publish;
    $studio_count    = wp_count_posts('epix_studio')->publish;
    $publisher_count = wp_count_posts('epix_publisher')->publish;
    $translator_count = wp_count_posts('epix_translator')->publish;

    // Recent series
    $recent_series = get_posts(['post_type' => 'series', 'posts_per_page' => 5, 'orderby' => 'modified', 'order' => 'DESC']);
    // Recent chapters
    $recent_chapters = get_posts(['post_type' => 'chapter', 'posts_per_page' => 8, 'orderby' => 'date', 'order' => 'DESC']);

    ?>
    <div class="wrap epix-admin-wrap">
        <div class="epix-admin-header">
            <div class="epix-logo">
                <span class="epix-logo-icon">📖</span>
                <div>
                    <h1><?php echo EPIX_NAME; ?></h1>
                    <span class="epix-version">v<?php echo EPIX_VERSION; ?></span>
                </div>
            </div>
            <div class="epix-header-actions">
                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=series')); ?>" class="epix-btn epix-btn--primary">
                    + <?php _e('Add Series', 'epixreader'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('post-new.php?post_type=chapter')); ?>" class="epix-btn epix-btn--secondary">
                    + <?php _e('Add Chapter', 'epixreader'); ?>
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="epix-stats-grid">
            <?php
            $stats = [
                ['icon' => '📚', 'count' => $series_count,   'label' => __('Series',   'epixreader'), 'url' => admin_url('edit.php?post_type=series')],
                ['icon' => '📄', 'count' => $chapter_count, 'label' => __('Chapters', 'epixreader'), 'url' => admin_url('edit.php?post_type=chapter')],
                ['icon' => '🎨', 'count' => $artist_count,  'label' => __('Artists',  'epixreader'), 'url' => admin_url('edit.php?post_type=epix_artist')],
                ['icon' => '✍️', 'count' => $author_count,  'label' => __('Authors',  'epixreader'), 'url' => admin_url('edit.php?post_type=epix_author')],
                ['icon' => '🏢', 'count' => $studio_count,  'label' => __('Studios',  'epixreader'), 'url' => admin_url('edit.php?post_type=epix_studio')],
                ['icon' => '📢', 'count' => $publisher_count, 'label' => __('Publishers','epixreader'), 'url' => admin_url('edit.php?post_type=epix_publisher')],
                ['icon' => '🌐', 'count' => $translator_count, 'label' => __('Translators','epixreader'), 'url' => admin_url('edit.php?post_type=epix_translator')],
                ['icon' => '👥', 'count' => $scan_count,    'label' => __('Teams',    'epixreader'), 'url' => admin_url('edit.php?post_type=epix_scan')],
            ];
            foreach ($stats as $s): ?>
                <a href="<?php echo esc_url($s['url']); ?>" class="epix-stat-card">
                    <div class="epix-stat-icon"><?php echo $s['icon']; ?></div>
                    <div class="epix-stat-count"><?php echo number_format($s['count']); ?></div>
                    <div class="epix-stat-label"><?php echo esc_html($s['label']); ?></div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="epix-dashboard-grid">

            <!-- Recent Series -->
            <div class="epix-panel">
                <div class="epix-panel-header">
                    <h2><?php _e('Recently Updated Series', 'epixreader'); ?></h2>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=series')); ?>"><?php _e('View All', 'epixreader'); ?></a>
                </div>
                <div class="epix-panel-body">
                    <?php if ($recent_series): ?>
                        <table class="epix-table">
                            <thead><tr>
                                <th><?php _e('Title', 'epixreader'); ?></th>
                                <th><?php _e('Status', 'epixreader'); ?></th>
                                <th><?php _e('Views', 'epixreader'); ?></th>
                                <th><?php _e('Modified', 'epixreader'); ?></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($recent_series as $m):
                                $status_terms = wp_get_object_terms($m->ID, 'epix_status');
                                $status       = !empty($status_terms) ? $status_terms[0]->name : '';
                                $views        = epix_get_views($m->ID);
                            ?>
                                <tr>
                                    <td><a href="<?php echo esc_url(get_edit_post_link($m->ID)); ?>"><?php echo esc_html($m->post_title); ?></a></td>
                                    <td><span class="epix-badge epix-badge--<?php echo esc_attr(strtolower($status)); ?>"><?php echo esc_html($status ?: '—'); ?></span></td>
                                    <td><?php echo number_format($views); ?></td>
                                    <td><?php echo esc_html(human_time_diff(strtotime($m->post_modified), time()) . ' ago'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="epix-empty"><?php _e('No series yet.', 'epixreader'); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Chapters -->
            <div class="epix-panel">
                <div class="epix-panel-header">
                    <h2><?php _e('Recent Chapters', 'epixreader'); ?></h2>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=chapter')); ?>"><?php _e('View All', 'epixreader'); ?></a>
                </div>
                <div class="epix-panel-body">
                    <?php if ($recent_chapters): ?>
                        <table class="epix-table">
                            <thead><tr>
                                <th><?php _e('Chapter', 'epixreader'); ?></th>
                                <th><?php _e('Series', 'epixreader'); ?></th>
                                <th><?php _e('Date', 'epixreader'); ?></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($recent_chapters as $ch):
                                $series_id     = get_post_meta($ch->ID, '_epix_manga_id',        true); // Use correct meta key
                                $ch_number    = get_post_meta($ch->ID, '_epix_chapter_number',  true);
                                $series_title  = $series_id ? get_the_title($series_id) : '—';
                            ?>
                                <tr>
                                    <td><a href="<?php echo esc_url(get_edit_post_link($ch->ID)); ?>"><?php echo esc_html($ch->post_title); ?></a>
                                    <?php if ($ch_number): ?><span class="epix-chapter-num">Ch.<?php echo esc_html($ch_number); ?></span><?php endif; ?>
                                    </td>
                                    <td><?php echo $series_id ? '<a href="' . esc_url(get_edit_post_link($series_id)) . '">' . esc_html($series_title) . '</a>' : '—'; ?></td>
                                    <td><?php echo esc_html(get_the_date('', $ch->ID)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="epix-empty"><?php _e('No chapters yet.', 'epixreader'); ?></p>
                    <?php endif; ?>
                </div>
            </div>

        </div><!-- .epix-dashboard-grid -->

        <!-- Quick Links -->
        <div class="epix-panel" style="margin-top:20px;">
            <div class="epix-panel-header"><h2><?php _e('Quick Links', 'epixreader'); ?></h2></div>
            <div class="epix-panel-body">
                <div class="epix-quick-links">
                    <?php
                    $links = [
                        [admin_url('edit.php?post_type=series'),   '📚', __('All Series',       'epixreader')],
                        [admin_url('post-new.php?post_type=series'),'➕', __('New Series',        'epixreader')],
                        [admin_url('edit.php?post_type=chapter'),  '📄', __('All Chapters',     'epixreader')],
                        [admin_url('post-new.php?post_type=chapter'),'➕', __('New Chapter',      'epixreader')],
                        [admin_url('edit.php?post_type=epix_scan'),'👥', __('Teams',            'epixreader')],
                        [admin_url('edit.php?post_type=epix_author'),'✍️', __('Authors',          'epixreader')],
                        [admin_url('edit.php?post_type=epix_artist'),'🎨', __('Artists',          'epixreader')],
                        [admin_url('edit.php?post_type=epix_publisher'),'📢', __('Publishers',     'epixreader')],
                        [admin_url('edit-tags.php?taxonomy=genres&post_type=series'),'🏷️',__('Genres', 'epixreader')],
                        [admin_url('edit-tags.php?taxonomy=epix_collection&post_type=series'),'💎', __('Collections',  'epixreader')],
                        [admin_url('admin.php?page=epix-settings'), '⚙️', __('Settings',        'epixreader')],
                        [admin_url('admin.php?page=epix-tools'),    '🔧', __('Tools',           'epixreader')],
                    ];
                    foreach ($links as [$url, $icon, $label]):
                    ?>
                        <a href="<?php echo esc_url($url); ?>" class="epix-quick-link">
                            <span class="epix-ql-icon"><?php echo $icon; ?></span>
                            <span><?php echo esc_html($label); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div><!-- .epix-admin-wrap -->
    <?php
}