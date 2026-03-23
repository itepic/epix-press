<?php
/**
 * Dashboard Scans View — Tailwind Version
 */
defined('ABSPATH') || exit;

$all_scans = get_posts(['post_type' => 'epix_scan', 'posts_per_page' => 24, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);
$all_users = get_users(['orderby' => 'display_name', 'order' => 'ASC']);
$nonce     = wp_create_nonce('epix_dash_nonce');
?>

<!-- Page Header -->
<div class="dash-header-wrap anim-in" style="margin-bottom: 24px;">
    <div class="dash-header-left">
        <div>
            <h1 class="dash-title">Scan Teams</h1>
            <p class="dash-subtitle">Manage translation groups and their staff members.</p>
        </div>
    </div>
    <div class="dash-header-actions">
        <a href="<?php echo esc_url(epix_dash_url('scans', 'add')); ?>" class="epix-btn epix-btn--primary">
            <i data-lucide="plus"></i> New Team
        </a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 anim-in">
    <?php foreach ($all_scans as $scan):
        $members = epix_get_scan_members($scan->ID);
        $thumb   = get_the_post_thumbnail_url($scan->ID, 'thumbnail');
    ?>
    <div class="epix-card group" id="scan-<?php echo $scan->ID; ?>" style="display:flex; flex-direction:column;">
        <div style="padding:20px; border-bottom:1px solid var(--c-border); display:flex; align-items:center; gap:16px; background:rgba(255,255,255,0.01);">
            <div class="epix-thumb" style="width:48px; height:48px; border-radius:12px; flex-shrink:0;">
                <?php if ($thumb): ?>
                    <img src="<?php echo esc_url($thumb); ?>" style="width:100%; height:100%; object-fit:cover;">
                <?php else: ?>
                    <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; background:rgba(255,255,255,0.04); color:rgba(255,255,255,0.1);"><i data-lucide="users"></i></div>
                <?php endif; ?>
            </div>
            <div style="min-width:0; flex:1;">
                <h2 style="font-size:16px; font-weight:800; color:#fff; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo esc_html($scan->post_title); ?></h2>
                <div style="font-size:10px; font-weight:800; color:var(--c-muted); text-transform:uppercase; margin-top:2px;"><?php echo count($members); ?> Members</div>
            </div>
            <a href="<?php echo esc_url(epix_dash_url('scans', 'edit', $scan->ID)); ?>" class="epix-action-btn"><i data-lucide="edit-3"></i></a>
        </div>
        
        <div style="flex:1; padding:20px; display:flex; flex-direction:column; gap:12px;">
            <?php if ($members): ?>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <?php foreach (array_slice($members, 0, 5) as $m):
                    $staff_label = [
                        'leader' => ['label' => 'Leader', 'cls' => 'epix-badge--hiatus'], // Use hiatus for gold-ish
                        'deputy' => ['label' => 'Deputy', 'cls' => 'epix-badge--completed'], // Use completed for blue-ish
                        'member' => ['label' => 'Member', 'cls' => 'epix-badge--default'],
                    ][$m['staff_role']] ?? ['label' => $m['staff_role'], 'cls' => 'epix-badge--default'];
                ?>
                <div style="display:flex; align-items:center; justify-content:between;">
                    <div style="display:flex; align-items:center; gap:10px; min-width:0; flex:1;">
                        <div class="epix-avatar" style="width:26px; height:26px;">
                            <?php echo get_avatar($m['user']->ID, 26, '', '', ['class' => 'epix-avatar']); ?>
                        </div>
                        <span style="font-size:12px; font-weight:700; color:var(--c-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo esc_html($m['user']->display_name); ?></span>
                    </div>
                    <span class="epix-badge <?php echo $staff_label['cls']; ?>" style="font-size:9px; height:18px; line-height:1;"><?php echo $staff_label['label']; ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (count($members) > 5): ?>
                    <p style="font-size:10px; color:var(--c-muted); text-align:center; padding-top:8px; font-weight:800; opacity:0.5;">+<?php echo count($members) - 5; ?> more members</p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="epix-card--empty" style="padding:32px 10px; border-style:dashed; opacity:0.6;">
                <i data-lucide="user-plus" style="width:24px; height:24px; margin-bottom:8px;"></i>
                <span style="font-size:10px; font-weight:800; text-transform:uppercase;">No Members</span>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php if (empty($all_scans)): ?>
    <div class="md:col-span-2 xl:col-span-3">
        <div class="epix-card--empty" style="padding: 64px 20px;">
            <div class="settings-card-icon" style="width:64px; height:64px;"><i data-lucide="users"></i></div>
            <h3 style="font-size:18px; font-weight:800; color:#fff; margin-bottom:8px;">No Scan Teams Found</h3>
            <p>Create a team to start assigning chapters and managing staff.</p>
            <a href="<?php echo esc_url(epix_dash_url('scans', 'add')); ?>" class="epix-btn epix-btn--primary" style="margin-top:24px;">Create First Team</a>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>lucide.createIcons();</script>

<script>lucide.createIcons();</script>
