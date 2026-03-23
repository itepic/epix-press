<?php

/**
 * Dashboard Scans Form — Redesigned to match Series form style
 */
defined('ABSPATH') || exit;

$post_id = $post_id ?? 0;
$is_edit = ($action === 'edit' && $post_id > 0);
$post    = $is_edit ? get_post($post_id) : null;

$title      = $is_edit ? $post->post_title   : '';
$content    = $is_edit ? $post->post_content : '';
$logo_id    = $is_edit ? get_post_thumbnail_id($post_id) : 0;
$logo_url   = $logo_id ? get_the_post_thumbnail_url($post_id, 'medium') : '';
$cover_id   = $is_edit ? (get_post_meta($post_id, '_epix_scan_cover_id', true) ?: 0) : 0;
$cover_url  = $cover_id ? wp_get_attachment_image_url($cover_id, 'large') : '';

$website    = $is_edit ? get_post_meta($post_id, '_epix_scan_website', true) : '';
$discord    = $is_edit ? get_post_meta($post_id, '_epix_scan_discord', true) : '';
$twitter    = $is_edit ? get_post_meta($post_id, '_epix_scan_twitter', true) : '';
$status     = $is_edit ? get_post_meta($post_id, '_epix_scan_status',  true) : 'active';
$founded    = $is_edit ? get_post_meta($post_id, '_epix_scan_founded', true) : '';

$members_meta = $is_edit ? (get_post_meta($post_id, '_epix_scan_members', true) ?: []) : [];
$staff_roles  = epix_get_team_staff_roles();
$tech_roles   = epix_get_scan_member_roles();

$all_users = get_users(['number' => 100, 'orderby' => 'display_name', 'order' => 'ASC']);

$page_heading = $is_edit ? 'Edit Team' : 'New Team';
$nonce = wp_create_nonce('epix_dash_nonce');
?>

<!-- Page header -->
<div class="dash-header-wrap anim-in">
    <div class="dash-header-left">
        <a href="<?php echo esc_url(epix_dash_url('scans')); ?>" class="dash-back-btn">
            <i data-lucide="arrow-left"></i>
        </a>
        <div>
            <h1 class="dash-title"><?php echo esc_html($page_heading); ?></h1>
            <?php if ($is_edit): ?>
                <p class="dash-subtitle">Editing team ID #<?php echo $post_id; ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($is_edit): ?>
        <div class="dash-header-actions">
            <a href="<?php echo get_permalink($post_id); ?>" target="_blank" class="epix-btn epix-btn--accent">
                <i data-lucide="external-link"></i> View Live
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Form grid -->
<form id="epix-scan-form">
    <input type="hidden" name="post_id" value="<?php echo (int) $post_id; ?>">
    <input type="hidden" name="action" value="epix_dash_save_scan">
    <input type="hidden" name="nonce" value="<?php echo $nonce; ?>">

    <div class="settings-grid settings-grid--main">

        <!-- ── Left column ── -->
        <div class="settings-col-left">

            <!-- Group Profile -->
            <div class="epix-card settings-card anim-in">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="color:#2dd4bf; background:rgba(45,212,191,0.1);">
                        <i data-lucide="info"></i>
                    </div>
                    <h2 class="settings-card-title">Group Profile</h2>
                </div>

                <div class="settings-field-group">
                    <label class="epix-label">Group Name <span style="color:var(--c-danger);">*</span></label>
                    <input type="text" name="title" required class="epix-input epix-input--lg"
                        value="<?php echo esc_attr($title); ?>"
                        placeholder="e.g. Valbun Scans">
                </div>

                <div class="settings-field-group">
                    <label class="epix-label">Mission / Description</label>
                    <textarea name="content" rows="6" class="epix-textarea"
                        placeholder="Describe your group's focus and quality standards..."><?php echo esc_textarea($content); ?></textarea>
                </div>
            </div>

            <!-- Staff Management -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="color:#f59e0b; background:rgba(245,158,11,0.1);">
                        <i data-lucide="users"></i>
                    </div>
                    <h2 class="settings-card-title">Staff Management</h2>
                </div>

                <div id="members-list" style="display:flex; flex-direction:column; gap:16px;">
                    <?php if (empty($members_meta)): ?>
                        <div id="no-members-state" class="epix-card--empty"
                            style="padding:40px; border:1px dashed var(--c-border); border-radius:16px;">
                            <i data-lucide="users"
                                style="width:40px; height:40px; opacity:0.1; margin-bottom:12px;"></i>
                            <p style="font-size:12px; font-weight:600; color:rgba(255,255,255,0.3);">
                                No staff members assigned yet.
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($members_meta as $idx => $m):
                        $selected_uid    = (int)   ($m['member_id'] ?? 0);
                        $selected_srole  = (string) ($m['staff_role'] ?? 'member');
                        $selected_troles = (array)  ($m['roles'] ?? []);
                    ?>
                        <div class="member-row epix-card" style="padding:20px; margin:0;">
                            <div class="settings-field-row">
                                <div class="settings-field-group">
                                    <label class="epix-label">Member</label>
                                    <select name="members[<?php echo $idx; ?>][member_id]"
                                        class="user-select-tom">
                                        <?php if ($selected_uid):
                                            $u = get_userdata($selected_uid);
                                            if ($u): ?>
                                                <option value="<?php echo $u->ID; ?>" selected>
                                                    <?php echo esc_html($u->display_name); ?>
                                                </option>
                                        <?php endif;
                                        endif; ?>
                                        <?php foreach ($all_users as $u): ?>
                                            <option value="<?php echo $u->ID; ?>"
                                                <?php selected($selected_uid, $u->ID); ?>>
                                                <?php echo esc_html($u->display_name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="settings-field-group">
                                    <label class="epix-label">Position / Role</label>
                                    <select name="members[<?php echo $idx; ?>][staff_role]" class="epix-input">
                                        <?php foreach ($staff_roles as $rk => $rv): ?>
                                            <option value="<?php echo $rk; ?>"
                                                <?php selected($selected_srole, $rk); ?>>
                                                <?php echo esc_html($rv); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="settings-field-group" style="margin-top:16px;">
                                <label class="epix-label">Technical Skillset</label>
                                <div class="genre-grid">
                                    <?php foreach ($tech_roles as $tk => $tv):
                                        $checked = in_array($tk, $selected_troles); ?>
                                        <label class="genre-pill">
                                            <input type="checkbox"
                                                name="members[<?php echo $idx; ?>][roles][]"
                                                value="<?php echo $tk; ?>"
                                                <?php checked($checked); ?>>
                                            <div class="pill-inner"><?php echo esc_html($tv); ?></div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div style="margin-top:12px; display:flex; justify-content:flex-end;">
                                <button type="button" class="remove-member-btn epix-btn epix-btn--ghost epix-btn--sm"
                                    style="color:var(--c-danger); border-color:rgba(239,68,68,0.2);">
                                    <i data-lucide="trash-2"></i> Remove
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="margin-top:16px;">
                    <button type="button" id="add-member-row"
                        class="epix-btn epix-btn--ghost epix-btn--sm epix-btn--full"
                        style="border-style:dashed;">
                        <i data-lucide="user-plus"></i> Add Team Member
                    </button>
                </div>
            </div>

            <!-- Online Presence -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="color:#8b5cf6; background:rgba(139,92,246,0.1);">
                        <i data-lucide="globe"></i>
                    </div>
                    <h2 class="settings-card-title">Online Presence</h2>
                </div>

                <div class="settings-field-row">
                    <div class="settings-field-group">
                        <label class="epix-label">Official Website</label>
                        <input type="url" name="website" class="epix-input"
                            value="<?php echo esc_attr($website); ?>"
                            placeholder="https://yoursite.com">
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label">Discord Invite</label>
                        <input type="url" name="discord" class="epix-input"
                            value="<?php echo esc_attr($discord); ?>"
                            placeholder="https://discord.gg/...">
                    </div>
                </div>

                <div class="settings-field-group" style="margin-top:16px;">
                    <label class="epix-label">Twitter / X</label>
                    <input type="text" name="twitter" class="epix-input"
                        value="<?php echo esc_attr($twitter); ?>"
                        placeholder="@handle">
                </div>
            </div>

        </div>

        <!-- ── Right column ── -->
        <div class="settings-col-right sticky-top">

            <!-- Save -->
            <div class="epix-card settings-card anim-in">
                <button type="submit" id="save-btn" class="epix-btn epix-btn--primary epix-btn--full">
                    <i data-lucide="save"></i>
                    <?php echo $is_edit ? 'Update Team' : 'Create Team'; ?>
                </button>
                <div style="margin-top:12px;">
                    <a href="<?php echo esc_url(epix_dash_url('scans')); ?>"
                        class="epix-btn epix-btn--ghost epix-btn--sm epix-btn--full">
                        Discard Changes
                    </a>
                </div>
            </div>

            <!-- Branding -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="color:#ec4899; background:rgba(236,72,153,0.1);">
                        <i data-lucide="palette"></i>
                    </div>
                    <h2 class="settings-card-title">Branding</h2>
                </div>

                <!-- Logo -->
                <div class="settings-field-group">
                    <label class="epix-label">Group Logo (1:1)</label>
                    <div id="logo-preview-wrap" class="media-preview-box logo-preview" onclick="selectLogo()">
                        <?php if ($logo_url): ?>
                            <img src="<?php echo esc_url($logo_url); ?>">
                            <button type="button" class="remove-media-btn" data-type="logo" onclick="event.stopPropagation(); removeMedia('logo')">
                                <i data-lucide="x"></i>
                            </button>
                        <?php else: ?>
                            <div class="media-placeholder">
                                <i data-lucide="camera"></i>
                                <span>Upload Logo</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <input type="hidden" name="logo_id" id="logo_id" value="<?php echo $logo_id; ?>">
                </div>

                <div class="epix-divider"></div>

                <!-- Banner -->
                <div class="settings-field-group">
                    <label class="epix-label">Banner Image (Wide)</label>
                    <div id="cover-preview-wrap" class="media-preview-box cover-preview" onclick="selectCover()">
                        <?php if ($cover_url): ?>
                            <img src="<?php echo esc_url($cover_url); ?>">
                            <button type="button" class="remove-media-btn" data-type="cover" onclick="event.stopPropagation(); removeMedia('cover')">
                                <i data-lucide="x"></i>
                            </button>
                        <?php else: ?>
                            <div class="media-placeholder">
                                <i data-lucide="image"></i>
                                <span>Upload Banner</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <input type="hidden" name="cover_id" id="cover_id" value="<?php echo $cover_id; ?>">
                </div>
            </div>

            <!-- Status -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-field-group">
                    <label class="epix-label">Team Status</label>
                    <div class="pill-grid">
                        <?php
                        $statuses = [
                            'active'   => 'Active',
                            'inactive' => 'Inactive',
                            'hiatus'   => 'Hiatus',
                        ];
                        foreach ($statuses as $skey => $slabel): ?>
                            <label class="radio-pill">
                                <input type="radio" name="status"
                                    value="<?php echo $skey; ?>"
                                    <?php checked($status, $skey); ?>>
                                <div class="rpill">
                                    <span class="dot"></span>
                                    <span><?php echo $slabel; ?></span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</form>

<!-- Member Row Template -->
<script type="text/template" id="member-row-tpl">
    <div class="member-row epix-card" style="padding:20px; margin:0; animation: epix-fade-in 0.2s ease-out;">
        <div class="settings-field-row">
            <div class="settings-field-group">
                <label class="epix-label">Member</label>
                <select name="members[{{IDX}}][member_id]" class="user-select-tom">
                    <option value="">Search user...</option>
                    <?php foreach ($all_users as $u): ?>
                        <option value="<?php echo $u->ID; ?>"><?php echo esc_html($u->display_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="settings-field-group">
                <label class="epix-label">Position / Role</label>
                <select name="members[{{IDX}}][staff_role]" class="">
                    <?php foreach ($staff_roles as $rk => $rv): ?>
                        <option value="<?php echo $rk; ?>"><?php echo esc_html($rv); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="settings-field-group" style="margin-top:16px;">
            <label class="epix-label">Technical Skillset</label>
            <div class="genre-grid">
                <?php foreach ($tech_roles as $tk => $tv):
                    $checked = in_array($tk, $selected_troles); ?>
                    <label class="genre-pill">
                        <input type="checkbox"
                            name="members[<?php echo $idx; ?>][roles][]"
                            value="<?php echo $tk; ?>"
                            <?php checked($checked); ?>>
                        <div class="pill-inner"><?php echo esc_html($tv); ?></div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="margin-top:12px; display:flex; justify-content:flex-end;">
            <button type="button" class="remove-member-btn epix-btn epix-btn--ghost epix-btn--sm"
                style="color:var(--c-danger); border-color:rgba(239,68,68,0.2);">
                <i data-lucide="trash-2"></i> Remove
            </button>
        </div>
    </div>
</script>

<style>
    .logo-preview {
        aspect-ratio: 1/1;
        max-width: 160px;
    }

    .cover-preview {
        aspect-ratio: 21/9;
    }
</style>

<script>
    lucide.createIcons();

    // ── Member Repeater ─────────────────────────────────────────────
    const initUserSelect = (el) => {
        new TomSelect(el, {
            valueField: 'id',
            labelField: 'text',
            searchField: 'text',
            load: function(query, callback) {
                if (!query.length) return callback();
                jQuery.post(epixDash.ajaxUrl, {
                    action: 'epix_dash_search_users',
                    nonce: epixDash.nonce,
                    q: query
                }, res => callback(res.data || [])).fail(() => callback());
            },
            onChange: function(value) {
                if (!value) return;
                let count = 0;
                document.querySelectorAll('.user-select-tom').forEach(sel => {
                    if (sel.value === value) count++;
                });
                if (count > 1) {
                    epixToast('This user is already added to the team.', 'error');
                    this.setValue('', true);
                }
            }
        });
    };

    document.querySelectorAll('.user-select-tom').forEach(el => initUserSelect(el));

    document.getElementById('add-member-row').addEventListener('click', () => {
        document.getElementById('no-members-state')?.remove();

        const idx = document.querySelectorAll('.member-row').length;
        let tpl = document.getElementById('member-row-tpl').innerHTML;
        tpl = tpl.replace(/\{\{IDX\}\}/g, idx);

        const wrap = document.getElementById('members-list');
        const div = document.createElement('div');
        div.innerHTML = tpl.trim();
        const row = div.firstElementChild;
        wrap.appendChild(row);
        lucide.createIcons();
        initUserSelect(row.querySelector('.user-select-tom'));
    });

    document.addEventListener('click', e => {
        if (e.target.closest('.remove-member-btn')) {
            const row = e.target.closest('.member-row');
            row.style.opacity = '0';
            row.style.transform = 'translateX(12px)';
            row.style.transition = 'all 0.2s';
            setTimeout(() => {
                row.remove();
                if (!document.querySelectorAll('.member-row').length) {
                    const empty = document.createElement('div');
                    empty.id = 'no-members-state';
                    empty.className = 'epix-card--empty';
                    empty.style.cssText = 'padding:40px; border:1px dashed var(--c-border); border-radius:16px;';
                    empty.innerHTML = `
                    <i data-lucide="users" style="width:40px;height:40px;opacity:0.1;margin-bottom:12px;"></i>
                    <p style="font-size:12px;font-weight:600;color:rgba(255,255,255,0.3);">No staff members assigned yet.</p>`;
                    document.getElementById('members-list').appendChild(empty);
                    lucide.createIcons();
                }
            }, 200);
        }
    });

    // ── Form Submit ─────────────────────────────────────────────────
    document.getElementById('epix-scan-form').addEventListener('submit', e => {
        e.preventDefault();
        const btn = document.getElementById('save-btn');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" style="width:17px;height:17px;" class="spin"></i> Saving...';
        lucide.createIcons();
        const spinner = btn.querySelector('[data-lucide="loader-2"]');
        if (spinner) spinner.style.animation = 'spin 0.8s linear infinite';

        jQuery.post(epixDash.ajaxUrl, jQuery(e.target).serialize(), res => {
            if (res.success) {
                epixToast('Team saved! Redirecting…', 'success');
                setTimeout(() => window.location.href = '<?php echo esc_js(epix_dash_url('scans')); ?>', 1500);
            } else {
                epixToast('Error: ' + (res.data || 'Unknown error'), 'error');
                btn.disabled = false;
                btn.innerHTML = orig;
                lucide.createIcons();
            }
        });
    });

    // Spin keyframe
    const style = document.createElement('style');
    style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(style);
</script>