<?php
/**
 * EpixReader - People & Member Admin Enhancements
 */

defined('ABSPATH') || exit('!');

// ─── Series admin quick-view: People relationship meta box ─────────────────────
// (already in series-meta.php, this file adds Person page enhancements)

// Creator pages: show all linked series in a side meta box
add_action('add_meta_boxes', function (): void {
    foreach (['epix_author', 'epix_artist', 'epix_studio'] as $pt) {
        add_meta_box(
            'epix_creator_series_list',
            __('Linked Series', 'epixreader'),
            'epix_creator_series_list_cb',
            $pt,
            'side',
            'default'
        );
    }
});

function epix_creator_series_list_cb(\WP_Post $post): void
{
    // Determine type from post type
    $type = str_replace('epix_', '', $post->post_type);
    $series_list = epix_get_creator_series($post->ID, $type, 50);

    if (empty($series_list)) {
        echo '<p style="color:#999;">' . __('No series linked yet. Link this person in the Series edit screen.', 'epixreader') . '</p>';
        return;
    }

    echo '<ul style="margin:0;padding-left:16px;max-height:300px;overflow-y:auto;">';
    foreach ($series_list as $s) {
        $status = get_post_meta($s->ID, '_epix_status', true);
        echo '<li style="margin-bottom:4px;">';
        echo '<a href="' . esc_url(get_edit_post_link($s->ID)) . '">' . esc_html($s->post_title) . '</a>';
        if ($status)
            echo ' <span style="color:#999;font-size:11px;">(' . esc_html($status) . ')</span>';
        echo '</li>';
    }
    echo '</ul>';
    echo '<p style="margin-top:8px;font-size:11px;color:#666;">' . sprintf(__('Total: %d', 'epixreader'), count($series_list)) . '</p>';
}

// ─── Series admin: Quick-edit people field (read-only in quick-edit) ───────────
// Note: Full editing is done in the full edit screen. Quick-edit shows a summary.

add_action('quick_edit_custom_box', function (string $col, string $post_type): void {
    if ($post_type !== 'series' || $col !== 'epix_type')
        return;
    // We don't add quick-edit for complex repeater fields
    // but we keep type and status editable
?>
<fieldset class="inline-edit-col-right">
    <div class="inline-edit-col">
        <label>
            <span class="title">
                <?php _e('Type', 'epixreader'); ?>
            </span>
            <select name="_epix_type">
                <?php foreach (['Manga', 'Manhwa', 'Manhua', 'Comic', 'Novel', 'Webtoon'] as $t): ?>
                <option value="<?php echo esc_attr($t); ?>">
                    <?php echo esc_html($t); ?>
                </option>
                <?php
    endforeach; ?>
            </select>
        </label>
        <label>
            <span class="title">
                <?php _e('Status', 'epixreader'); ?>
            </span>
            <select name="_epix_status">
                <?php foreach (['Ongoing', 'Completed', 'Hiatus', 'Dropped', 'Coming Soon'] as $s): ?>
                <option value="<?php echo esc_attr($s); ?>">
                    <?php echo esc_html($s); ?>
                </option>
                <?php
    endforeach; ?>
            </select>
        </label>
    </div>
</fieldset>
<?php
}, 10, 2);

// Save quick-edit
add_action('save_post_series', function (int $post_id): void {
    if (!isset($_POST['_inline_edit']) || !wp_verify_nonce($_POST['_inline_edit'], 'inlineeditnonce'))
        return;

    foreach (['_epix_type', '_epix_status'] as $key) {
        if (isset($_POST[$key])) {
            update_post_meta($post_id, $key, sanitize_text_field(wp_unslash($_POST[$key])));
        }
    }
});

// Populate quick-edit with current values via JS
add_action('admin_footer', function (): void {
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'edit-series')
        return;
?>
<script>
    jQuery(function ($) {
        var wp_inline_edit = inlineEditPost.edit;
        inlineEditPost.edit = function (id) {
            wp_inline_edit.apply(this, arguments);
            var postId = typeof (id) === 'object' ? parseInt(this.getId(id)) : id;
            if (postId > 0) {
                var row = $('#post-' + postId);
                $('select[name="_epix_type"]', '.inline-edit-row').val(row.find('.column-epix_type').text().trim());
                // Status badge text
                $('select[name="_epix_status"]', '.inline-edit-row').val(row.find('.epix-badge').text().trim());
            }
        };
    });
</script>
<?php
});