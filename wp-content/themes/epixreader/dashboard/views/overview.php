<?php
/**
 * EpixReader Dashboard — Overview
 */
defined('ABSPATH') || exit;

$counts = [
    'series'     => wp_count_posts('series')->publish      ?? 0,
    'chapters'   => wp_count_posts('chapters')->publish    ?? 0,
    'scans'      => wp_count_posts('epix_scan')->publish   ?? 0,
    'authors'    => wp_count_posts('epix_author')->publish ?? 0,
    'artists'    => wp_count_posts('epix_artist')->publish ?? 0,
    'studios'    => wp_count_posts('epix_studio')->publish ?? 0,
    'publishers' => wp_count_posts('epix_publisher')->publish ?? 0,
    'users'      => count_users()['total_users']           ?? 0,
];

$recent_series   = get_posts(['post_type' => 'series',   'posts_per_page' => 6, 'orderby' => 'modified', 'order' => 'DESC']);
$recent_chapters = get_posts(['post_type' => 'chapters', 'posts_per_page' => 6, 'orderby' => 'date',     'order' => 'DESC']);

$user  = wp_get_current_user();
$hour  = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$first_name = esc_html(explode(' ', $user->display_name)[0]);
?>
<!-- Page header -->
<div class="dash-header-wrap anim-in" style="margin-bottom: 32px;">
    <div class="dash-header-left">
        <div>
            <p class="dash-subtitle" style="font-weight:600; margin-bottom: 4px;">
                <?php echo $greeting; ?>, <span style="color:var(--c-text);"><?php echo $first_name; ?></span> 👋
            </p>
            <h1 class="dash-title" style="font-size: 32px;">Overview</h1>
        </div>
    </div>
    <div class="dash-header-actions">
        <a href="<?php echo esc_url(epix_dash_url('series','add')); ?>" class="epix-btn epix-btn--primary">
            <i data-lucide="plus"></i> New Series
        </a>
        <a href="<?php echo esc_url(epix_dash_url('chapters','add')); ?>" class="epix-btn epix-btn--accent">
            <i data-lucide="upload"></i> Upload Chapter
        </a>
    </div>
</div>

<!-- ── Stats grid ── -->
<?php
$stats = [
    ['Series',     'series',     'book-open',   '#7c6ff7', 'rgba(124,111,247,0.12)', epix_dash_url('series')],
    ['Chapters',   'chapters',   'layers',      '#2dd4bf', 'rgba(45,212,191,0.12)',  epix_dash_url('chapters')],
    ['Scan Teams', 'scans',      'users',       '#fbbf24', 'rgba(251,191,36,0.1)',   epix_dash_url('scans')],
    ['Authors',    'authors',    'user-pen',    '#fb7185', 'rgba(251,113,133,0.1)',  epix_dash_url('creators')],
    ['Artists',    'artists',    'palette',     '#c084fc', 'rgba(192,132,252,0.1)',  epix_dash_url('creators')],
    ['Studios',    'studios',    'building-2',  '#6366f1', 'rgba(99,102,241,0.1)',   epix_dash_url('creators')],
    ['Publishers', 'publishers', 'globe',       '#34d399', 'rgba(52,211,153,0.1)',   epix_dash_url('creators')],
    ['Users',      'users',      'user-circle', '#94a3b8', 'rgba(148,163,184,0.1)',  admin_url('users.php')],
];
?>
<div class="epix-stats anim-in">
    <?php foreach ($stats as [$label, $key, $icon, $accent, $bg, $link]): ?>
    <a href="<?php echo esc_url($link); ?>" class="epix-stat" style="--stat-accent:<?php echo $accent; ?>;--stat-bg:<?php echo $bg; ?>;">
        <div class="epix-stat__row">
            <span class="epix-stat__label"><?php echo $label; ?></span>
            <div class="epix-stat__icon">
                <i data-lucide="<?php echo $icon; ?>" style="width:16px;height:16px;"></i>
            </div>
        </div>
        <div>
            <div class="epix-stat__num" data-count="<?php echo (int)$counts[$key]; ?>"><?php echo number_format($counts[$key]); ?></div>
            <div class="epix-stat__sub">Total assets</div>
        </div>
    </a>
    <?php endforeach; ?>
</div>

<!-- Tables row -->
<div class="settings-grid settings-grid--main anim-in" style="margin-top: 24px; grid-template-columns: 1fr 1fr;">

    <!-- Recently Updated -->
    <div class="epix-card settings-card">
        <div class="settings-card-header">
            <div class="settings-card-icon" style="color:var(--c-accent); background:rgba(34,211,238,0.1);"><i data-lucide="clock"></i></div>
            <h2 class="settings-card-title">Recently Updated</h2>
            <a href="<?php echo esc_url(epix_dash_url('series')); ?>" class="epix-btn epix-btn--ghost epix-btn--xs" style="margin-left:auto;">View all</a>
        </div>
        
        <?php if (empty($recent_series)): ?>
        <div class="epix-card--empty">
            <div class="settings-card-icon" style="width:60px; height:60px;"><i data-lucide="book-open" style="width:30px; height:30px;"></i></div>
            <p>No series yet</p>
            <a href="<?php echo esc_url(epix_dash_url('series','add')); ?>" class="epix-btn epix-btn--primary">Add First Series</a>
        </div>
        <?php else: ?>
        <div class="epix-table-wrap">
            <table class="epix-table">
                <thead><tr>
                    <th>Series</th><th>Status</th><th>Updated</th><th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($recent_series as $s):
                    $st    = wp_get_object_terms($s->ID, 'epix_status');
                    $sname = !empty($st) ? $st[0]->name : '—';
                    $sslug = !empty($st) ? $st[0]->slug : '';
                    $bcls  = match(true) {
                        str_contains($sslug,'ongoing')  => 'epix-badge--ongoing',
                        str_contains($sslug,'complete') => 'epix-badge--completed',
                        str_contains($sslug,'hiatus')   => 'epix-badge--hiatus',
                        str_contains($sslug,'drop')     => 'epix-badge--dropped',
                        default => 'epix-badge--default',
                    };
                    $tid = get_post_thumbnail_id($s->ID);
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                            <?php if ($tid): ?>
                                <img src="<?php echo esc_url(wp_get_attachment_image_url($tid,[34,34])); ?>" class="epix-thumb">
                            <?php else: ?>
                                <div class="epix-thumb" style="display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,0.04);color:rgba(255,255,255,0.1);">📖</div>
                            <?php endif; ?>
                            <span style="font-weight:600; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:120px;"><?php echo esc_html($s->post_title); ?></span>
                        </div>
                    </td>
                    <td><span class="epix-badge <?php echo $bcls; ?>"><?php echo esc_html($sname); ?></span></td>
                    <td style="font-size:11px;color:var(--c-muted);"><?php echo human_time_diff(get_post_modified_time('U',false,$s),time()); ?></td>
                    <td style="text-align:right;">
                        <a href="<?php echo esc_url(epix_dash_url('series','edit',$s->ID)); ?>" class="epix-action-btn"><i data-lucide="edit-3"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Latest Uploads -->
    <div class="epix-card settings-card">
        <div class="settings-card-header">
            <div class="settings-card-icon" style="color:#818cf8; background:rgba(129,140,248,0.1);"><i data-lucide="upload-cloud"></i></div>
            <h2 class="settings-card-title">Latest Uploads</h2>
            <a href="<?php echo esc_url(epix_dash_url('chapters')); ?>" class="epix-btn epix-btn--ghost epix-btn--xs" style="margin-left:auto;">View all</a>
        </div>
        
        <?php if (empty($recent_chapters)): ?>
        <div class="epix-card--empty">
            <div class="settings-card-icon" style="width:60px; height:60px;"><i data-lucide="layers" style="width:30px; height:30px;"></i></div>
            <p>No chapters yet</p>
            <a href="<?php echo esc_url(epix_dash_url('chapters','add')); ?>" class="epix-btn epix-btn--primary">Upload Chapter</a>
        </div>
        <?php else: ?>
        <div class="epix-table-wrap">
            <table class="epix-table">
                <thead><tr>
                    <th>Chapter</th><th>Series</th><th>Date</th><th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($recent_chapters as $ch):
                    $pid   = wp_get_post_parent_id($ch->ID);
                    $ptitle = $pid ? get_the_title($pid) : get_post_meta($ch->ID,'_epix_series_id',true);
                    $chnum  = get_post_meta($ch->ID,'_epix_chapter_number',true) ?: '—';
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span class="epix-badge epix-badge--default" style="min-width:30px; justify-content:center;"><?php echo esc_html($chnum); ?></span>
                            <span style="font-weight:600; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100px;"><?php echo esc_html($ch->post_title ?: 'Chapter '.$chnum); ?></span>
                        </div>
                    </td>
                    <td style="font-size:12px;color:var(--c-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100px;"><?php echo $ptitle ? esc_html($ptitle) : '—'; ?></td>
                    <td style="font-size:11px;color:var(--c-muted);"><?php echo human_time_diff(get_post_time('U',false,$ch),time()); ?></td>
                    <td style="text-align:right;">
                        <a href="<?php echo esc_url(epix_dash_url('chapters','edit',$ch->ID)); ?>" class="epix-action-btn"><i data-lucide="edit-3"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
lucide.createIcons();
document.querySelectorAll('.epix-stat__num[data-count]').forEach(el => {
    const target = parseInt(el.dataset.count, 10);
    if (!target) return;
    let cur = 0;
    const step = Math.ceil(target / 25);
    const iv = setInterval(() => {
        cur = Math.min(cur + step, target);
        el.textContent = cur.toLocaleString();
        if (cur >= target) clearInterval(iv);
    }, 24);
});
</script>

<script>
lucide.createIcons();
document.querySelectorAll('.ov-stat-num[data-count]').forEach(el => {
    const target = parseInt(el.dataset.count, 10);
    if (!target) return;
    let cur = 0;
    const step = Math.ceil(target / 25);
    const iv = setInterval(() => {
        cur = Math.min(cur + step, target);
        el.textContent = cur.toLocaleString();
        if (cur >= target) clearInterval(iv);
    }, 24);
});
</script>