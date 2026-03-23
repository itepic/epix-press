<?php

/**
 * Dashboard Series Form — Enhanced UI
 */
defined('ABSPATH') || exit;

$is_edit = ($action === 'edit' && $post_id > 0);
$post = $is_edit ? get_post($post_id) : null;

$meta = [
    'year' => $is_edit ? get_post_meta($post_id, '_epix_year', true) : '',
    'score' => $is_edit ? (get_post_meta($post_id, '_epix_score', true) ?: '0.0') : '0.0',
    'serialization' => $is_edit ? get_post_meta($post_id, '_epix_serialization', true) : '',

    'mu_id' => $is_edit ? get_post_meta($post_id, '_epix_mu_id', true) : '',
    'is_hot' => $is_edit ? get_post_meta($post_id, '_epix_is_hot', true) : '0',
    'is_project' => $is_edit ? get_post_meta($post_id, '_epix_is_project', true) : '0',
    'is_nsfw' => $is_edit ? get_post_meta($post_id, '_epix_is_nsfw', true) : '0',
    'alt_titles' => $is_edit ? (get_post_meta($post_id, '_epix_alternative_titles', true) ?: []) : [],
];

$selected_status = $is_edit ? wp_get_object_terms($post_id, 'epix_status', ['fields' => 'ids']) : [];
$selected_type = $is_edit ? wp_get_object_terms($post_id, 'epix_types', ['fields' => 'ids']) : [];
$selected_genres = $is_edit ? wp_get_object_terms($post_id, 'epix_genres', ['fields' => 'ids']) : [];

$all_status = get_terms(['taxonomy' => 'epix_status', 'hide_empty' => false]);
$all_types = get_terms(['taxonomy' => 'epix_types', 'hide_empty' => false]);
$all_genres = get_terms(['taxonomy' => 'epix_genres', 'hide_empty' => false]);

$page_heading = $is_edit ? 'Edit Series' : 'New Series';
$nonce = wp_create_nonce('epix_dash_nonce');

$selected_authors = $is_edit ? (get_post_meta($post_id, '_epix_series_authors', true) ?: []) : [];
$selected_artists = $is_edit ? (get_post_meta($post_id, '_epix_series_artists', true) ?: []) : [];
$selected_studios = $is_edit ? (get_post_meta($post_id, '_epix_series_studios', true) ?: []) : [];

// Teams (Current & Past)
$selected_current_teams = $is_edit ? (get_post_meta($post_id, '_epix_series_current_teams', true) ?: []) : [];
$selected_past_teams = $is_edit ? (get_post_meta($post_id, '_epix_series_past_teams', true) ?: []) : [];

$poster_id = $is_edit ? get_post_thumbnail_id($post_id) : 0;
$poster_url = $poster_id ? get_the_post_thumbnail_url($post_id, 'medium') : '';
$cover_id = $is_edit ? (get_post_meta($post_id, '_epix_series_cover_id', true) ?: 0) : 0;
$cover_url = $cover_id ? wp_get_attachment_image_url($cover_id, 'large') : '';
$gallery_ids = $is_edit ? (get_post_meta($post_id, '_epix_series_gallery', true) ?: []) : [];
$gallery_images = [];
if ($gallery_ids) {
    foreach ($gallery_ids as $gid) {
        $url = wp_get_attachment_image_url($gid, 'thumbnail');
        if ($url)
            $gallery_images[] = ['id' => $gid, 'url' => $url];
    }
}

/**
 * 💡 Initial Data Fetching for better UX
 * We fetch recent items so the user doesn't see an empty select.
 */
function epix_get_recent_posts(string $post_type, int $count = 10): array
{
    $posts = get_posts([
        'post_type' => $post_type,
        'posts_per_page' => $count,
        'orderby' => 'date',
        'order' => 'DESC',
        'post_status' => 'publish',
        'fields' => 'ids'
    ]);
    $res = [];
    foreach ($posts as $id) {
        $res[] = ['id' => $id, 'text' => get_the_title($id)];
    }
    return $res;
}

// Helper to get post names for initial display
function epix_get_post_names(array $ids): array
{
    $res = [];
    foreach ($ids as $id) {
        $p = get_post($id);
        if ($p)
            $res[] = ['id' => $id, 'text' => $p->post_title];
    }
    return $res;
}

$recent_authors = epix_get_recent_posts('epix_author');
$recent_artists = epix_get_recent_posts('epix_artist');
$recent_studios = epix_get_recent_posts('epix_studio');
$recent_scans = epix_get_recent_posts('epix_scan');

$init_authors = epix_get_post_names($selected_authors);
$init_artists = epix_get_post_names($selected_artists);
$init_studios = epix_get_post_names($selected_studios);
$init_current_teams = epix_get_post_names($selected_current_teams);
$init_past_teams = epix_get_post_names($selected_past_teams);
?>

<!-- Page header -->
<div class="dash-header-wrap anim-in">
    <div class="dash-header-left">
        <a href="<?php echo esc_url(epix_dash_url('series')); ?>" class="dash-back-btn">
            <i data-lucide="arrow-left"></i>
        </a>
        <div>
            <h1 class="dash-title"><?php echo esc_html($page_heading); ?></h1>
            <?php if ($is_edit): ?>
                <p class="dash-subtitle">Editing series ID #<?php echo $post_id; ?></p>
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
<form id="series-form">
    <input type="hidden" name="action" value="epix_dash_save_series">
    <input type="hidden" name="nonce" value="<?php echo $nonce; ?>">
    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">

    <div class="settings-grid settings-grid--main">

        <!-- ── Left column ── -->
        <div class="settings-col-left">

            <!-- Basic Info -->
            <div class="epix-card settings-card anim-in">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="file-text"></i></div>
                    <h2 class="settings-card-title">Basic Information</h2>
                </div>

                <div class="settings-field-group">
                    <label class="epix-label">Series Title</label>
                    <input type="text" name="title" required class="epix-input epix-input--lg"
                        value="<?php echo $is_edit ? esc_attr($post->post_title) : ''; ?>"
                        placeholder="Enter main title...">
                </div>

                <div class="settings-field-group">
                    <label class="epix-label">Synopsis</label>
                    <textarea name="content" rows="6" class="epix-textarea"
                        placeholder="Write the series synopsis..."><?php echo $is_edit ? esc_textarea($post->post_content) : ''; ?></textarea>
                </div>

                <!-- Alt Titles -->
                <div class="settings-field-group">
                    <div class="settings-field-header"
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <label class="epix-label" style="margin:0;">Alternative Titles</label>
                        <button type="button" id="add-alt-title" class="epix-btn epix-btn--ghost epix-btn--xs">
                            + Add Row
                        </button>
                    </div>
                    <div id="alt-titles-wrap" style="display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ($meta['alt_titles'] as $idx => $at): ?>
                            <div class="alt-row">
                                <input type="text" name="_epix_alternative_titles[<?php echo $idx; ?>][title]"
                                    value="<?php echo esc_attr($at['title']); ?>" class="epix-input alt-title-input"
                                    placeholder="Title" style="flex:1;">
                                <input type="text" name="_epix_alternative_titles[<?php echo $idx; ?>][lang]"
                                    value="<?php echo esc_attr($at['lang']); ?>" class="epix-input alt-lang-input"
                                    placeholder="Lang" style="width:72px;">
                                <button type="button" class="remove-alt-title remove-row">
                                    <i data-lucide="x" style="width:14px;height:14px;"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (empty($meta['alt_titles'])): ?>
                        <p class="dash-subtitle" style="font-size: 11px; margin-top: 8px;">No alternative titles yet. Click
                            Add Row to add one.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Creators -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="color:#f59e0b; background:rgba(245,158,11,0.1);"><i
                            data-lucide="user-pen"></i></div>
                    <h2 class="settings-card-title">Creators</h2>
                </div>
                <div class="settings-field-row">
                    <div class="settings-field-group">
                        <label class="epix-label">Author(s)</label>
                        <select name="authors[]" multiple class="creator-select" data-type="epix_author">
                            <?php
                            // Merge and unique
                            $all_a = array_unique(array_merge($selected_authors, array_column($recent_authors, 'id')));
                            foreach ($all_a as $id):
                                $is_sel = in_array($id, $selected_authors);
                                $title = get_the_title($id);
                                if (!$title) continue; ?>
                                <option value="<?php echo $id; ?>" <?php selected($is_sel); ?>><?php echo esc_html($title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label">Artist(s)</label>
                        <select name="artists[]" multiple class="creator-select" data-type="epix_artist">
                            <?php
                            $all_art = array_unique(array_merge($selected_artists, array_column($recent_artists, 'id')));
                            foreach ($all_art as $id):
                                $is_sel = in_array($id, $selected_artists);
                                $title = get_the_title($id);
                                if (!$title) continue; ?>
                                <option value="<?php echo $id; ?>" <?php selected($is_sel); ?>><?php echo esc_html($title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="settings-field-group" style="margin-top:16px;">
                    <label class="epix-label">Studio(s)</label>
                    <select name="studios[]" multiple class="creator-select" data-type="epix_studio">
                        <?php
                        $all_s = array_unique(array_merge($selected_studios, array_column($recent_studios, 'id')));
                        foreach ($all_s as $id):
                            $is_sel = in_array($id, $selected_studios);
                            $title = get_the_title($id);
                            if (!$title) continue; ?>
                            <option value="<?php echo $id; ?>" <?php selected($is_sel); ?>><?php echo esc_html($title); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Scanlation Teams -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="color:#2dd4bf; background:rgba(45,212,191,0.1);"><i
                            data-lucide="users"></i></div>
                    <h2 class="settings-card-title">Scanlation Teams</h2>
                </div>
                <div class="settings-field-row">
                    <div class="settings-field-group">
                        <label class="epix-label"><i data-lucide="user-check" style="width:12px; height:12px; margin-right:4px; display:inline-block; vertical-align:middle;"></i> Current Teams</label>
                        <select name="current_teams[]" multiple class="creator-select" data-type="epix_scan">
                            <?php
                            $all_ct = array_unique(array_merge($selected_current_teams, array_column($recent_scans, 'id')));
                            foreach ($all_ct as $id):
                                $is_sel = in_array($id, $selected_current_teams);
                                $title = get_the_title($id);
                                if (!$title) continue; ?>
                                <option value="<?php echo $id; ?>" <?php selected($is_sel); ?>><?php echo esc_html($title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="settings-field-group">
                        <label class="epix-label"><i data-lucide="user-minus" style="width:12px; height:12px; margin-right:4px; display:inline-block; vertical-align:middle;"></i> Past Teams</label>
                        <select name="past_teams[]" multiple class="creator-select" data-type="epix_scan">
                            <?php
                            $all_pt = array_unique(array_merge($selected_past_teams, array_column($recent_scans, 'id')));
                            foreach ($all_pt as $id):
                                $is_sel = in_array($id, $selected_past_teams);
                                $title = get_the_title($id);
                                if (!$title) continue; ?>
                                <option value="<?php echo $id; ?>" <?php selected($is_sel); ?>><?php echo esc_html($title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Genres -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="color:var(--c-accent); background:rgba(45,212,191,0.1);"><i
                            data-lucide="tag"></i></div>
                    <h2 class="settings-card-title">Genres</h2>
                </div>
                <div class="genre-grid">
                    <?php foreach ($all_genres as $g):
                        $active = in_array($g->term_id, $selected_genres); ?>
                        <label class="genre-pill">
                            <input type="checkbox" name="genres[]" value="<?php echo $g->term_id; ?>" <?php checked($active); ?>>
                            <div class="pill-inner"><?php echo esc_html($g->name); ?></div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Gallery -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="images"></i></div>
                    <h2 class="settings-card-title">Series Gallery</h2>
                    <button type="button" onclick="selectGallery()" class="epix-btn epix-btn--ghost epix-btn--xs"
                        style="margin-left:auto;">
                        Manage Gallery
                    </button>
                </div>
                <div id="gallery-container" class="gallery-grid">
                    <?php foreach ($gallery_images as $img): ?>
                        <div class="gallery-item-dash" data-id="<?php echo $img['id']; ?>">
                            <img src="<?php echo esc_url($img['url']); ?>">
                            <input type="hidden" name="gallery_ids[]" value="<?php echo $img['id']; ?>">
                            <button type="button" onclick="this.parentElement.remove()"
                                class="remove-gallery-item">×</button>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($gallery_images)): ?>
                        <div id="gallery-empty" class="gallery-empty-state">
                            No gallery images added yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- ── Right column ── -->
        <div class="settings-col-right sticky-top">

            <!-- Save -->
            <div class="epix-card settings-card anim-in">
                <button type="submit" id="save-btn" class="epix-btn epix-btn--primary epix-btn--full">
                    <i data-lucide="save"></i>
                    <?php echo $is_edit ? 'Update Series' : 'Create Series'; ?>
                </button>
                <div class="epix-btn epix-btn--ghost epix-btn--sm epix-btn--full" style="margin-top:12px;">
                    <a href="<?php echo esc_url(epix_dash_url('series')); ?>"
                        class="epix-btn epix-btn--sm epix-btn--full">
                        Discard Changes
                    </a>
                </div>
            </div>

            <!-- Media -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon"><i data-lucide="image"></i></div>
                    <h2 class="settings-card-title">Posters & Covers</h2>
                </div>

                <!-- Poster -->
                <div class="settings-field-group">
                    <label class="epix-label">Poster (2:3)</label>
                    <div id="poster-preview-wrap" class="media-preview-box poster-preview" onclick="selectPoster()">
                        <?php if ($poster_url): ?>
                            <img src="<?php echo esc_url($poster_url); ?>">
                            <button type="button" class="remove-media-btn" onclick="event.stopPropagation(); removeMedia('poster')">
                                <i data-lucide="x"></i>
                            </button>
                        <?php else: ?>
                            <div class="media-placeholder">
                                <i data-lucide="plus-circle"></i>
                                <span>Upload Poster</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <input type="hidden" name="featured_image_id" id="featured_image_id"
                        value="<?php echo $poster_id; ?>">
                </div>

                <div class="epix-divider"></div>

                <!-- Background Cover -->
                <div class="settings-field-group">
                    <label class="epix-label">Background Cover (Wide)</label>
                    <div id="cover-preview-wrap" class="media-preview-box cover-preview" onclick="selectCover()">
                        <?php if ($cover_url): ?>
                            <img src="<?php echo esc_url($cover_url); ?>">
                            <button type="button" class="remove-media-btn" onclick="event.stopPropagation(); removeMedia('cover')">
                                <i data-lucide="x"></i>
                            </button>
                        <?php else: ?>
                            <div class="media-placeholder">
                                <i data-lucide="image-plus"></i>
                                <span>Upload Cover</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <input type="hidden" name="cover_image_id" id="cover_image_id" value="<?php echo $cover_id; ?>">
                </div>
            </div>

            <!-- Smart Fetch -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="color:#f59e0b;"><i data-lucide="zap"></i></div>
                    <h2 class="settings-card-title" style="font-size: 11px;">Smart Fetch</h2>
                </div>
                <div style="display:flex; gap:8px;">
                    <input type="text" id="mu-id" name="mu_id" value="<?php echo esc_attr($meta['mu_id']); ?>"
                        class="epix-input" style="font-size:13px;" placeholder="MangaUpdates ID">
                    <button type="button" id="mu-fetch-btn" class="epix-btn epix-btn--ghost epix-btn--square"
                        title="Fetch from MangaUpdates">
                        <i data-lucide="refresh-cw"></i>
                    </button>
                </div>
                <p class="dash-subtitle" style="font-size: 10px; margin-top: 8px;">Auto-fill metadata & creators from
                    MangaUpdates.</p>
            </div>

            <!-- Meta -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="background:rgba(255,255,255,0.04);"><i
                            data-lucide="sliders-horizontal" style="color:var(--c-muted);"></i></div>
                    <h2 class="settings-card-title">Metadata</h2>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Release Year</label>
                    <input type="text" name="year" value="<?php echo esc_attr($meta['year']); ?>" class="epix-input"
                        placeholder="e.g. 2024">
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Score / Rating</label>
                    <div style="position:relative;">
                        <input type="number" step="0.1" name="score" value="<?php echo esc_attr($meta['score']); ?>"
                            class="epix-input" style="padding-left:38px;" min="0" max="10">
                        <i data-lucide="star"
                            style="position:absolute; left:12px; top:50%; transform:translateY(-50%); width:15px; height:15px; color:#f59e0b;"></i>
                    </div>
                </div>
                <div class="settings-field-group">
                    <label class="epix-label">Serialization</label>
                    <input type="text" name="serialization" value="<?php echo esc_attr($meta['serialization']); ?>"
                        class="epix-input" placeholder="Shounen Jump, etc.">
                </div>

            </div>

            <!-- Status & Type -->
            <div class="epix-card settings-card anim-in" style="margin-top: 20px;">
                <div class="settings-field-group">
                    <label class="epix-label">Publication Status</label>
                    <div class="pill-grid">
                        <?php foreach ($all_status as $s):
                            $is_sel = in_array($s->term_id, $selected_status); ?>
                            <label class="radio-pill">
                                <input type="radio" name="status" value="<?php echo $s->term_id; ?>" <?php checked($is_sel); ?>>
                                <div class="rpill">
                                    <span class="dot"></span>
                                    <span><?php echo esc_html($s->name); ?></span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="epix-divider"></div>

                <div class="settings-field-group">
                    <label class="epix-label">Type</label>
                    <div class="pill-grid">
                        <?php foreach ($all_types as $t):
                            $is_sel = in_array($t->term_id, $selected_type); ?>
                            <label class="radio-pill">
                                <input type="radio" name="type" value="<?php echo $t->term_id; ?>" <?php checked($is_sel); ?>>
                                <div class="rpill">
                                    <span class="dot" style="border-radius:3px;"></span>
                                    <span><?php echo esc_html($t->name); ?></span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="epix-divider"></div>

                <div style="display:flex; flex-direction:column; gap:8px;">
                    <?php
                    $flags = [
                        'is_hot' => ['label' => 'Hot Series', 'icon' => 'flame', 'color' => '#ef4444'],
                        'is_project' => ['label' => 'Team Project', 'icon' => 'star', 'color' => '#3b82f6'],
                        'is_nsfw' => ['label' => 'Adult (NSFW)', 'icon' => 'alert-triangle', 'color' => '#8b5cf6'],
                        'is_licensed' => ['label' => 'Licensed', 'icon' => 'lock', 'color' => '#10b981'],
                    ];
                    foreach ($flags as $fkey => $fdata):
                        $val = $meta[$fkey] ?? '0';
                    ?>
                        <label class="toggle-row" style="padding: 8px 12px;">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div
                                    style="width:30px; height:30px; border-radius:8px; background:rgba(255,255,255,0.03); display:flex; align-items:center; justify-content:center;">
                                    <i data-lucide="<?php echo $fdata['icon']; ?>"
                                        style="width:14px;height:14px; color:<?php echo $fdata['color']; ?>;"></i>
                                </div>
                                <span class="toggle-row__label"
                                    style="text-transform: none;"><?php echo $fdata['label']; ?></span>
                            </div>
                            <span class="epix-toggle-premium">
                                <input type="checkbox" name="<?php echo $fkey; ?>" value="1" <?php checked($val, '1'); ?>>
                                <span class="slider"></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div>
</form>
</div>
</form>

<script>
    lucide.createIcons();

    // Language detection
    const detectLang = (text) => {
        if (!text || text.length < 3) return 'EN';

        // minimal language detection

    };
    let altIdx = <?php echo count($meta['alt_titles']); ?>;
    const addAltRow = (title = '', lang = '') => {
        const wrap = document.getElementById('alt-titles-wrap');
        const div = document.createElement('div');
        div.className = 'alt-row';
        div.innerHTML = `
        <input type="text" name="_epix_alternative_titles[${altIdx}][title]" value="${title}" class="epix-input alt-title-input" style="flex:1;" placeholder="Title">
        <input type="text" name="_epix_alternative_titles[${altIdx}][lang]"  value="${lang}"  class="epix-input alt-lang-input" style="width:72px;" placeholder="Lang">
        <button type="button" class="remove-alt-title remove-row"><i data-lucide="x" style="width:14px;height:14px;"></i></button>
    `;
        wrap.appendChild(div);
        altIdx++;
        lucide.createIcons();
        return div;
    };

    document.getElementById('add-alt-title')?.addEventListener('click', () => {
        const div = addAltRow();
        div.querySelector('input').focus();
    });

    document.addEventListener('input', e => {
        if (e.target.classList.contains('alt-title-input')) {
            const row = e.target.closest('.alt-row');
            const langInput = row.querySelector('.alt-lang-input');
            if (!langInput.value || langInput.dataset.auto === 'true') {
                langInput.value = detectLang(e.target.value);
                langInput.dataset.auto = 'true';
            }
        }
    });

    document.addEventListener('click', e => {
        if (e.target.closest('.remove-row')) {
            const row = e.target.closest('.alt-row');
            row.style.opacity = '0';
            row.style.transform = 'translateX(12px)';
            row.style.transition = 'all 0.2s';
            setTimeout(() => row.remove(), 200);
        }
    });

    // Tom Select initialization
    document.querySelectorAll('.creator-select').forEach(el => {
        new TomSelect(el, {
            valueField: 'id',
            labelField: 'text',
            searchField: 'text',
            plugins: ['remove_button'],
            load: function(query, callback) {
                // If query is empty, TomSelect will show options already in the <select>
                if (!query.length) return callback();

                jQuery.post(epixDash.ajaxUrl, {
                    action: 'epix_dash_search_creators',
                    nonce: epixDash.nonce,
                    q: query,
                    type: el.dataset.type
                }, res => {
                    if (res.success) callback(res.data);
                    else callback();
                }).fail(() => callback());
            },
            placeholder: 'Search or select...',
            maxOptions: 50,
            render: {
                option: function(data, escape) {
                    return `<div class="ts-option">
                            <div class="ts-option-title">${escape(data.text)}</div>
                            <div class="ts-option-sub">Creator Profile</div>
                        </div>`;
                },
                item: function(data, escape) {
                    return `<div class="ts-item">${escape(data.text)}</div>`;
                }
            }
        });
    });

    // Media picking is now handled globally by the epix-media-manager plugin.

    // Form submit
    document.getElementById('series-form').addEventListener('submit', e => {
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
                epixToast('Series saved! Redirecting…', 'success');
                setTimeout(() => window.location.href = '<?php echo esc_js(epix_dash_url('series')); ?>', 1500);
            } else {
                epixToast('Error: ' + (res.data || 'Unknown error'), 'error');
                btn.disabled = false;
                btn.innerHTML = orig;
                lucide.createIcons();
            }
        });
    });

    // Smart fetch
    document.getElementById('mu-fetch-btn')?.addEventListener('click', function() {
        const id = document.getElementById('mu-id').value.trim();
        if (!id) {
            epixToast('Enter a MangaUpdates ID first', 'error');
            return;
        }

        const icon = this.querySelector('[data-lucide]');
        if (icon) icon.style.animation = 'spin 0.8s linear infinite';

        jQuery.ajax({
            url: epixDash.restUrl + 'epix/v1/mangaupdates/' + id,
            method: 'GET',
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', epixDash.restNonce);
            },
            success: res => {
                if (icon) icon.style.animation = '';
                if (res.success && res.data) {
                    const data = res.data;
                    if (data.type_id) {
                        const radio = document.querySelector(`input[name="type"][value="${data.type_id}"]`);
                        if (radio) radio.checked = true;
                    }

                    // Genres (Checkboxes)
                    if (data.genre_ids && data.genre_ids.length) {
                        data.genre_ids.forEach(gid => {
                            const cb = document.querySelector(`input[name="genres[]"][value="${gid}"]`);
                            if (cb) cb.checked = true;
                        });
                    }

                    // Alternative Titles
                    if (data.associated && data.associated.length) {
                        data.associated.forEach(title => addAltRow(title, detectLang(title)));
                    }

                    // Creators
                    const addCreatorOpts = (name, items) => {
                        const sel = document.querySelector(`select[name="${name}[]"]`);
                        if (sel && sel.tomselect && items) {
                            items.forEach(item => {
                                sel.tomselect.addOption({
                                    id: item.id,
                                    text: item.name
                                });
                                sel.tomselect.addItem(item.id);
                            });
                        }
                    };
                    addCreatorOpts('authors', data.authors);
                    addCreatorOpts('artists', data.artists);

                    epixToast('Data fetched from MangaUpdates!', 'success');
                } else {
                    epixToast('Series not found or API error', 'error');
                }
            },
            error: () => {
                if (icon) icon.style.animation = '';
                epixToast('Fetch failed — check your API', 'error');
            }
        });
    });

    // Spin keyframe
    const style = document.createElement('style');
    style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(style);
</script>