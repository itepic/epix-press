<?php
/**
 * Dashboard Creators View — Tailwind Version
 */
defined('ABSPATH') || exit;

$creator_types = [
    'epix_author'     => ['label' => 'Authors',     'icon' => '✍️', 'l_icon' => 'user-pen'],
    'epix_artist'     => ['label' => 'Artists',      'icon' => '🎨', 'l_icon' => 'palette'],
    'epix_studio'     => ['label' => 'Studios',      'icon' => '🏢', 'l_icon' => 'building'],
    'epix_publisher'  => ['label' => 'Publishers',   'icon' => '📢', 'l_icon' => 'megaphone'],
    'epix_translator' => ['label' => 'Translators',  'icon' => '🌐', 'l_icon' => 'languages'],
];

$tab = sanitize_key($_GET['tab'] ?? 'epix_author');
if (!isset($creator_types[$tab])) $tab = 'epix_author';

$paged  = max(1, intval($_GET['paged'] ?? 1));
$posts  = get_posts(['post_type' => $tab, 'posts_per_page' => 30, 'paged' => $paged, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);
$nonce  = wp_create_nonce('epix_dash_nonce');
?>

<!-- Page Header -->
<div class="dash-header-wrap anim-in" style="margin-bottom: 24px;">
    <div class="dash-header-left">
        <div>
            <h1 class="dash-title">Creators</h1>
            <p class="dash-subtitle">Manage contributors, publishers, and studios.</p>
        </div>
    </div>
    <div class="dash-header-actions">
        <a href="<?php echo esc_url(admin_url('post-new.php?post_type=' . $tab)); ?>" class="epix-btn epix-btn--primary">
            <i data-lucide="plus"></i> Add <?php echo esc_html(rtrim($creator_types[$tab]['label'], 's')); ?>
        </a>
    </div>
</div>

<!-- Type Tabs -->
<div class="settings-tabs anim-in" style="margin-bottom: 24px;">
    <?php foreach ($creator_types as $slug => $info): 
        $count = wp_count_posts($slug)->publish;
        $active = ($tab === $slug) ? 'active' : '';
    ?>
    <a href="<?php echo esc_url(add_query_arg('tab', $slug, epix_dash_url('creators'))); ?>" class="tab-link <?php echo $active; ?>">
        <span><?php echo $info['icon']; ?></span>
        <span><?php echo esc_html($info['label']); ?></span>
        <span style="opacity:0.5; font-size:10px;"><?php echo $count; ?></span>
    </a>
    <?php endforeach; ?>
</div>

<div class="epix-card anim-in">
    <div class="epix-table-wrap">
        <table class="epix-table">
            <thead>
                <tr>
                    <th>Creator Profile</th>
                    <th style="text-align:center;">Linked Titles</th>
                    <th>Added Date</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($posts): foreach ($posts as $p):
                    $type_key = str_replace('epix_', '', $tab);
                    $linked   = epix_get_creator_series($p->ID, $type_key, 6);
                ?>
                <tr id="row-<?php echo $p->ID; ?>">
                    <td>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <?php if (has_post_thumbnail($p->ID)): ?>
                                <?php echo get_the_post_thumbnail($p->ID, 'thumbnail', ['class' => 'epix-avatar']); ?>
                            <?php else: ?>
                                <div class="epix-avatar" style="display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,0.04);color:rgba(255,255,255,0.1);"><i data-lucide="<?php echo $creator_types[$tab]['l_icon']; ?>" style="width:14px;height:14px;"></i></div>
                            <?php endif; ?>
                            <div>
                                <h3 style="font-size:14px; font-weight:700; color:#fff;"><?php echo esc_html($p->post_title); ?></h3>
                                <div style="font-size:10px; color:var(--c-muted); text-transform:uppercase; font-weight:800; margin-top:2px;">ID: <?php echo $p->ID; ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="text-align:center;">
                        <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:6px;max-width:300px;margin:0 auto;">
                            <?php if ($linked): foreach (array_slice($linked, 0, 3) as $ls): ?>
                                <a href="<?php echo esc_url(epix_dash_url('series', 'edit', $ls->ID)); ?>" class="epix-chip" style="font-size:11px;"><?php echo esc_html($ls->post_title); ?></a>
                            <?php endforeach; if (count($linked) > 3): ?>
                                <span style="font-size:11px; color:var(--c-muted); font-weight:700;">+<?php echo count($linked) - 3; ?></span>
                            <?php endif; else: ?>
                                <span style="font-size:11px; color:var(--c-muted); font-style:italic;">None</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><span style="font-size:11px; font-weight:700; color:var(--c-muted); text-transform:uppercase;"><?php echo get_the_date('M j, Y', $p->ID); ?></span></td>
                    <td style="text-align:right;">
                        <div class="epix-actions" style="justify-content:flex-end;">
                            <a href="<?php echo esc_url(get_edit_post_link($p->ID)); ?>" class="epix-action-btn" title="Edit Profile"><i data-lucide="external-link"></i></a>
                            <button class="epix-action-btn epix-action-btn--danger js-delete" data-id="<?php echo $p->ID; ?>" title="Delete"><i data-lucide="trash-2"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="4">
                    <div class="epix-card--empty" style="padding: 64px 20px;">
                        <div class="settings-card-icon" style="width:52px; height:52px;"><i data-lucide="<?php echo $creator_types[$tab]['l_icon']; ?>"></i></div>
                        <p>No contributors found in this category.</p>
                        <a href="<?php echo esc_url(admin_url('post-new.php?post_type=' . $tab)); ?>" class="epix-btn epix-btn--primary">Add First Creator</a>
                    </div>
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
lucide.createIcons();
document.querySelectorAll('.js-delete').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!confirm('Permanently delete this creator record?')) return;
        const id = this.dataset.id;
        jQuery.post(epixDash.ajaxUrl, { action:'epix_dash_delete_post', post_id:id, nonce:epixDash.nonce }, (res) => {
            if (res.success) {
                const row = document.getElementById('row-' + id);
                row.style.transition = 'opacity 0.2s, transform 0.2s';
                row.style.opacity = '0';
                row.style.transform = 'translateY(10px)';
                setTimeout(() => row.remove(), 250);
                epixToast('Creator deleted.', 'success');
            } else epixToast('Error: ' + res.data, 'error');
        });
    });
});
</script>
