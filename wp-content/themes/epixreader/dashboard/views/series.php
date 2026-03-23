<?php
/**
 * Dashboard — Series List
 */
defined('ABSPATH') || exit;

$search   = sanitize_text_field($_GET['s'] ?? '');
$paged    = max(1, intval($_GET['paged'] ?? 1));
$per_page = 15;

$query = new WP_Query([
    'post_type'      => 'series',
    'posts_per_page' => $per_page,
    'paged'          => $paged,
    's'              => $search,
    'orderby'        => 'modified',
    'order'          => 'DESC',
]);
$total_pages = $query->max_num_pages;
?>
<!-- Filter & Search Toolbar -->
<div class="dash-header-wrap anim-in" style="margin-bottom: 24px;">
    <div class="dash-header-left">
        <div>
            <h1 class="dash-title">Series Library</h1>
            <p class="dash-subtitle">
                <?php echo $query->found_posts; ?> title<?php echo $query->found_posts !== 1 ? 's' : ''; ?> total
                <?php if ($search): ?> · Searching "<?php echo esc_html($search); ?>"<?php endif; ?>
            </p>
        </div>
    </div>
    <div class="dash-header-actions">
        <form action="<?php echo esc_url(site_url('/dashboard/series/')); ?>" method="get" class="epix-search">
            <i data-lucide="search"></i>
            <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search titles…">
        </form>
        <a href="<?php echo esc_url(epix_dash_url('series','add')); ?>" class="epix-btn epix-btn--primary">
            <i data-lucide="plus"></i> New Series
        </a>
    </div>
</div>

<!-- Series Table -->
<div class="epix-card anim-in" style="margin-top:24px;">
    <div class="epix-table-wrap">
        <table class="epix-table">
            <thead>
                <tr>
                    <th style="width:38%;">Series</th>
                    <th>Classification</th>
                    <th style="text-align:center;">Chapters</th>
                    <th style="text-align:center;">Views</th>
                    <th style="text-align:center;">Flags</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($query->have_posts()): while ($query->have_posts()): $query->the_post();
                $pid   = get_the_ID();
                $st    = wp_get_object_terms($pid, 'epix_status');
                $tt    = wp_get_object_terms($pid, 'epix_types');
                $chaps = function_exists('epix_get_chapter_count') ? epix_get_chapter_count($pid) : 0;
                $views = function_exists('epix_get_views')         ? (int)epix_get_views($pid)         : 0;
                $is_hot  = get_post_meta($pid,'_epix_is_hot',true);
                $is_nsfw = get_post_meta($pid,'_epix_is_nsfw',true);
                $is_proj = get_post_meta($pid,'_epix_is_project',true);
                $sslug   = $st ? $st[0]->slug : '';
                $bcls    = match(true) {
                    str_contains($sslug,'ongoing')  => 'epix-badge--ongoing',
                    str_contains($sslug,'complete') => 'epix-badge--completed',
                    str_contains($sslug,'hiatus')   => 'epix-badge--hiatus',
                    str_contains($sslug,'drop')     => 'epix-badge--dropped',
                    default => 'epix-badge--default',
                };
            ?>
            <tr id="row-<?php echo $pid; ?>">
                <td>
                    <div style="display:flex;align-items:center;gap:12px;">
                        <?php if (has_post_thumbnail()): ?>
                            <img src="<?php echo esc_url(get_the_post_thumbnail_url($pid,'thumbnail')); ?>" class="epix-thumb epix-thumb--cover">
                        <?php else: ?>
                            <div class="epix-thumb epix-thumb--cover" style="display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,0.04);color:rgba(255,255,255,0.1);">📖</div>
                        <?php endif; ?>
                        <div style="min-width:0;">
                            <a href="<?php echo esc_url(epix_dash_url('series','edit',$pid)); ?>"
                               style="font-size:14px;font-weight:700;color:#fff;text-decoration:none;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;transition:color 0.15s;"><?php the_title(); ?></a>
                            <div style="font-size:11px;color:var(--c-muted);margin-top:4px;display:flex;align-items:center;gap:6px;">
                                <i data-lucide="calendar" style="width:11px;height:11px;"></i>
                                <span><?php echo get_the_modified_date('M j, Y'); ?></span>
                                <span style="opacity:0.4;">·</span>
                                <span>ID <?php echo $pid; ?></span>
                            </div>
                        </div>
                    </div>
                </td>
                <td>
                    <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-start;">
                        <span class="epix-badge <?php echo $bcls; ?>"><?php echo $st ? esc_html($st[0]->name) : 'No Status'; ?></span>
                        <span class="epix-chip"><?php echo $tt ? esc_html($tt[0]->name) : 'No Type'; ?></span>
                    </div>
                </td>
                <td style="text-align:center;">
                    <span class="epix-badge epix-badge--default" style="min-width:32px; justify-content:center; font-weight:800;"><?php echo number_format($chaps); ?></span>
                </td>
                <td style="text-align:center;">
                    <span style="font-size:13px; font-weight:800; color:var(--c-primary);"><?php echo number_format($views); ?></span>
                </td>
                <td style="text-align:center;">
                    <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                        <?php if ($is_hot):  ?><span class="epix-flag epix-flag--hot"  title="Hot">🔥</span><?php endif; ?>
                        <?php if ($is_nsfw): ?><span class="epix-flag epix-flag--nsfw" title="NSFW">18</span><?php endif; ?>
                        <?php if ($is_proj): ?><span class="epix-flag epix-flag--proj" title="Project"><i data-lucide="star" style="width:12px;height:12px;"></i></span><?php endif; ?>
                        <?php if (!$is_hot && !$is_nsfw && !$is_proj): ?><span style="color:var(--c-muted);font-size:11px;">—</span><?php endif; ?>
                    </div>
                </td>
                <td style="text-align:right;">
                    <div class="epix-actions" style="justify-content:flex-end;">
                        <a href="<?php echo esc_url(get_permalink()); ?>" target="_blank" class="epix-action-btn" title="View live">
                            <i data-lucide="external-link"></i>
                        </a>
                        <a href="<?php echo esc_url(epix_dash_url('series','edit',$pid)); ?>" class="epix-action-btn" title="Edit">
                            <i data-lucide="edit-3"></i>
                        </a>
                        <button class="epix-action-btn epix-action-btn--danger js-delete" data-id="<?php echo $pid; ?>" title="Delete">
                            <i data-lucide="trash-2"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endwhile; wp_reset_postdata(); else: ?>
            <tr><td colspan="6">
                <div class="epix-card--empty" style="padding: 64px 20px;">
                    <div class="settings-card-icon" style="width:52px; height:52px;"><i data-lucide="book-open"></i></div>
                    <p><?php echo $search ? 'No titles match your search.' : 'Your series library is empty.'; ?></p>
                    <a href="<?php echo esc_url(epix_dash_url('series','add')); ?>" class="epix-btn epix-btn--primary">Create First Series</a>
                </div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="epix-pagination">
        <span style="font-size:12px;color:var(--c-muted);">Showing page <strong style="color:#fff;"><?php echo $paged; ?></strong> of <?php echo $total_pages; ?></span>
        <div style="display:flex;gap:8px;">
            <?php if ($paged > 1): ?>
            <a href="<?php echo esc_url(add_query_arg('paged',$paged-1)); ?>" class="epix-page-btn">
                <i data-lucide="chevron-left"></i>
            </a>
            <?php endif; ?>
            <?php if ($paged < $total_pages): ?>
            <a href="<?php echo esc_url(add_query_arg('paged',$paged+1)); ?>" class="epix-page-btn">
                <i data-lucide="chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
lucide.createIcons();
document.querySelectorAll('.js-delete').forEach(btn => {
    btn.addEventListener('click', function () {
        if (!confirm('Delete this series? Its chapters will become orphans.')) return;
        const id = this.dataset.id;
        jQuery.post(epixDash.ajaxUrl, { action:'epix_dash_delete_post', post_id:id, nonce:epixDash.nonce }, res => {
            if (res.success) {
                const row = document.getElementById('row-' + id);
                row.style.transition = 'opacity 0.2s, transform 0.2s';
                row.style.opacity = '0'; row.style.transform = 'translateX(16px)';
                setTimeout(() => row.remove(), 220);
                epixToast('Series deleted.', 'success');
            } else { epixToast('Error: ' + res.data, 'error'); }
        });
    });
});
</script>