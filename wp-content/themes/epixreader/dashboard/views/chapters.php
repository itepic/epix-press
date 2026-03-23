<?php
/**
 * Dashboard Chapters List View — Tailwind Version
 */
defined('ABSPATH') || exit;

$search    = sanitize_text_field($_GET['s'] ?? '');
$series_id = intval($_GET['series_id'] ?? 0);
$paged     = max(1, intval($_GET['paged'] ?? 1));
$per_page  = 20;

$args = [
    'post_type'      => 'chapter',
    'posts_per_page' => $per_page,
    'paged'          => $paged,
    's'              => $search,
    'orderby'        => 'date',
    'order'          => 'DESC'
];

if ($series_id) {
    $args['meta_query'] = [['key' => '_epix_series_id', 'value' => $series_id]];
}

$query = new WP_Query($args);
$total_pages = $query->max_num_pages;

$all_series = get_posts(['post_type' => 'series', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
?>

<!-- Page Header -->
<div class="dash-header-wrap anim-in" style="margin-bottom: 24px;">
    <div class="dash-header-left">
        <div>
            <h1 class="dash-title">Chapters</h1>
            <p class="dash-subtitle">Manage single chapter updates and releases.</p>
        </div>
    </div>
    <div class="dash-header-actions">
        <a href="<?php echo esc_url(epix_dash_url('chapters', 'add')); ?>" class="epix-btn epix-btn--accent">
            <i data-lucide="plus"></i> New Chapter
        </a>
    </div>
</div>

<!-- Filters Bar -->
<div class="epix-card anim-in" style="padding: 20px; margin-bottom: 24px;">
    <div style="display:flex; flex-direction:column; gap:16px; align-items:center;">
        <div class="epix-search" style="flex:1; width:100%;">
            <i data-lucide="search"></i>
            <input type="text" id="js-search" value="<?php echo esc_attr($search); ?>" placeholder="Search chapter title or number..." style="width:100%;">
        </div>
        <div style="width:100%;">
            <select id="js-filter-series" class="epix-select">
                <option value="0">All Series</option>
                <?php foreach ($all_series as $s): ?>
                    <option value="<?php echo $s->ID; ?>" <?php selected($series_id, $s->ID); ?>><?php echo esc_html($s->post_title); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button id="js-apply-filters" class="epix-btn epix-btn--ghost" style="height:42px; padding:0 24px;">Apply Filters</button>
    </div>
</div>

<div class="epix-card anim-in">
    <div class="epix-table-wrap">
        <table class="epix-table">
            <thead>
                <tr>
                    <th>Chapter info</th>
                    <th>Series</th>
                    <th style="text-align:center;">Images</th>
                    <th>Uploaded At</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($query->have_posts()): while ($query->have_posts()): $query->the_post();
                    $pid      = get_the_ID();
                    $sid      = get_post_meta($pid, '_epix_series_id', true);
                    $ch_num   = get_post_meta($pid, '_epix_chapter_number', true);
                    $img_mode = get_post_meta($pid, '_epix_image_mode', true) ?: 'meta';
                    $img_urls = get_post_meta($pid, '_epix_image_urls', true);
                    $img_count = $img_urls ? count(explode("\n", trim($img_urls))) : 0;
                    
                    $series_title = $sid ? get_the_title($sid) : 'Orphaned';
                ?>
                <tr id="row-<?php echo $pid; ?>">
                    <td>
                        <div style="display:flex; flex-direction:column; gap:2px;">
                            <div style="font-size:14px; font-weight:800; color:var(--c-accent);">Ch. <?php echo esc_html($ch_num ?: '0'); ?></div>
                            <div style="font-size:11px; color:var(--c-muted); max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php the_title(); ?></div>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                             <?php if ($sid && has_post_thumbnail($sid)): ?>
                                <img src="<?php echo get_the_post_thumbnail_url($sid, 'thumbnail'); ?>" class="epix-thumb" style="width:24px; height:24px; opacity:0.6;">
                             <?php endif; ?>
                             <div style="font-size:12px; font-weight:700; color:#fff; max-width:150px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo esc_html($series_title); ?></div>
                        </div>
                    </td>
                    <td style="text-align:center;">
                        <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">
                            <span class="epix-badge <?php echo $img_mode === 'meta' ? 'epix-badge--default' : 'epix-badge--hiatus'; ?>" style="font-size:9px;">
                                <?php echo $img_mode === 'meta' ? 'Meta' : 'Content'; ?>
                            </span>
                            <?php if ($img_mode === 'meta'): ?>
                                <span style="font-size:9px; font-weight:800; color:var(--c-muted);"><?php echo $img_count; ?> pages</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:11px; font-weight:700; color:var(--c-muted); text-transform:uppercase;">
                            <?php echo get_the_time('M j, Y'); ?>
                            <span style="display:block; opacity:0.5; font-size:10px;"><?php echo get_the_time('H:i'); ?></span>
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <div class="epix-actions" style="justify-content:flex-end;">
                            <a href="<?php echo esc_url(get_permalink()); ?>" target="_blank" class="epix-action-btn" title="View live"><i data-lucide="external-link"></i></a>
                            <a href="<?php echo esc_url(epix_dash_url('chapters', 'edit', $pid)); ?>" class="epix-action-btn" title="Edit"><i data-lucide="edit-3"></i></a>
                            <button class="epix-action-btn epix-action-btn--danger js-delete" data-id="<?php echo $pid; ?>" title="Delete"><i data-lucide="trash-2"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endwhile; wp_reset_postdata(); else: ?>
                <tr><td colspan="5">
                    <div class="epix-card--empty" style="padding: 64px 20px;">
                        <div class="settings-card-icon" style="width:52px; height:52px;"><i data-lucide="layers"></i></div>
                        <p>No chapters found match your filters.</p>
                        <a href="<?php echo esc_url(epix_dash_url('chapters', 'add')); ?>" class="epix-btn epix-btn--primary">Upload First Chapter</a>
                    </div>
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="epix-pagination">
        <div style="font-size:12px; font-weight:700; color:var(--c-muted);">Showing <?php echo $query->post_count; ?> of <?php echo $query->found_posts; ?></div>
        <div style="display:flex; gap:8px;">
            <?php if ($paged > 1): ?>
                <a href="<?php echo esc_url(add_query_arg('paged', $paged - 1)); ?>" class="epix-page-btn"><i data-lucide="chevron-left"></i></a>
            <?php endif; ?>
            <?php if ($paged < $total_pages): ?>
                <a href="<?php echo esc_url(add_query_arg('paged', $paged + 1)); ?>" class="epix-page-btn"><i data-lucide="chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
lucide.createIcons();

document.getElementById('js-apply-filters').addEventListener('click', () => {
    const s = document.getElementById('js-search').value;
    const sid = document.getElementById('js-filter-series').value;
    const url = new URL(window.location.href);
    if (s) url.searchParams.set('s', s); else url.searchParams.delete('s');
    if (sid != 0) url.searchParams.set('series_id', sid); else url.searchParams.delete('series_id');
    url.searchParams.delete('paged');
    window.location.href = url.toString();
});

document.querySelectorAll('.js-delete').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!confirm('Delete this chapter?')) return;
        const id = this.dataset.id;
        jQuery.post(epixDash.ajaxUrl, { action:'epix_dash_delete_post', post_id:id, nonce:epixDash.nonce }, (res) => {
            if (res.success) {
                const row = document.getElementById('row-' + id);
                row.style.transition = 'opacity 0.2s, transform 0.2s';
                row.style.opacity = '0';
                row.style.transform = 'translateY(10px)';
                setTimeout(() => row.remove(), 250);
                epixToast('Chapter deleted.', 'success');
            } else epixToast('Error: ' + res.data, 'error');
        });
    });
});
</script>
