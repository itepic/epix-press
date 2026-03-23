<?php
/**
 * EpixReader - Settings Page
 */

defined('ABSPATH') || exit('!');

add_action('admin_init', 'epix_register_settings');

function epix_register_settings(): void
{
    register_setting('epix_settings_group', 'epix_settings', [
        'sanitize_callback' => 'epix_sanitize_settings',
        'default' => [],
    ]);
}

function epix_sanitize_settings(array $input): array
{
    $clean = [];

    // Text / URL fields
    $text_fields = ['logo_dark', 'logo_light', 'theme_color', 'default_theme', 'az_page_id', 'project_page_id', 'footer_disclaimer'];
    foreach ($text_fields as $f) {
        $clean[$f] = isset($input[$f]) ? sanitize_text_field($input[$f]) : '';
    }

    // Textarea / HTML (scripts)
    $html_fields = ['script_header', 'script_footer', 'ad_below_menu', 'ad_above_popular', 'ad_above_latest', 'ad_reader_top', 'ad_reader_bottom', 'ad_series_info', 'ad_series_chapters', 'ad_float_bottom', 'ad_float_left', 'ad_float_right', 'home_shortcode_area', 'footer_text'];
    foreach ($html_fields as $f) {
        $clean[$f] = isset($input[$f]) ? wp_kses_post($input[$f]) : '';
    }

    // Number fields
    $number_fields = ['slider_count', 'total_series_per_page', 'total_latest_home', 'total_hot_home', 'total_project_home', 'total_blog_home', 'total_blog_archive', 'default_score', 'max_bookmarks'];
    foreach ($number_fields as $f) {
        $clean[$f] = isset($input[$f]) ? absint($input[$f]) : 0;
    }

    // Toggle (checkbox → '1' or '0')
    $toggles = ['breadcrumb', 'content_warning', 'photon_covers', 'photon_reader', 'blogspot_cdn', 'cache_enabled', 'autosearch', 'autosearch_alt_title', 'autosearch_content', 'gallery_series', 'first_new_chapter', 'search_chapter', 'related_series', 'related_chapter', 'social_chapter', 'social_series', 'weekly_trending', 'home_recommend', 'blog_home', 'blog_featured', 'lazy_load', 'progress_bar', 'reader_noscript', 'rtl_mode', 'show_views_column'];
    foreach ($toggles as $f) {
        $clean[$f] = !empty($input[$f]) ? '1' : '0';
    }

    // Select with allowed values
    $selects = [
        'default_theme' => ['darkmode', 'lightmode'],
        'chapter_mode' => ['advanced', 'minimal'],
        'reading_mode' => ['full', 'single'],
        'chapter_list_style' => ['grid', 'list'],
        'style_project' => ['1', '2', '3'],
        'style_latest' => ['1', '2', '3'],
    ];
    foreach ($selects as $f => $allowed) {
        $clean[$f] = in_array($input[$f] ?? '', $allowed, true) ? $input[$f] : $allowed[0];
    }

    return $clean;
}

// ─── Settings Page HTML ───────────────────────────────────────────────────────

function epix_settings_page(): void
{
    if (!current_user_can('manage_options'))
        return;

    $opts = get_option('epix_settings', []);
    $opt = fn($k, $d = '') => $opts[$k] ?? $d;
    $pages = get_pages(['hierarchical' => false]);
    $nonce = wp_create_nonce('epix_admin_nonce');

?>
<div class="wrap epix-admin-wrap">
    <div class="epix-admin-header">
        <div class="epix-logo">
            <span class="epix-logo-icon">⚙️</span>
            <div>
                <h1>
                    <?php _e('EpixReader Settings', 'epixreader'); ?>
                </h1>
            </div>
        </div>
    </div>

    <div class="epix-settings-layout">
        <!-- Tabs Nav -->
        <nav class="epix-tabs-nav" id="epix-tabs-nav">
            <?php
    $tabs = [
        'general' => ['icon' => '⚙️', 'label' => __('General', 'epixreader')],
        'homepage' => ['icon' => '🏠', 'label' => __('Homepage', 'epixreader')],
        'chapter' => ['icon' => '📖', 'label' => __('Reader', 'epixreader')],
        'series' => ['icon' => '📚', 'label' => __('Series Page', 'epixreader')],
        'search' => ['icon' => '🔍', 'label' => __('Search', 'epixreader')],
        'blog' => ['icon' => '✏️', 'label' => __('Blog', 'epixreader')],
        'cdn' => ['icon' => '☁️', 'label' => __('CDN / Photon', 'epixreader')],
        'ads' => ['icon' => '📢', 'label' => __('Ads & Scripts', 'epixreader')],
        'cache' => ['icon' => '⚡', 'label' => __('Cache', 'epixreader')],
    ];
    $first = true;
    foreach ($tabs as $id => $tab):
?>
            <a href="#epix-tab-<?php echo esc_attr($id); ?>" class="epix-tab-link <?php echo $first ? 'active' : ''; ?>"
                data-tab="<?php echo esc_attr($id); ?>">
                <span>
                    <?php echo $tab['icon']; ?>
                </span>
                <?php echo esc_html($tab['label']); ?>
            </a>
            <?php $first = false;
    endforeach; ?>
        </nav>

        <!-- Settings Form -->
        <div class="epix-settings-content">
            <form method="post" action="options.php" enctype="multipart/form-data" id="epix-settings-form">
                <?php settings_fields('epix_settings_group'); ?>

                <!-- ── GENERAL ──────────────────────────────────────── -->
                <div id="epix-tab-general" class="epix-tab-pane active">
                    <h2>
                        <?php _e('General Settings', 'epixreader'); ?>
                    </h2>

                    <?php epix_setting_row('Logo (Dark Mode)', '<div class="epix-media-field">
                            ' . ($opt('logo_dark') ? '<img src="' . esc_url($opt('logo_dark')) . '" style="max-height:50px;display:block;margin-bottom:6px;">' : '') . '
                            <input type="text" name="epix_settings[logo_dark]" value="' . esc_attr($opt('logo_dark')) . '" class="regular-text">
                            <button type="button" class="button epix-media-upload" data-target="epix_settings[logo_dark]">' . __('Upload', 'epixreader') . '</button>
                        </div>', 'Logo shown in dark mode'); ?>

                    <?php epix_setting_row('Logo (Light Mode)', '<div class="epix-media-field">
                            ' . ($opt('logo_light') ? '<img src="' . esc_url($opt('logo_light')) . '" style="max-height:50px;display:block;margin-bottom:6px;">' : '') . '
                            <input type="text" name="epix_settings[logo_light]" value="' . esc_attr($opt('logo_light')) . '" class="regular-text">
                            <button type="button" class="button epix-media-upload" data-target="epix_settings[logo_light]">' . __('Upload', 'epixreader') . '</button>
                        </div>', 'Logo shown in light mode'); ?>

                    <?php epix_setting_row('Default Theme', epix_select_field('epix_settings[default_theme]', ['darkmode' => 'Dark Mode', 'lightmode' => 'Light Mode'], $opt('default_theme', 'darkmode'))); ?>

                    <?php epix_setting_row('Theme Color', '<input type="color" name="epix_settings[theme_color]" value="' . esc_attr($opt('theme_color', '#f47521')) . '">'); ?>

                    <?php epix_setting_row('RTL Mode', epix_toggle_field('epix_settings[rtl_mode]', $opt('rtl_mode'), 'Right-to-Left text direction')); ?>

                    <?php epix_setting_row('Breadcrumb', epix_toggle_field('epix_settings[breadcrumb]', $opt('breadcrumb', '1'), 'Show breadcrumb on series & chapter pages')); ?>

                    <?php epix_setting_row('Content Warning', epix_toggle_field('epix_settings[content_warning]', $opt('content_warning'), 'Show age warning for adult genres (adult, mature, smut)')); ?>

                    <?php epix_setting_row('Total Series Per Page', '<input type="number" name="epix_settings[total_series_per_page]" value="' . esc_attr($opt('total_series_per_page', 30)) . '" class="small-text" min="1" max="200"> <span class="description">Items on the series list/search page</span>'); ?>

                    <?php epix_setting_row('Max Bookmarks Per User', '<input type="number" name="epix_settings[max_bookmarks]" value="' . esc_attr($opt('max_bookmarks', 50)) . '" class="small-text" min="1">'); ?>

                    <?php epix_setting_row('Default Score', '<input type="number" name="epix_settings[default_score]" value="' . esc_attr($opt('default_score', 7)) . '" class="small-text" step="0.1" min="0" max="10"> <span class="description">Fallback score when no score is set</span>'); ?>

                    <?php epix_setting_row('Show Views Column', epix_toggle_field('epix_settings[show_views_column]', $opt('show_views_column', '1'), 'Add views column in series & post lists')); ?>

                    <?php epix_setting_row('A-Z List Page', epix_page_select_field('epix_settings[az_page_id]', $opt('az_page_id'), $pages)); ?>

                    <?php epix_setting_row('Scripts in &lt;head&gt;', '<textarea name="epix_settings[script_header]" rows="5" class="large-text code">' . esc_textarea($opt('script_header')) . '</textarea>'); ?>

                    <?php epix_setting_row('Scripts before &lt;/body&gt;', '<textarea name="epix_settings[script_footer]" rows="5" class="large-text code">' . esc_textarea($opt('script_footer')) . '</textarea>'); ?>
                </div>

                <!-- ── HOMEPAGE ─────────────────────────────────────── -->
                <div id="epix-tab-homepage" class="epix-tab-pane">
                    <h2>
                        <?php _e('Homepage Settings', 'epixreader'); ?>
                    </h2>

                    <?php epix_setting_row('Slider (Featured series)', '<input type="number" name="epix_settings[slider_count]" value="' . esc_attr($opt('slider_count', 8)) . '" class="small-text"> <span class="description">Number of series in slider. 0 = disable. series must have "Hot" flag enabled.</span>'); ?>

                    <?php epix_setting_row('Weekly Trending', epix_toggle_field('epix_settings[weekly_trending]', $opt('weekly_trending', '1'), 'Show trending panel next to slider')); ?>

                    <?php epix_setting_row('Total Latest Releases', '<input type="number" name="epix_settings[total_latest_home]" value="' . esc_attr($opt('total_latest_home', 20)) . '" class="small-text">'); ?>

                    <?php epix_setting_row('Total Hot/Popular Today', '<input type="number" name="epix_settings[total_hot_home]" value="' . esc_attr($opt('total_hot_home', 5)) . '" class="small-text">'); ?>

                    <?php epix_setting_row('Total Project Updates', '<input type="number" name="epix_settings[total_project_home]" value="' . esc_attr($opt('total_project_home', 5)) . '" class="small-text">'); ?>

                    <?php epix_setting_row('Style: Project Update', epix_select_field('epix_settings[style_project]', ['1' => 'Style 1', '2' => 'Style 2', '3' => 'Style 3'], $opt('style_project', '1'))); ?>

                    <?php epix_setting_row('Style: Latest Update', epix_select_field('epix_settings[style_latest]', ['1' => 'Style 1', '2' => 'Style 2', '3' => 'Style 3'], $opt('style_latest', '1'))); ?>

                    <?php epix_setting_row('Project Page', epix_page_select_field('epix_settings[project_page_id]', $opt('project_page_id'), $pages)); ?>

                    <?php epix_setting_row('Home Recommendation', epix_toggle_field('epix_settings[home_recommend]', $opt('home_recommend', '1'), 'Show genre recommendation tabs')); ?>

                    <?php epix_setting_row('Home Shortcode Area', '<textarea name="epix_settings[home_shortcode_area]" rows="4" class="large-text code">' . esc_textarea($opt('home_shortcode_area')) . '</textarea><span class="description">Rendered after latest updates. Use shortcodes.</span>'); ?>
                </div>

                <!-- ── CHAPTER / READER ──────────────────────────────── -->
                <div id="epix-tab-chapter" class="epix-tab-pane">
                    <h2>
                        <?php _e('Reader / Chapter Settings', 'epixreader'); ?>
                    </h2>

                    <?php epix_setting_row('Reader Area Style', epix_select_field('epix_settings[chapter_mode]', ['advanced' => 'Advanced', 'minimal' => 'Minimal'], $opt('chapter_mode', 'advanced'))); ?>

                    <?php epix_setting_row('Default Reading Mode', epix_select_field('epix_settings[reading_mode]', ['full' => 'Full Page (webtoon)', 'single' => 'Single Page'], $opt('reading_mode', 'full'))); ?>

                    <?php epix_setting_row('Lazy Load Images', epix_toggle_field('epix_settings[lazy_load]', $opt('lazy_load'), 'Improves performance on chapters with many images')); ?>

                    <?php epix_setting_row('Reading Progress Bar', epix_toggle_field('epix_settings[progress_bar]', $opt('progress_bar', '1'))); ?>

                    <?php epix_setting_row('&lt;noscript&gt; Tag', epix_toggle_field('epix_settings[reader_noscript]', $opt('reader_noscript'))); ?>

                    <?php epix_setting_row('Recommended (on chapter page)', epix_toggle_field('epix_settings[related_chapter]', $opt('related_chapter', '1'))); ?>

                    <?php epix_setting_row('Social Share (chapter)', epix_toggle_field('epix_settings[social_chapter]', $opt('social_chapter'))); ?>
                </div>

                <!-- ── SERIES PAGE ───────────────────────────────────── -->
                <div id="epix-tab-series" class="epix-tab-pane">
                    <h2>
                        <?php _e('Series Page Settings', 'epixreader'); ?>
                    </h2>

                    <?php epix_setting_row('Gallery', epix_toggle_field('epix_settings[gallery_series]', $opt('gallery_series', '1'), 'Show gallery tab on series page')); ?>

                    <?php epix_setting_row('First & New Chapter Buttons', epix_toggle_field('epix_settings[first_new_chapter]', $opt('first_new_chapter', '1'))); ?>

                    <?php epix_setting_row('Search Chapter', epix_toggle_field('epix_settings[search_chapter]', $opt('search_chapter', '1'), 'Show search box in chapter list (appears if > 10 chapters)')); ?>

                    <?php epix_setting_row('Chapter List Style', epix_select_field('epix_settings[chapter_list_style]', ['grid' => 'Grid', 'list' => 'List'], $opt('chapter_list_style', 'list'))); ?>

                    <?php epix_setting_row('Recommended (on series page)', epix_toggle_field('epix_settings[related_series]', $opt('related_series', '1'))); ?>

                    <?php epix_setting_row('Social Share (series)', epix_toggle_field('epix_settings[social_series]', $opt('social_series'))); ?>
                </div>

                <!-- ── SEARCH ────────────────────────────────────────── -->
                <div id="epix-tab-search" class="epix-tab-pane">
                    <h2>
                        <?php _e('Search Settings', 'epixreader'); ?>
                    </h2>

                    <?php epix_setting_row('Live Autocomplete Search', epix_toggle_field('epix_settings[autosearch]', $opt('autosearch', '1'))); ?>

                    <?php epix_setting_row('Search in Alternative Titles', epix_toggle_field('epix_settings[autosearch_alt_title]', $opt('autosearch_alt_title', '1'))); ?>

                    <?php epix_setting_row('Search in Synopsis', epix_toggle_field('epix_settings[autosearch_content]', $opt('autosearch_content'))); ?>
                </div>

                <!-- ── BLOG ──────────────────────────────────────────── -->
                <div id="epix-tab-blog" class="epix-tab-pane">
                    <h2>
                        <?php _e('Blog Settings', 'epixreader'); ?>
                    </h2>

                    <?php epix_setting_row('Show Blog on Homepage', epix_toggle_field('epix_settings[blog_home]', $opt('blog_home'))); ?>

                    <?php epix_setting_row('Total Blog Posts on Homepage', '<input type="number" name="epix_settings[total_blog_home]" value="' . esc_attr($opt('total_blog_home', 6)) . '" class="small-text">'); ?>

                    <?php epix_setting_row('Total Blog Posts on Archive', '<input type="number" name="epix_settings[total_blog_archive]" value="' . esc_attr($opt('total_blog_archive', 9)) . '" class="small-text">'); ?>

                    <?php epix_setting_row('Featured Image (single blog)', epix_toggle_field('epix_settings[blog_featured]', $opt('blog_featured', '1'))); ?>
                </div>

                <!-- ── CDN / PHOTON ──────────────────────────────────── -->
                <div id="epix-tab-cdn" class="epix-tab-pane">
                    <h2>
                        <?php _e('CDN / Photon Settings', 'epixreader'); ?>
                    </h2>
                    <p>
                        <?php _e('Photon CDN is powered by Jetpack\'s image CDN service (i0.wp.com). Not available on localhost.', 'epixreader'); ?>
                    </p>

                    <?php epix_setting_row('Photon for Cover/Featured Images', epix_toggle_field('epix_settings[photon_covers]', $opt('photon_covers'))); ?>

                    <?php epix_setting_row('Photon for Reader Images', epix_toggle_field('epix_settings[photon_reader]', $opt('photon_reader'))); ?>

                    <?php epix_setting_row('Blogspot → Photon Conversion', epix_toggle_field('epix_settings[blogspot_cdn]', $opt('blogspot_cdn')), 'Converts Blogspot image URLs to Photon CDN'); ?>
                </div>

                <!-- ── ADS ───────────────────────────────────────────── -->
                <div id="epix-tab-ads" class="epix-tab-pane">
                    <h2>
                        <?php _e('Ads & Scripts', 'epixreader'); ?>
                    </h2>

                    <?php
    $ad_slots = [
        'ad_below_menu' => ['Below Main Menu (all pages)', ''],
        'ad_above_popular' => ['Above Popular Today (homepage)', ''],
        'ad_above_latest' => ['Above Latest Update (homepage)', ''],
        'ad_reader_top' => ['Above Reader Area (chapter)', ''],
        'ad_reader_bottom' => ['Below Reader Area (chapter)', ''],
        'ad_series_info' => ['Below Series Info (series page)', ''],
        'ad_series_chapters' => ['Below Chapter List (series page)', ''],
        'ad_float_bottom' => ['Float Bottom', ''],
        'ad_float_left' => ['Float Left', ''],
        'ad_float_right' => ['Float Right', ''],
    ];
    foreach ($ad_slots as $key => [$label, $desc]):
?>
                    <?php epix_setting_row($label, '<textarea name="epix_settings[' . esc_attr($key) . ']" rows="4" class="large-text code">' . esc_textarea($opt($key)) . '</textarea>' . ($desc ? '<span class="description">' . esc_html($desc) . '</span>' : '')); ?>
                    <?php
    endforeach; ?>
                </div>

                <!-- ── CACHE ─────────────────────────────────────────── -->
                <div id="epix-tab-cache" class="epix-tab-pane">
                    <h2>
                        <?php _e('Cache Settings', 'epixreader'); ?>
                    </h2>

                    <?php epix_setting_row('Built-in Fragment Cache', epix_toggle_field('epix_settings[cache_enabled]', $opt('cache_enabled', '1'), 'Caches sliders, widgets, and chapter lists for performance')); ?>

                    <?php epix_setting_row('Purge Cache', '<button type="button" id="epix-purge-cache" class="button button-secondary" data-nonce="' . esc_attr($nonce) . '">' . __('Purge All Cache', 'epixreader') . '</button> <span id="epix-cache-msg" style="margin-left:10px;"></span>'); ?>
                </div>

                <!-- Save -->
                <div class="epix-settings-footer">
                    <?php submit_button(__('Save Settings', 'epixreader'), 'primary', 'submit', false); ?>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    jQuery(function ($) {
        // Tabs
        $('.epix-tab-link').on('click', function (e) {
            e.preventDefault();
            var id = $(this).data('tab');
            $('.epix-tab-link').removeClass('active');
            $('.epix-tab-pane').removeClass('active');
            $(this).addClass('active');
            $('#epix-tab-' + id).addClass('active');
            localStorage.setItem('epix_active_tab', id);
        });

        // Restore last tab
        var lastTab = localStorage.getItem('epix_active_tab');
        if (lastTab && $('#epix-tab-' + lastTab).length) {
            $('[data-tab="' + lastTab + '"]').trigger('click');
        }

        // Media upload
        $('.epix-media-upload').on('click', function () {
            var targetName = $(this).data('target');
            var frame = wp.media({ title: 'Select Image', multiple: false });
            frame.on('select', function () {
                var att = frame.state().get('selection').first().toJSON();
                $('[name="' + targetName + '"]').val(att.url);
            });
            frame.open();
        });

        // Cache purge
        $('#epix-purge-cache').on('click', function () {
            var btn = $(this);
            var nonce = btn.data('nonce');
            btn.prop('disabled', true).text('<?php echo esc_js(__('Purging...', 'epixreader')); ?>');
            $.post(ajaxurl, { action: 'epix_flush_cache', nonce: nonce }, function (res) {
                btn.prop('disabled', false).text('<?php echo esc_js(__('Purge All Cache', 'epixreader')); ?>');
                var msg = res.success ? '✅ ' + res.data : '❌ Error';
                $('#epix-cache-msg').text(msg);
                setTimeout(function () { $('#epix-cache-msg').text(''); }, 4000);
            });
        });
    });
</script>
<?php
}

// ─── Helpers for building setting rows ───────────────────────────────────────

function epix_setting_row(string $label, string $field_html, string $desc = ''): void
{
    echo '<div class="epix-setting-row">';
    echo '<div class="epix-setting-label"><label>' . $label . '</label>' . ($desc ? '<p class="description">' . esc_html($desc) . '</p>' : '') . '</div>';
    echo '<div class="epix-setting-field">' . $field_html . '</div>';
    echo '</div>';
}

function epix_select_field(string $name, array $options, string $selected = ''): string
{
    $html = '<select name="' . esc_attr($name) . '">';
    foreach ($options as $val => $label) {
        $html .= '<option value="' . esc_attr($val) . '"' . selected($selected, $val, false) . '>' . esc_html($label) . '</option>';
    }
    $html .= '</select>';
    return $html;
}

function epix_toggle_field(string $name, string $value, string $desc = ''): string
{
    $id = 'epix_' . md5($name);
    $html = '<label class="epix-toggle">';
    $html .= '<input type="checkbox" name="' . esc_attr($name) . '" id="' . $id . '" value="1"' . checked($value, '1', false) . '>';
    $html .= '<span class="epix-toggle-slider"></span>';
    $html .= '</label>';
    if ($desc)
        $html .= ' <span class="description">' . esc_html($desc) . '</span>';
    return $html;
}

function epix_page_select_field(string $name, mixed $selected, array $pages): string
{
    $html = '<select name="' . esc_attr($name) . '">';
    $html .= '<option value="">' . __('— None —', 'epixreader') . '</option>';
    foreach ($pages as $page) {
        $html .= '<option value="' . esc_attr($page->ID) . '"' . selected((string)$selected, (string)$page->ID, false) . '>' . esc_html($page->post_title) . '</option>';
    }
    $html .= '</select>';
    return $html;
}

// ─── Tools Page ───────────────────────────────────────────────────────────────

function epix_tools_page(): void
{
?>
<div class="wrap epix-admin-wrap">
    <div class="epix-admin-header">
        <div class="epix-logo"><span class="epix-logo-icon">🔧</span>
            <div>
                <h1>
                    <?php _e('Tools', 'epixreader'); ?>
                </h1>
            </div>
        </div>
    </div>

    <div class="epix-panel">
        <div class="epix-panel-header">
            <h2>
                <?php _e('Cache Management', 'epixreader'); ?>
            </h2>
        </div>
        <div class="epix-panel-body">
            <p>
                <?php _e('Clear the built-in fragment and object cache. Use this after making changes to settings, series, or chapter lists.', 'epixreader'); ?>
            </p>
            <button type="button" id="epix-purge-cache" class="button button-primary"
                data-nonce="<?php echo esc_attr(wp_create_nonce('epix_admin_nonce')); ?>">
                <?php _e('🗑️ Purge All Cache', 'epixreader'); ?>
            </button>
            <span id="epix-cache-msg" style="margin-left:12px;"></span>
        </div>
    </div>

    <div class="epix-panel" style="margin-top:20px;">
        <div class="epix-panel-header">
            <h2>
                <?php _e('Rebuild Latest Chapters', 'epixreader'); ?>
            </h2>
        </div>
        <div class="epix-panel-body">
            <p>
                <?php _e('Recalculate the cached "latest chapters" meta for all series. Run this if latest chapters are out of sync.', 'epixreader'); ?>
            </p>
            <button type="button" id="epix-rebuild-latest" class="button button-secondary"
                data-nonce="<?php echo esc_attr(wp_create_nonce('epix_admin_nonce')); ?>">
                <?php _e('🔄 Rebuild Latest Chapters', 'epixreader'); ?>
            </button>
            <span id="epix-rebuild-msg" style="margin-left:12px;"></span>
        </div>
    </div>

    <div class="epix-panel" style="margin-top:20px;">
        <div class="epix-panel-header">
            <h2>
                <?php _e('Initial Data Setup', 'epixreader'); ?>
            </h2>
        </div>
        <div class="epix-panel-body">
            <p>
                <?php _e('Create default terms for Series Types and Statuses (Manga, Manhwa, Ongoing, etc.) if they do not exist.', 'epixreader'); ?>
            </p>
            <button type="button" id="epix-seed-data" class="button button-secondary"
                data-nonce="<?php echo esc_attr(wp_create_nonce('epix_admin_nonce')); ?>">
                <?php _e('🌱 Seed Default Data', 'epixreader'); ?>
            </button>
            <span id="epix-seed-msg" style="margin-left:12px;"></span>
        </div>
    </div>
</div>

<script>
    jQuery(function ($) {
        $('#epix-purge-cache').on('click', function () {
            var btn = $(this);
            btn.prop('disabled', true).text('Purging...');
            $.post(ajaxurl, { action: 'epix_flush_cache', nonce: btn.data('nonce') }, function (res) {
                btn.prop('disabled', false).text('🗑️ Purge All Cache');
                $('#epix-cache-msg').text(res.success ? '✅ ' + res.data : '❌ Failed');
                setTimeout(function () { $('#epix-cache-msg').text(''); }, 5000);
            });
        });

        $('#epix-rebuild-latest').on('click', function () {
            var btn = $(this);
            btn.prop('disabled', true).text('Rebuilding...');
            $.post(ajaxurl, { action: 'epix_rebuild_latest', nonce: btn.data('nonce') }, function (res) {
                btn.prop('disabled', false).text('🔄 Rebuild Latest Chapters');
                $('#epix-rebuild-msg').text(res.success ? '✅ ' + res.data : '❌ Failed');
                setTimeout(function () { $('#epix-rebuild-msg').text(''); }, 6000);
            });
        });

        $('#epix-seed-data').on('click', function () {
            var btn = $(this);
            btn.prop('disabled', true).text('Seeding...');
            $.post(ajaxurl, { action: 'epix_seed_data', nonce: btn.data('nonce') }, function (res) {
                btn.prop('disabled', false).text('🌱 Seed Default Data');
                $('#epix-seed-msg').text(res.success ? '✅ ' + res.data : '❌ Failed');
                setTimeout(function () { $('#epix-seed-msg').text(''); }, 6000);
            });
        });
    });
</script>
<?php
}

// Rebuild latest chapters AJAX
add_action('wp_ajax_epix_rebuild_latest', function (): void {
    check_ajax_referer('epix_admin_nonce', 'nonce');
    if (!current_user_can('manage_options'))
        wp_send_json_error('Unauthorized');

    $series_ids = get_posts(['post_type' => 'series', 'posts_per_page' => -1, 'fields' => 'ids', 'post_status' => 'publish']);
    $count = 0;
    foreach ($series_ids as $id) {
        epix_update_latest_chapters((int)$id);
        $count++;
    }

    wp_send_json_success(sprintf(__('Done. Updated %d series.', 'epixreader'), $count));
});

// Seed default data AJAX
add_action('wp_ajax_epix_seed_data', function (): void {
    check_ajax_referer('epix_admin_nonce', 'nonce');
    if (!current_user_can('manage_options'))
        wp_send_json_error('Unauthorized');

    $data = [
        'epix_types' => [
            'Manga', 'Manhwa', 'Manhua', 'Comic', 'Novel', 'Webtoon'
        ],
        'epix_status' => [
            'Ongoing', 'Completed', 'Hiatus', 'Dropped', 'Coming Soon', 'Special Status'
        ],
        'epix_collection' => [
            'Action Heroes', 'Top Picks', 'Classic Works', 'Hidden Gems', 'Reader Favorites'
        ],
        'epix_genres' => [
            'Action', 'Adventure', 'Comedy', 'Drama', 'Fantasy', 'Horror', 'Mystery', 'Romance', 'Sci-Fi', 'Thriller'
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

    wp_send_json_success(sprintf(__('Done. Created %d terms.', 'epixreader'), $total));
});

// ─── Stats Page ───────────────────────────────────────────────────────────────

function epix_stats_page(): void
{
    $top_series = get_posts([
        'post_type' => 'series',
        'posts_per_page' => 20,
        'post_status' => 'publish',
        'meta_key' => '_epix_views_total',
        'orderby' => 'meta_value_num',
        'order' => 'DESC',
    ]);

?>
<div class="wrap epix-admin-wrap">
    <div class="epix-admin-header">
        <div class="epix-logo"><span class="epix-logo-icon">📊</span>
            <div>
                <h1>
                    <?php _e('Statistics', 'epixreader'); ?>
                </h1>
            </div>
        </div>
    </div>

    <div class="epix-panel">
        <div class="epix-panel-header">
            <h2>
                <?php _e('Top series by Views', 'epixreader'); ?>
            </h2>
        </div>
        <div class="epix-panel-body">
            <?php if ($top_series): ?>
            <table class="epix-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>
                            <?php _e('series', 'epixreader'); ?>
                        </th>
                        <th>
                            <?php _e('Total Views', 'epixreader'); ?>
                        </th>
                        <th>
                            <?php _e('Weekly', 'epixreader'); ?>
                        </th>
                        <th>
                            <?php _e('Monthly', 'epixreader'); ?>
                        </th>
                        <th>
                            <?php _e('Status', 'epixreader'); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_series as $i => $m): ?>
                    <tr>
                        <td>
                            <?php echo $i + 1; ?>
                        </td>
                        <td><a href="<?php echo esc_url(get_edit_post_link($m->ID)); ?>">
                                <?php echo esc_html($m->post_title); ?>
                            </a></td>
                        <td>
                            <?php echo number_format(epix_get_views($m->ID, 'total')); ?>
                        </td>
                        <td>
                            <?php echo number_format(epix_get_views($m->ID, 'weekly')); ?>
                        </td>
                        <td>
                            <?php echo number_format(epix_get_views($m->ID, 'monthly')); ?>
                        </td>
                        <td>
                            <?php 
                            $status_terms = wp_get_object_terms($m->ID, 'epix_status');
                            echo esc_html(!empty($status_terms) ? $status_terms[0]->name : '—'); 
                            ?>
                        </td>
                    </tr>
                    <?php
        endforeach; ?>
                </tbody>
            </table>
            <?php
    else: ?>
            <p class="epix-empty">
                <?php _e('No data yet.', 'epixreader'); ?>
            </p>
            <?php
    endif; ?>
        </div>
    </div>
</div>
<?php
}

// Placeholder for ads page
function epix_ads_page(): void
{
    echo '<div class="wrap epix-admin-wrap"><div class="epix-admin-header"><div class="epix-logo"><span class="epix-logo-icon">📢</span><div><h1>' . __('Ads & Scripts', 'epixreader') . '</h1></div></div></div>';
    echo '<p>' . __('Manage ad slots in the Settings → Ads & Scripts tab.', 'epixreader') . ' <a href="' . esc_url(admin_url('admin.php?page=epix-settings#epix-tab-ads')) . '" class="button button-primary">' . __('Go to Ads Settings', 'epixreader') . '</a></p></div>';
}