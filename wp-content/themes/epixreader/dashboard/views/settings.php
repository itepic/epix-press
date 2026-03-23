<?php
/**
 * Dashboard Settings View — Premium Tabbed Version
 */
defined('ABSPATH') || exit;

$opts  = get_option('epix_settings', []);
$opt   = fn(string $k, mixed $d = '') => $opts[$k] ?? $d;
$nonce = wp_create_nonce('epix_dash_nonce');
$pages = get_pages(['hierarchical' => false]);

$tabs = [
    'general'  => ['label' => 'General',   'icon' => 'settings'],
    'home'     => ['label' => 'Homepage',  'icon' => 'home'],
    'reader'   => ['label' => 'Reader',    'icon' => 'book-open'],
    'series'   => ['label' => 'Series',    'icon' => 'library'],
    'search'   => ['label' => 'Search',    'icon' => 'search'],
    'blog'     => ['label' => 'Blog',      'icon' => 'pen-tool'],
    'cdn'      => ['label' => 'CDN',       'icon' => 'cloud'],
    'ads'      => ['label' => 'Ads & JS',  'icon' => 'code'],
    'tools'    => ['label' => 'Tools',     'icon' => 'wrench'],
];
?>

<div class="dash-header-wrap">
    <div>
        <h1 class="dash-title">Settings & Tools</h1>
        <p class="dash-subtitle">Configure your theme, reader, and system performance.</p>
    </div>
    <div class="dash-header-actions">
        <button id="save-settings-btn" class="epix-btn epix-btn--primary epix-btn--lg">
            <i data-lucide="save"></i> Save Changes
        </button>
    </div>
</div>

<!-- Tabs Navigation -->
<div class="settings-tabs anim-in">
    <?php $first = true; foreach ($tabs as $id => $tab): ?>
        <button class="tab-link <?php echo $first ? 'active' : ''; ?>" data-tab="<?php echo $id; ?>">
            <i data-lucide="<?php echo $tab['icon']; ?>"></i>
            <?php echo $tab['label']; ?>
        </button>
    <?php $first = false; endforeach; ?>
</div>

<form id="settings-form">
    <input type="hidden" name="action" value="epix_dash_save_settings">
    <input type="hidden" name="nonce"  value="<?php echo $nonce; ?>">

    <!-- ── GENERAL ──────────────────────────────────────────────────────── -->
    <div id="tab-general" class="tab-pane active">
        <div class="settings-grid">
            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="palette"></i></div>
                    <h2 class="settings-card-title">Branding</h2>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Dark Mode Logo</label>
                    <input type="url" name="settings[logo_dark]" class="epix-input" value="<?php echo esc_attr($opt('logo_dark')); ?>" placeholder="URL to dark logo...">
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Light Mode Logo</label>
                    <input type="url" name="settings[logo_light]" class="epix-input" value="<?php echo esc_attr($opt('logo_light')); ?>" placeholder="URL to light logo...">
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Primary Theme Color</label>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <input type="text" name="settings[theme_color]" class="epix-input" style="flex: 1;" value="<?php echo esc_attr($opt('theme_color', '#7c6ff7')); ?>">
                        <div style="width: 44px; height: 44px; border-radius: 9px; border: 1px solid var(--c-border); background: <?php echo esc_attr($opt('theme_color', '#7c6ff7')); ?>;"></div>
                    </div>
                </div>
            </div>

            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="layout"></i></div>
                    <h2 class="settings-card-title">Global Layout</h2>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Default Theme State</label>
                    <select name="settings[default_theme]" class="epix-select">
                        <option value="darkmode"  <?php selected($opt('default_theme'), 'darkmode'); ?>>Dark Mode</option>
                        <option value="lightmode" <?php selected($opt('default_theme'), 'lightmode'); ?>>Light Mode</option>
                    </select>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Theme Language</label>
                    <select name="settings[theme_lang]" class="epix-select">
                        <?php foreach (Epix::get_available_langs() as $lang_code => $lang_label): ?>
                            <option value="<?php echo esc_attr($lang_code); ?>" <?php selected($opt('theme_lang', 'en'), $lang_code); ?>>
                                <?php echo esc_html($lang_label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">A-Z List Page</label>
                    <select name="settings[az_page_id]" class="epix-select">
                        <option value="">— Select Page —</option>
                        <?php foreach ($pages as $p): ?>
                            <option value="<?php echo $p->ID; ?>" <?php selected($opt('az_page_id'), $p->ID); ?>><?php echo esc_html($p->post_title); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="settings-field-row">
                    <div class="settings-field-group">
                        <label class="epix-label">Items Per Page</label>
                        <input type="number" name="settings[total_series_per_page]" class="epix-input" value="<?php echo esc_attr($opt('total_series_per_page', 30)); ?>">
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label">Fallback Score</label>
                        <input type="number" name="settings[default_score]" step="0.1" class="epix-input" value="<?php echo esc_attr($opt('default_score', 7)); ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── HOMEPAGE ─────────────────────────────────────────────────────── -->
    <div id="tab-home" class="tab-pane">
        <div class="settings-grid">
            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="layout-template"></i></div>
                    <h2 class="settings-card-title">Main Sections</h2>
                </div>
                <div class="settings-field-row">
                    <div class="settings-field-group">
                        <label class="epix-label">Slider Count</label>
                        <input type="number" name="settings[slider_count]" class="epix-input" value="<?php echo esc_attr($opt('slider_count', 8)); ?>">
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label">Latest Updates</label>
                        <input type="number" name="settings[total_latest_home]" class="epix-input" value="<?php echo esc_attr($opt('total_latest_home', 20)); ?>">
                    </div>
                </div>
                <div class="settings-field-row">
                    <div class="settings-field-group">
                        <label class="epix-label">Popular Section</label>
                        <input type="number" name="settings[total_hot_home]" class="epix-input" value="<?php echo esc_attr($opt('total_hot_home', 5)); ?>">
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label">Project Updates</label>
                        <input type="number" name="settings[total_project_home]" class="epix-input" value="<?php echo esc_attr($opt('total_project_home', 5)); ?>">
                    </div>
                </div>
            </div>

            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="layers"></i></div>
                    <h2 class="settings-card-title">Layout Styles</h2>
                </div>
                <div class="settings-field-row" style="margin-bottom: 20px;">
                    <div class="settings-field-group">
                        <label class="epix-label">Latest Style</label>
                        <select name="settings[style_latest]" class="epix-select">
                            <option value="1" <?php selected($opt('style_latest'), '1'); ?>>Compact List</option>
                            <option value="2" <?php selected($opt('style_latest'), '2'); ?>>Grid Cards</option>
                            <option value="3" <?php selected($opt('style_latest'), '3'); ?>>Masonry</option>
                        </select>
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label">Project Style</label>
                        <select name="settings[style_project]" class="epix-select">
                            <option value="1" <?php selected($opt('style_project'), '1'); ?>>Style 1</option>
                            <option value="2" <?php selected($opt('style_project'), '2'); ?>>Style 2</option>
                            <option value="3" <?php selected($opt('style_project'), '3'); ?>>Style 3</option>
                        </select>
                    </div>
                </div>
                <?php
                $home_toggles = [
                    'weekly_trending' => 'Show Weekly Trending Sidebar',
                    'home_recommend'  => 'Enable Genre Recommendations',
                ];
                foreach ($home_toggles as $key => $label): ?>
                <label class="toggle-row" style="margin-bottom: 12px;">
                    <span class="toggle-row__label"><?php echo $label; ?></span>
                    <span class="epix-toggle-premium">
                        <input type="checkbox" name="settings[<?php echo $key; ?>]" value="1" <?php checked($opt($key), '1'); ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── READER ──────────────────────────────────────────────────────── -->
    <div id="tab-reader" class="tab-pane">
        <div class="settings-grid">
            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="eye"></i></div>
                    <h2 class="settings-card-title">Reader Experience</h2>
                </div>
                <div class="settings-field-row" style="margin-bottom: 24px;">
                    <div class="settings-field-group">
                        <label class="epix-label">Reader Mode</label>
                        <select name="settings[chapter_mode]" class="epix-select">
                            <option value="advanced" <?php selected($opt('chapter_mode'), 'advanced'); ?>>Advanced</option>
                            <option value="minimal"  <?php selected($opt('chapter_mode'), 'minimal'); ?>>Minimalist</option>
                        </select>
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label">Default Reading</label>
                        <select name="settings[reading_mode]" class="epix-select">
                            <option value="full"   <?php selected($opt('reading_mode'), 'full'); ?>>Vertical Scroll</option>
                            <option value="single" <?php selected($opt('reading_mode'), 'single'); ?>>Single Page</option>
                        </select>
                    </div>
                </div>
                <?php
                $reader_toggles = [
                    'lazy_load'      => ['label' => 'Lazy Load Images',   'desc' => 'Load images as the user scrolls.'],
                    'progress_bar'   => ['label' => 'Reading Progress',  'desc' => 'Show a progress bar at the top.'],
                    'reader_noscript'=> ['label' => 'NoScript Support',  'desc' => 'Allow basic reading without JS.'],
                    'rtl_mode'       => ['label' => 'RTL Support',       'desc' => 'Right-to-Left text direction.'],
                ];
                foreach ($reader_toggles as $key => $d): ?>
                <label class="toggle-row" style="margin-bottom: 12px; height: 60px;">
                    <div style="display: flex; flex-direction: column;">
                        <div class="toggle-row__label" style="color: #fff; transform: translateY(-2px);"><?php echo $d['label']; ?></div>
                        <div style="font-size: 10px; color: var(--c-muted);"><?php echo $d['desc']; ?></div>
                    </div>
                    <span class="epix-toggle-premium">
                        <input type="checkbox" name="settings[<?php echo $key; ?>]" value="1" <?php checked($opt($key), '1'); ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>

            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="share-2"></i></div>
                    <h2 class="settings-card-title">Social & Extras</h2>
                </div>
                <?php
                $social_toggles = [
                    'social_chapter'  => 'Social Share Buttons',
                    'related_chapter' => 'Show Recommendations Below',
                    'breadcrumb'      => 'Enable Breadcrumbs',
                ];
                foreach ($social_toggles as $key => $label): ?>
                <label class="toggle-row" style="margin-bottom: 12px;">
                    <span class="toggle-row__label"><?php echo $label; ?></span>
                    <span class="epix-toggle-premium">
                        <input type="checkbox" name="settings[<?php echo $key; ?>]" value="1" <?php checked($opt($key), '1'); ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── SERIES ──────────────────────────────────────────────────────── -->
    <div id="tab-series" class="tab-pane">
        <div class="settings-grid">
            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="library"></i></div>
                    <h2 class="settings-card-title">Series Page</h2>
                </div>
                <div class="settings-field-group" style="margin-bottom: 24px;">
                    <label class="epix-label">Chapter List Style</label>
                    <select name="settings[chapter_list_style]" class="epix-select">
                        <option value="list" <?php selected($opt('chapter_list_style'), 'list'); ?>>Traditional List</option>
                        <option value="grid" <?php selected($opt('chapter_list_style'), 'grid'); ?>>Modern Grid</option>
                    </select>
                </div>
                <?php
                $series_toggles = [
                    'gallery_series'     => 'Enable Gallery Tab',
                    'first_new_chapter'  => 'Show Quick Action Buttons',
                    'search_chapter'     => 'Show Chapter Search Box',
                    'related_series'     => 'Show Similar Series',
                    'social_series'      => 'Social Share (Series Page)',
                    'content_warning'    => 'Age Warning (Adult Series)',
                    'show_views_column'  => 'Show Views in Admin List',
                ];
                foreach ($series_toggles as $key => $label): ?>
                <label class="toggle-row" style="margin-bottom: 12px;">
                    <span class="toggle-row__label"><?php echo $label; ?></span>
                    <span class="epix-toggle-premium">
                        <input type="checkbox" name="settings[<?php echo $key; ?>]" value="1" <?php checked($opt($key), '1'); ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── SEARCH ──────────────────────────────────────────────────────── -->
    <div id="tab-search" class="tab-pane">
        <div class="settings-grid">
            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="search"></i></div>
                    <h2 class="settings-card-title">Search Control</h2>
                </div>
                <?php
                $search_toggles = [
                    'autosearch'            => 'Live Autocomplete Search',
                    'autosearch_alt_title'  => 'Search in Alternative Titles',
                    'autosearch_content'    => 'Search in Series Synopsis',
                ];
                foreach ($search_toggles as $key => $label): ?>
                <label class="toggle-row" style="margin-bottom: 12px;">
                    <span class="toggle-row__label"><?php echo $label; ?></span>
                    <span class="epix-toggle-premium">
                        <input type="checkbox" name="settings[<?php echo $key; ?>]" value="1" <?php checked($opt($key), '1'); ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── BLOG ────────────────────────────────────────────────────────── -->
    <div id="tab-blog" class="tab-pane">
        <div class="settings-grid">
            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="pen-tool"></i></div>
                    <h2 class="settings-card-title">Blog Settings</h2>
                </div>
                <div class="settings-field-row" style="margin-bottom: 24px;">
                    <div class="settings-field-group">
                        <label class="epix-label">Home Posts</label>
                        <input type="number" name="settings[total_blog_home]" class="epix-input" value="<?php echo esc_attr($opt('total_blog_home', 6)); ?>">
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label">Archive Posts</label>
                        <input type="number" name="settings[total_blog_archive]" class="epix-input" value="<?php echo esc_attr($opt('total_blog_archive', 9)); ?>">
                    </div>
                </div>
                <?php
                $blog_toggles = [
                    'blog_home'     => 'Show Blog Section on Homepage',
                    'blog_featured' => 'Show Featured Image (Single Post)',
                ];
                foreach ($blog_toggles as $key => $label): ?>
                <label class="toggle-row" style="margin-bottom: 12px;">
                    <span class="toggle-row__label"><?php echo $label; ?></span>
                    <span class="epix-toggle-premium">
                        <input type="checkbox" name="settings[<?php echo $key; ?>]" value="1" <?php checked($opt($key), '1'); ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── CDN ─────────────────────────────────────────────────────────── -->
    <div id="tab-cdn" class="tab-pane">
        <div class="settings-grid">
            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="zap"></i></div>
                    <h2 class="settings-card-title">Performance & CDN</h2>
                </div>
                <?php
                $cdn_toggles = [
                    'cache_enabled'  => ['label' => 'Fragment Cache',    'desc' => 'Cache UI parts like popular & latest sections.'],
                    'photon_covers'  => ['label' => 'Photon Covers',     'desc' => 'Use Jetpack Photon for series thumbnails.'],
                    'photon_reader'  => ['label' => 'Photon Reader',     'desc' => 'Use Jetpack Photon for reader images.'],
                    'blogspot_cdn'   => ['label' => 'Blogspot Fix',      'desc' => 'Proxy Blogspot images to avoid 403 errors.'],
                ];
                foreach ($cdn_toggles as $key => $d): ?>
                <label class="toggle-row" style="margin-bottom: 12px; height: 60px;">
                    <div style="display: flex; flex-direction: column;">
                        <div class="toggle-row__label" style="color: #fff; transform: translateY(-2px);"><?php echo $d['label']; ?></div>
                        <div style="font-size: 10px; color: var(--c-muted);"><?php echo $d['desc']; ?></div>
                    </div>
                    <span class="epix-toggle-premium">
                        <input type="checkbox" name="settings[<?php echo $key; ?>]" value="1" <?php checked($opt($key), '1'); ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── ADS & JS ────────────────────────────────────────────────────── -->
    <div id="tab-ads" class="tab-pane">
        <div class="settings-grid">
            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="code"></i></div>
                    <h2 class="settings-card-title">Global Scripts</h2>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Header Scripts (&lt;head&gt;)</label>
                    <textarea name="settings[script_header]" rows="4" class="epix-textarea" placeholder="Google Analytics, etc..."><?php echo esc_textarea($opt('script_header')); ?></textarea>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Footer Scripts (before body)</label>
                    <textarea name="settings[script_footer]" rows="4" class="epix-textarea" placeholder="Custom JS..."><?php echo esc_textarea($opt('script_footer')); ?></textarea>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Home Shortcode Area</label>
                    <textarea name="settings[home_shortcode_area]" rows="3" class="epix-textarea"><?php echo esc_textarea($opt('home_shortcode_area')); ?></textarea>
                </div>
            </div>

            <div class="epix-card settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="megaphone"></i></div>
                    <h2 class="settings-card-title">Ad Slots</h2>
                </div>
                <div style="max-height: 520px; overflow-y: auto; padding-right: 8px;">
                    <?php
                    $ad_slots = [
                        'ad_below_menu'      => 'Below Menu (All Pages)',
                        'ad_above_popular'   => 'Above Popular (Home)',
                        'ad_above_latest'    => 'Above Latest (Home)',
                        'ad_reader_top'      => 'Reader Top',
                        'ad_reader_bottom'   => 'Reader Bottom',
                        'ad_series_info'     => 'Series Info Bottom',
                        'ad_series_chapters' => 'Chapter List Bottom',
                        'ad_float_bottom'    => 'Float Bottom Banner',
                        'ad_float_left'      => 'Sidebar Float Left',
                        'ad_float_right'     => 'Sidebar Float Right',
                    ];
                    foreach ($ad_slots as $key => $label): ?>
                    <div class="ad-slot-card">
                        <label class="epix-label" style="margin-bottom: 8px;"><?php echo $label; ?></label>
                        <textarea name="settings[<?php echo $key; ?>]" rows="2" class="epix-textarea" style="min-height: 60px;" placeholder="Paste HTML/JS ad code here..."><?php echo esc_textarea($opt($key)); ?></textarea>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ── TOOLS ───────────────────────────────────────────────────────── -->
    <div id="tab-tools" class="tab-pane">
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div class="tool-card">
                <div>
                    <h3 class="dash-title" style="font-size: 1rem; margin-bottom: 4px;">Purge Fragment Cache</h3>
                    <p class="dash-subtitle" style="margin:0;">Clears all cached UI components across the site.</p>
                </div>
                <button type="button" class="tool-btn epix-btn epix-btn--ghost" data-action="purge_cache">
                    <i data-lucide="trash-2"></i> Purge All
                </button>
            </div>
            
            <div class="tool-card">
                <div>
                    <h3 class="dash-title" style="font-size: 1rem; margin-bottom: 4px;">Rebuild Latest Chapters</h3>
                    <p class="dash-subtitle" style="margin:0;">Recalculates the latest chapter links for all series.</p>
                </div>
                <button type="button" class="tool-btn epix-btn epix-btn--ghost" data-action="rebuild_latest">
                    <i data-lucide="refresh-cw"></i> Start Rebuild
                </button>
            </div>
            
            <div class="tool-card">
                <div>
                    <h3 class="dash-title" style="font-size: 1rem; margin-bottom: 4px;">Initial Data Setup</h3>
                    <p class="dash-subtitle" style="margin:0;">Seed default Publication Statuses and Series Types.</p>
                </div>
                <button type="button" class="tool-btn epix-btn epix-btn--ghost" data-action="seed_data">
                    <i data-lucide="database"></i> Seed Terms
                </button>
            </div>
        </div>
    </div>
</form>

<script>
lucide.createIcons();

// Tab System
document.querySelectorAll('.tab-link').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.tab;
        document.querySelectorAll('.tab-link').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + id).classList.add('active');
        localStorage.setItem('epix_dash_settings_tab', id);
    });
});

// Restore last tab
const lastTab = localStorage.getItem('epix_dash_settings_tab');
if (lastTab && document.getElementById('tab-' + lastTab)) {
    const tabBtn = document.querySelector(`[data-tab="${lastTab}"]`);
    if (tabBtn) tabBtn.click();
}

// Save Action
document.getElementById('save-settings-btn').addEventListener('click', () => {
    const btn = document.getElementById('save-settings-btn');
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader" class="epix-spin"></i> Saving...';
    lucide.createIcons();

    jQuery.post(epixDash.ajaxUrl, jQuery('#settings-form').serialize(), (res) => {
        if (res.success) {
            window.epixToast('All settings saved successfully!', 'success');
        } else {
            window.epixToast('Error: ' + (res.data || 'Unknown error'), 'error');
        }
        btn.disabled = false;
        btn.innerHTML = original;
        lucide.createIcons();
    });
});

// Tools Action
document.querySelectorAll('.tool-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const action = btn.dataset.action;
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader" class="epix-spin"></i> Processing...';
        lucide.createIcons();

        jQuery.post(epixDash.ajaxUrl, {
            action: 'epix_dash_' + action,
            nonce: '<?php echo $nonce; ?>'
        }, (res) => {
            if (res.success) {
                window.epixToast(res.data, 'success');
            } else {
                window.epixToast('Error: ' + (res.data || 'Failed to process'), 'error');
            }
            btn.disabled = false;
            btn.innerHTML = original;
            lucide.createIcons();
        });
    });
});
</script>
