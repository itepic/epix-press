<?php
/**
 * Dashboard Chapters Form — Tailwind Version
 */
defined('ABSPATH') || exit;

$is_edit = ($action === 'edit' && $post_id > 0);
$post    = $is_edit ? get_post($post_id) : null;

$data = [
    'title'      => $is_edit ? get_post_meta($post_id, '_epix_chapter_title',  true) : '',
    'ch_num'     => $is_edit ? get_post_meta($post_id, '_epix_chapter_number', true) : '',
    'ch_vol'     => $is_edit ? get_post_meta($post_id, '_epix_chapter_volume', true) : '',
    'ch_season'  => $is_edit ? get_post_meta($post_id, '_epix_chapter_season', true) : '',
    'series_id'  => $is_edit ? (int) get_post_meta($post_id, '_epix_series_id', true) : 0,
    'dl_link'    => $is_edit ? get_post_meta($post_id, '_epix_download_link',  true) : '',
    'img_mode'   => $is_edit ? (get_post_meta($post_id, '_epix_image_mode', true) ?: 'meta') : 'meta',
    'cdn_mode'   => $is_edit ? (get_post_meta($post_id, '_epix_cdn_mode',   true) ?: 'default') : 'default',
    'img_urls'   => $is_edit ? get_post_meta($post_id, '_epix_image_urls',    true) : '',
];

$ch_scans     = $is_edit ? epix_get_chapter_scans($post_id) : ['current' => [], 'past' => []];
$ch_credits   = $is_edit ? (get_post_meta($post_id, '_epix_chapter_credits', true) ?: []) : [];

$all_series = get_posts(['post_type' => 'series', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
$all_scans  = get_posts(['post_type' => 'epix_scan', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
$all_users  = get_users(['orderby' => 'display_name', 'order' => 'ASC']);

$page_heading = $is_edit ? 'Edit Chapter #' . $data['ch_num'] : 'Upload New Chapter';
$nonce = wp_create_nonce('epix_dash_nonce');
?>

<!-- Page Header -->
<div class="dash-header-wrap anim-in" style="margin-bottom: 24px;">
    <div class="dash-header-left">
        <a href="<?php echo esc_url(epix_dash_url('chapters')); ?>" class="epix-btn epix-btn--ghost" style="width:40px; height:40px; padding:0; border-radius:12px;">
            <i data-lucide="arrow-left"></i>
        </a>
        <div>
            <h1 class="dash-title"><?php echo esc_html($page_heading); ?></h1>
            <p class="dash-subtitle">Manage single chapter updates and releases.</p>
        </div>
    </div>
</div>

<div id="form-alert" class="epix-alert" style="display:none; margin-bottom:24px;"></div>

<form id="chapter-form" class="grid lg:grid-cols-3 gap-8 pb-20 anim-in">
    <input type="hidden" name="action"  value="epix_dash_save_chapter">
    <input type="hidden" name="nonce"   value="<?php echo $nonce; ?>">
    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">

    <!-- Main Content -->
    <div class="lg:col-span-2 space-y-8">
        
        <!-- Info Card -->
        <div class="epix-card p-6 lg:p-8 space-y-6">
            <div class="flex items-center gap-3 mb-2">
                <div class="settings-card-icon" style="width:40px; height:40px; background:var(--c-primary-soft); color:var(--c-primary);">
                    <i data-lucide="info"></i>
                </div>
                <h2 style="font-size:18px; font-weight:800; color:#fff; text-transform:uppercase; letter-spacing:-0.01em;">Chapter Details</h2>
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                <div class="md:col-span-2 space-y-2">
                    <label class="epix-label">Parent Series</label>
                    <select name="series_id" required class="epix-select">
                        <option value="">— Select Series —</option>
                        <?php foreach ($all_series as $s): ?>
                            <option value="<?php echo $s->ID; ?>" <?php selected($data['series_id'], $s->ID); ?>><?php echo esc_html($s->post_title); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="space-y-2">
                    <label class="epix-label">Chapter Number</label>
                    <input type="text" name="chapter_num" required value="<?php echo esc_attr($data['ch_num']); ?>" class="epix-input" style="font-weight:800;" placeholder="e.g. 10.5">
                </div>
                
                <div class="space-y-2">
                    <label class="epix-label">Chapter Title</label>
                    <input type="text" name="chapter_title" value="<?php echo esc_attr($data['title']); ?>" class="epix-input" placeholder="Optional name">
                </div>

                <div class="space-y-2">
                    <label class="epix-label">Volume</label>
                    <input type="number" name="chapter_volume" value="<?php echo esc_attr($data['ch_vol']); ?>" class="epix-input">
                </div>
                
                <div class="space-y-2">
                    <label class="epix-label">Season</label>
                    <input type="number" name="chapter_season" value="<?php echo esc_attr($data['ch_season']); ?>" class="epix-input">
                </div>
            </div>
        </div>

        <!-- Images Card -->
        <div class="epix-card p-6 lg:p-8 space-y-8">
            <div class="flex items-center gap-3">
                <div class="settings-card-icon" style="width:40px; height:40px; background:rgba(34,211,238,0.1); color:rgb(34,211,238);">
                    <i data-lucide="images"></i>
                </div>
                <h2 style="font-size:18px; font-weight:800; color:#fff; text-transform:uppercase; letter-spacing:-0.01em;">Reader Content</h2>
            </div>
            
            <div class="grid md:grid-cols-2 gap-8">
                <div class="space-y-4">
                    <label class="epix-label" style="opacity:0.5;">Image Source</label>
                    <div class="grid grid-cols-1 gap-3">
                        <?php foreach (['meta' => 'URL List (Meta)', 'content' => 'Post Content'] as $v => $l): ?>
                        <label class="radio-pill">
                            <input type="radio" name="img_mode" value="<?php echo $v; ?>" <?php checked($data['img_mode'], $v); ?>>
                            <div class="rpill">
                                <div class="dot"></div>
                                <span><?php echo $l; ?></span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-4">
                    <label class="epix-label" style="opacity:0.5;">Photon CDN</label>
                    <div class="grid grid-cols-1 gap-3">
                        <?php foreach (['default' => 'Default Settings', 'enable' => 'Force Enable', 'disable' => 'Force Disable'] as $v => $l): ?>
                        <label class="radio-pill">
                            <input type="radio" name="cdn_mode" value="<?php echo $v; ?>" <?php checked($data['cdn_mode'], $v); ?>>
                            <div class="rpill">
                                <div class="dot"></div>
                                <span><?php echo $l; ?></span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <label class="epix-label">Image URLs <span style="opacity:0.4;">(Meta Mode)</span></label>
                <textarea name="img_urls" rows="12" class="epix-input" style="font-family:monospace; font-size:11px; line-height:1.6;" placeholder="https://cdn.example.com/p1.jpg&#10;https://cdn.example.com/p2.jpg"><?php echo esc_textarea($data['img_urls']); ?></textarea>
                <p style="font-size:10px; color:var(--c-muted); margin-top:8px; font-style:italic; padding:0 4px;">Paste all page URLs from your CDN, one per line.</p>
            </div>
        </div>

        <!-- Credits Card -->
        <div class="epix-card p-6 lg:p-8 space-y-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="settings-card-icon" style="width:40px; height:40px; background:rgba(16,185,129,0.1); color:rgb(16,185,129);"><i data-lucide="award"></i></div>
                    <span style="font-size:18px; font-weight:800; color:#fff; text-transform:uppercase;">Chapter Credits</span>
                </div>
                <button type="button" id="add-credit-row" class="epix-btn epix-btn--ghost" style="font-size:11px; height:32px;">
                    <i data-lucide="plus"></i> Add Member
                </button>
            </div>
            
            <div id="credits-wrap" class="space-y-4">
                <?php foreach ($ch_credits as $ci => $c): 
                    $roles_for_member = (array)($c['roles'] ?? []);
                ?>
                <div class="credit-row p-6 rounded-2xl bg-slate-900/40 border border-border group relative">
                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="epix-label">Member</label>
                            <select name="_epix_chapter_credits[<?php echo $ci; ?>][member_id]" class="epix-select">
                                <option value="">— Select Member —</option>
                                <?php foreach ($all_users as $u): ?>
                                <option value="<?php echo $u->ID; ?>" <?php selected($c['member_id'] ?? '', $u->ID); ?>><?php echo esc_html($u->display_name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label class="epix-label">Roles</label>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <?php foreach (epix_get_scan_member_roles() as $rk => $rl): ?>
                                <label class="radio-pill">
                                    <input type="checkbox" name="_epix_chapter_credits[<?php echo $ci; ?>][roles][]" value="<?php echo $rk; ?>" <?php checked(in_array($rk, $roles_for_member)); ?> style="display:none;">
                                    <div class="rpill rpill--checkbox">
                                        <span><?php echo $rl; ?></span>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="remove-credit-row absolute -top-2 -right-2 w-7 h-7 bg-rose-500/10 text-rose-500 border border-rose-500/30 rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 hover:bg-rose-500 hover:text-white transition-all">
                        <i data-lucide="x" style="width:14px; height:14px;"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="space-y-8">
        <!-- Save Card -->
        <div class="epix-card p-6 border-accent/20 sticky-top">
            <button type="submit" id="save-btn" class="epix-btn epix-btn--accent w-full" style="height:52px; font-size:15px; font-weight:900;">
                <i data-lucide="upload-cloud"></i> <?php echo $is_edit ? 'Update Chapter' : 'Upload Chapter'; ?>
            </button>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <a href="<?php echo esc_url(epix_dash_url('chapters')); ?>" class="epix-btn epix-btn--ghost" style="font-size:11px; height:36px;">Cancel</a>
                <?php if($is_edit): ?>
                    <a href="<?php echo get_permalink($post_id); ?>" target="_blank" class="epix-btn epix-btn--ghost" style="font-size:11px; height:36px; color:var(--c-accent);">View Live</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Scans Card -->
        <div class="epix-card p-6 space-y-6">
            <h3 style="font-size:12px; font-weight:800; color:#fff; text-transform:uppercase; letter-spacing:0.04em; display:flex; align-items:center; gap:8px;">
                <i data-lucide="users" style="width:16px; height:16px; opacity:0.5;"></i> Scan Teams
            </h3>
            
            <?php foreach (['current' => 'Current Scans', 'past' => 'Past Scans'] as $type => $label): ?>
            <div class="space-y-2">
                <label class="epix-label" style="opacity:0.5; font-size:10px;"><?php echo $label; ?></label>
                <div style="display:flex; flex-direction:column; gap:6px; max-height:200px; overflow-y:auto; padding-right:8px; margin-right:-8px;" class="custom-scrollbar">
                    <?php if($all_scans): foreach ($all_scans as $sc): $sel = in_array($sc->ID, $ch_scans[$type]); ?>
                    <label class="radio-pill">
                        <input type="checkbox" name="_epix_chapter_scans[<?php echo $type; ?>][]" value="<?php echo $sc->ID; ?>" <?php checked($sel); ?>>
                        <div class="rpill rpill--checkbox" style="padding: 8px 12px;">
                            <span><?php echo esc_html($sc->post_title); ?></span>
                        </div>
                    </label>
                    <?php endforeach; else: ?>
                    <p style="font-size:11px; color:var(--c-muted); font-style:italic;">No teams found.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Extra Meta -->
        <div class="epix-card p-6 space-y-4">
            <div class="space-y-2">
                <label class="epix-label">Download URL</label>
                <input type="url" name="download_link" value="<?php echo esc_attr($data['dl_link']); ?>" class="epix-input" style="font-size:12px;" placeholder="Direct zip/pdf link">
            </div>
        </div>
    </div>
</form>

<script>
lucide.createIcons();

// Credits rows logic
let creditIdx = <?php echo count($ch_credits); ?>;
const rolesData = <?php echo json_encode(epix_get_scan_member_roles()); ?>;
const usersData = <?php echo json_encode(array_map(fn($u) => ['id' => $u->ID, 'name' => $u->display_name], $all_users)); ?>;

document.getElementById('add-credit-row')?.addEventListener('click', () => {
    const wrap = document.getElementById('credits-wrap');
    const idx = creditIdx++;
    
    let userOpts = `<option value="">— Select Member —</option>` + usersData.map(u => `<option value="${u.id}">${u.name}</option>`).join('');
    let roleCheckboxes = Object.entries(rolesData).map(([rk, rl]) => 
        `<label class="radio-pill">
            <input type="checkbox" name="_epix_chapter_credits[${idx}][roles][]" value="${rk}" style="display:none;">
            <div class="rpill rpill--checkbox"><span>${rl}</span></div>
        </label>`).join('');

    const row = document.createElement('div');
    row.className = 'credit-row p-6 rounded-2xl bg-slate-900/40 border border-border group relative';
    row.style.animation = 'epix-fade-in 0.3s ease-out';
    row.innerHTML = `
        <div class="grid md:grid-cols-2 gap-6">
            <div class="space-y-2">
                <label class="epix-label">Member</label>
                <select name="_epix_chapter_credits[${idx}][member_id]" class="epix-select">${userOpts}</select>
            </div>
            <div class="space-y-2">
                <label class="epix-label">Roles</label>
                <div class="flex flex-wrap gap-2 pt-1">${roleCheckboxes}</div>
            </div>
        </div>
        <button type="button" class="remove-credit-row absolute -top-2 -right-2 w-7 h-7 bg-rose-500/10 text-rose-500 border border-rose-500/30 rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 hover:bg-rose-500 hover:text-white transition-all">
            <i data-lucide="x" style="width:14px; height:14px;"></i>
        </button>
    `;
    wrap.appendChild(row);
    lucide.createIcons();
});

document.addEventListener('click', e => {
    if (e.target.closest('.remove-credit-row')) {
        const row = e.target.closest('.credit-row');
        row.style.opacity = '0';
        row.style.transform = 'scale(0.95)';
        setTimeout(() => row.remove(), 200);
    }
});

// Form submit
document.getElementById('chapter-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const btn = document.getElementById('save-btn');
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader" class="anim-spin"></i> Saving...';
    lucide.createIcons();

    jQuery.post(epixDash.ajaxUrl, jQuery(e.target).serialize(), (res) => {
        if (res.success) {
            epixToast('Chapter saved successfully!', 'success');
            setTimeout(() => window.location.href = '<?php echo esc_js(epix_dash_url('chapters')); ?>', 1000);
        } else {
            epixToast(res.data || 'Failed to save chapter', 'error');
            btn.disabled = false;
            btn.innerHTML = original;
            lucide.createIcons();
        }
    });
});
</script>
