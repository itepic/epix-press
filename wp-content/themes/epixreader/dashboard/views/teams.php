<?php
/**
 * Dashboard Teams View
 */

defined('ABSPATH') || exit;

$users = get_users([
    'role__in' => ['administrator', 'editor', 'author'],
    'orderby'  => 'post_count',
    'order'    => 'DESC'
]);

$nonce = wp_create_nonce('epix_dash_nonce');
?>

<!-- Page Header -->
<div class="dash-header-wrap anim-in" style="margin-bottom: 24px;">
    <div class="dash-header-left">
        <div>
            <h1 class="dash-title">Team Management</h1>
            <p class="dash-subtitle">Manage administrators, editors, and contributing staff.</p>
        </div>
    </div>
    <div class="dash-header-actions">
        <button id="add-member-btn" class="epix-btn epix-btn--primary">
            <i data-lucide="user-plus"></i> Invite Member
        </button>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 anim-in">
    <?php foreach ($users as $user): 
        $roles = $user->roles;
        $role_name = !empty($roles) ? ucfirst($roles[0]) : 'Member';
        $post_count = count_user_posts($user->ID, ['series', 'chapter']);
    ?>
    <div class="epix-card" style="padding: 24px;">
        <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
            <div class="epix-avatar" style="width: 56px; height: 56px;">
                <?php echo get_avatar($user->ID, 56, '', '', ['class' => 'epix-avatar']); ?>
            </div>
            <div>
                <div style="font-weight: 800; font-size: 18px; color: #fff;"><?php echo $user->display_name; ?></div>
                <div style="font-size: 11px; color: var(--c-primary); font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 2px;"><?php echo $role_name; ?></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 16px; background: rgba(255,255,255,0.02); border: 1px solid var(--c-border); border-radius: 16px; margin-bottom: 20px;">
            <div>
                <div style="font-size: 10px; font-weight: 800; color: var(--c-muted); text-transform: uppercase;">Contributions</div>
                <div style="font-weight: 700; color: #fff; margin-top: 4px; font-size: 13px;"><?php echo $post_count; ?> Posts</div>
            </div>
            <div>
                <div style="font-size: 10px; font-weight: 800; color: var(--c-muted); text-transform: uppercase;">Since</div>
                <div style="font-weight: 700; color: #fff; margin-top: 4px; font-size: 13px;"><?php echo date('M Y', strtotime($user->user_registered)); ?></div>
            </div>
        </div>

        <div style="display: flex; gap: 8px;">
            <a href="<?php echo admin_url('user-edit.php?user_id=' . $user->ID); ?>" class="epix-btn epix-btn--ghost" style="flex: 1; height: 36px; font-size: 11px;">
                <i data-lucide="settings" style="width: 14px;"></i> Edit Profile
            </a>
            <?php if ($user->ID !== get_current_user_id()): ?>
                <button class="remove-member epix-btn epix-btn--ghost" data-id="<?php echo $user->ID; ?>" style="width: 36px; height: 36px; padding: 0; color: var(--c-hiatus);">
                    <i data-lucide="user-x" style="width: 14px;"></i>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Invite Member Modal -->
<div id="add-member-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(12px); z-index: 9999; align-items: center; justify-content: center; padding: 20px;">
    <div class="epix-card anim-in" style="width: 100%; max-width: 450px; padding: 40px; text-align: center;">
        <div class="settings-card-icon" style="width: 64px; height: 64px; margin: 0 auto 24px;"><i data-lucide="user-plus"></i></div>
        <h3 style="font-size: 20px; font-weight: 800; color: #fff; margin-bottom: 12px;">Invite New Member</h3>
        <p style="color: var(--c-muted); font-size: 13px; line-height: 1.6; margin-bottom: 32px;">For security, member registration is handled through WordPress Core. This will redirect you to the standard user creation page.</p>
        
        <div style="display: flex; gap: 12px;">
            <button id="close-member-modal" class="epix-btn epix-btn--ghost" style="flex: 1; height: 48px;">Cancel</button>
            <a href="<?php echo admin_url('user-new.php'); ?>" class="epix-btn epix-btn--primary" style="flex: 1; height: 48px;">Proceed</a>
        </div>
    </div>
</div>

<script>
lucide.createIcons();

jQuery('#add-member-btn').on('click', () => jQuery('#add-member-modal').css('display', 'flex'));
jQuery('#close-member-modal').on('click', () => jQuery('#add-member-modal').hide());

jQuery('.remove-member').on('click', function() {
    if (!confirm('Are you sure you want to remove this member?')) return;
    const id = jQuery(this).data('id');
    const card = jQuery(this).closest('.epix-card');
    
    jQuery.post('<?php echo admin_url('admin-ajax.php'); ?>', {
        action: 'epix_dash_delete_user',
        user_id: id,
        nonce: '<?php echo $nonce; ?>'
    }, function(res) {
        if (res.success) {
            epixToast('Member removed successfully!', 'success');
            card.fadeOut(300, function() { jQuery(this).remove(); });
        } else {
            epixToast(res.data || 'Failed to remove member', 'error');
        }
    });
});
</script>
