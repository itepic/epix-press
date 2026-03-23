<?php
/**
 * EpixReader - Admin Assets
 */

defined('ABSPATH') || exit('!');

add_action('admin_enqueue_scripts', 'epix_admin_enqueue_scripts');
add_action('wp_enqueue_scripts',    'epix_admin_enqueue_scripts');

function epix_admin_enqueue_scripts(string $hook = ''): void {
    // 🧠 Check if we are on a dashboard route (Frontend or Admin)
    $is_dash_frontend = (bool) get_query_var('epix_dash');
    
    $epix_pages = ['toplevel_page_epix-dashboard', 'epixreader_page_epix-settings', 'epixreader_page_epix-tools', 'epixreader_page_epix-stats', 'epixreader_page_epix-ads'];
    $post_types = ['series', 'chapter', 'epix_scan', 'epix_author', 'epix_artist', 'epix_studio'];
    
    $is_epix_admin  = in_array($hook, $epix_pages, true);
    $is_post_edit   = in_array($hook, ['post.php', 'post-new.php'], true) && in_array(get_current_screen()->post_type ?? '', $post_types, true);

    if (!$is_dash_frontend && !$is_epix_admin && !$is_post_edit) return;

    // Inline admin CSS
    wp_add_inline_style('wp-admin', epix_get_admin_css());

    // Tom Select for Advanced Dropdowns
    wp_enqueue_style('tom-select', 'https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.default.min.css', [], '2.2.2');
    wp_enqueue_script('tom-select', 'https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js', [], '2.2.2', true);

    // Media uploader
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');

    // Inline JS for repeater rows
    if ($is_post_edit) {
        wp_add_inline_script('jquery', epix_get_repeater_js());
    }

    // Pass data to JS
    wp_enqueue_style('epix-dashboard', EPIX_URI . '/assets/css/dashboard.css', [], EPIX_VERSION);

    // RTL Support
    if (!empty(Epix::get('rtl_mode'))) {
        wp_enqueue_style('epix-dashboard-rtl', EPIX_URI . '/assets/css/rtl.css', ['epix-dashboard'], EPIX_VERSION);
    }
    
    wp_localize_script('jquery', 'epixAdmin', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('epix_admin_nonce'),
        'rest_nonce' => wp_create_nonce('wp_rest'),
    ]);
}

function epix_get_admin_css(): string {
    return '
/* ── EpixReader Admin Styles ── */
.epix-admin-wrap { max-width: 1400px; }

/* Header */
.epix-admin-header {
    display: flex; align-items: center; justify-content: space-between;
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
    color: #fff; padding: 20px 24px; border-radius: 8px; margin-bottom: 24px;
}
.epix-logo { display: flex; align-items: center; gap: 16px; }
.epix-logo-icon { font-size: 36px; }
.epix-logo h1 { margin: 0; color: #fff; font-size: 24px; }
.epix-version { background: rgba(255,255,255,.15); padding: 2px 8px; border-radius: 12px; font-size: 12px; }
.epix-header-actions { display: flex; gap: 10px; }

/* Buttons */
.epix-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px; border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; border: none; }
.epix-btn--primary { background: #e94560; color: #fff; }
.epix-btn--primary:hover { background: #c73651; color: #fff; }
.epix-btn--secondary { background: rgba(255,255,255,.15); color: #fff; }
.epix-btn--secondary:hover { background: rgba(255,255,255,.25); color: #fff; }

/* Stat Cards */
.epix-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px,1fr)); gap: 16px; margin-bottom: 24px; }
.epix-stat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px 16px; text-align: center; text-decoration: none; color: #333; transition: transform .15s, box-shadow .15s; }
.epix-stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 20px rgba(0,0,0,.1); color: #333; }
.epix-stat-icon { font-size: 28px; margin-bottom: 8px; }
.epix-stat-count { font-size: 28px; font-weight: 700; color: #1a1a2e; }
.epix-stat-label { font-size: 12px; color: #666; margin-top: 4px; }

/* Dashboard Grid */
.epix-dashboard-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media (max-width:1200px) { .epix-dashboard-grid { grid-template-columns: 1fr; } }

/* Panels */
.epix-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
.epix-panel-header { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
.epix-panel-header h2 { margin: 0; font-size: 15px; }
.epix-panel-header a { font-size: 12px; }
.epix-panel-body { padding: 16px 20px; }
.epix-empty { color: #999; font-style: italic; text-align: center; padding: 20px; }

/* Tables */
.epix-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.epix-table th { background: #f1f5f9; padding: 8px 12px; text-align: left; font-weight: 600; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; }
.epix-table td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; }
.epix-table tr:last-child td { border-bottom: none; }
.epix-table tr:hover td { background: #f8fafc; }
.epix-chapter-num { background: #e2e8f0; padding: 1px 6px; border-radius: 10px; font-size: 11px; margin-left: 4px; }

/* Badges */
.epix-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; }
.epix-badge--ongoing   { background: #dcfce7; color: #166534; }
.epix-badge--completed { background: #dbeafe; color: #1e40af; }
.epix-badge--hiatus    { background: #fef9c3; color: #854d0e; }
.epix-badge--dropped   { background: #fee2e2; color: #991b1b; }
.epix-badge--coming    { background: #f3e8ff; color: #6b21a8; }

/* Quick Links */
.epix-quick-links { display: flex; flex-wrap: wrap; gap: 10px; }
.epix-quick-link { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 12px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; text-decoration: none; color: #333; font-size: 12px; min-width: 90px; transition: background .15s; }
.epix-quick-link:hover { background: #e2e8f0; color: #333; }
.epix-ql-icon { font-size: 22px; }

/* ── Settings Page ── */
.epix-settings-layout { display: flex; gap: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
.epix-tabs-nav { width: 200px; min-width: 200px; background: #1a1a2e; display: flex; flex-direction: column; }
.epix-tab-link { display: flex; align-items: center; gap: 10px; padding: 14px 18px; color: rgba(255,255,255,.65); text-decoration: none; font-size: 13px; border-left: 3px solid transparent; transition: all .15s; }
.epix-tab-link:hover { background: rgba(255,255,255,.08); color: #fff; }
.epix-tab-link.active { background: rgba(255,255,255,.12); color: #fff; border-left-color: #e94560; }
.epix-settings-content { flex: 1; padding: 24px; }
.epix-tab-pane { display: none; }
.epix-tab-pane.active { display: block; }
.epix-tab-pane h2 { margin-top: 0; padding-bottom: 12px; border-bottom: 2px solid #f1f5f9; color: #1a1a2e; }

/* Setting Rows */
.epix-setting-row { display: grid; grid-template-columns: 250px 1fr; gap: 20px; align-items: start; padding: 14px 0; border-bottom: 1px solid #f1f5f9; }
.epix-setting-row:last-child { border-bottom: none; }
.epix-setting-label label { font-weight: 600; font-size: 13px; }
.epix-setting-label .description { color: #666; font-size: 12px; margin: 3px 0 0; }
.epix-settings-footer { padding-top: 20px; border-top: 2px solid #f1f5f9; margin-top: 20px; }

/* Toggle Switch */
.epix-toggle { position: relative; display: inline-flex; align-items: center; cursor: pointer; }
.epix-toggle input { opacity: 0; width: 0; height: 0; position: absolute; }
.epix-toggle-slider { width: 42px; height: 24px; background: #cbd5e1; border-radius: 12px; transition: .2s; }
.epix-toggle-slider::after { content:""; position:absolute; width:18px; height:18px; background:#fff; border-radius:50%; top:3px; left:3px; transition:.2s; }
.epix-toggle input:checked + .epix-toggle-slider { background: #e94560; }
.epix-toggle input:checked + .epix-toggle-slider::after { transform: translateX(18px); }

/* Meta Boxes */
.epix-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.epix-meta-field { display: flex; flex-direction: column; gap: 4px; }
.epix-meta-field--full { grid-column: 1 / -1; }
.epix-meta-field label { font-weight: 600; font-size: 12px; color: #475569; }
.epix-meta-field input, .epix-meta-field select, .epix-meta-field textarea { width: 100%; }

/* Media field */
.epix-media-field { display: flex; flex-direction: column; gap: 8px; }
';
}

function epix_get_repeater_js(): string {
    return '
jQuery(function($){
    // Initialize Tom Select on all multi-selects
    if (typeof TomSelect !== "undefined") {
        $("select[multiple]").each(function() {
            new TomSelect(this, {
                plugins: ["remove_button"],
                create: false,
                sortField: {
                    field: "text",
                    direction: "asc"
                }
            });
        });
    }

    // Generic remove row
    $(document).on("click", ".epix-remove-row", function(){
        $(this).closest("[class$=-row]").remove();
    });

    // Add credit row
    $("#epix-add-credit").on("click", function(){
        var tpl  = $("#epix-credit-row-tpl").html();
        var idx  = $(".epix-credit-row").length;
        tpl = tpl.replace(/\{\{IDX\}\}/g, idx);
        $("#epix-credits-rows").append(tpl);
    });
});
';
}