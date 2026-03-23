<?php
/**
 * EpixReader - Series Admin Extras
 * - SeriesUpdates auto-fill
 * - Chapter sorter tool
 */

defined('ABSPATH') || exit('!');

// ─── MangaUpdates Importer Meta Box ───────────────────────────────────────────

add_action('add_meta_boxes', function (): void {
    add_meta_box(
        'epix_mangaupdates',
        __('Auto-fill from MangaUpdates', 'epixreader'),
        'epix_mangaupdates_cb',
        'series',
        'normal',
        'low'
    );
});

function epix_mangaupdates_cb(\WP_Post $post): void {
    $saved_id = get_post_meta($post->ID, '_epix_mangaupdates_id', true);
    ?>
    <p>
        <label for="epix_mangaupdates_id">
            <?php _e('MangaUpdates Series ID:', 'epixreader'); ?>
        </label>
        <input type="text" id="epix_mangaupdates_id" name="_epix_mangaupdates_id"
               value="<?php echo esc_attr($saved_id); ?>"
               placeholder="e.g. vte0q0g"
               style="width:200px;">
        <button type="button" id="epix_mu_fetch" class="button button-primary">
            <?php _e('Fetch & Fill', 'epixreader'); ?>
        </button>
        <span id="epix_mu_status" style="margin-left:8px;"></span>
    </p>
    <p class="description">
        <?php _e('From URL: https://www.mangaupdates.com/series/<strong>vte0q0g</strong>/solo-leveling — use the alphanumeric ID.', 'epixreader'); ?>
    </p>

    <script>
    jQuery(function($){
        $('#epix_mu_fetch').on('click', function(){
            var mu_id  = $('#epix_mangaupdates_id').val().trim();
            if (!mu_id) {
                $('#epix_mu_status').text('⚠️ Enter a valid ID');
                return;
            }
            var btn = $(this).prop('disabled', true).text('Fetching...');
            $('#epix_mu_status').text('');

            // Call our custom WP REST proxy which talks to MangaUpdates securely
            $.ajax({
                url: '/wp-json/epix/v1/mangaupdates/' + mu_id,
                method: 'GET',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', epixAdmin.rest_nonce);
                },
                success: function(res) {
                    if (!res || res.error) {
                        $('#epix_mu_status').text('❌ ' + (res.error || 'Failed to fetch data.'));
                        return;
                    }

                    var data = res.data;
                    if (data.title)       $('#title').val(data.title);
                    if (data.description) $('#content').val(data.description);
                    if (data.genres)      $('#new-tag-genres').val(data.genres.join(', '));
                    if (data.associated)  $('[name="_epix_alternative"]').val(data.associated.join(', '));
                    if (data.year)        $('[name="_epix_year"]').val(data.year);
                    if (data.type)        $('[name="epix_types"]').val(data.type);
                    if (data.status)      $('[name="epix_status"]').val(data.status);

                    // Add created authors/artists/studios to Tom Select if it exists
                    var addOptions = function(selectName, items) {
                        var $select = $('select[name="' + selectName + '"]');
                        if ($select.length && items && items.length) {
                            var ts = $select[0].tomselect;
                            $.each(items, function(i, item) {
                                if (ts) {
                                    ts.addOption({value: item.id, text: item.name});
                                    ts.addItem(item.id);
                                } else {
                                    if ($select.find('option[value="'+item.id+'"]').length === 0) {
                                        $select.append(new Option(item.name, item.id, true, true));
                                    } else {
                                        $select.find('option[value="'+item.id+'"]').prop('selected', true);
                                    }
                                }
                            });
                        }
                    };

                    addOptions('_epix_series_authors[]', data.authors);
                    addOptions('_epix_series_artists[]', data.artists);

                    $('#epix_mu_status').html('✅ <strong>Filled!</strong> Review and save.');
                },
                error: function() {
                    $('#epix_mu_status').text('❌ Failed to communicate with server.');
                },
                complete: function() {
                    btn.prop('disabled', false).text('Fetch & Fill');
                }
            });
        });
    });
    </script>
    <?php
}

add_action('save_post_series', function (int $post_id): void {
    if (!current_user_can('edit_post', $post_id)) return;
    if (isset($_POST['_epix_mangaupdates_id'])) {
        update_post_meta($post_id, '_epix_mangaupdates_id', sanitize_text_field(wp_unslash($_POST['_epix_mangaupdates_id'])));
    }
});

// ─── Chapter Sorter Tool ──────────────────────────────────────────────────────

add_action('template_include', function (string $original): string {
    if (!get_query_var('epix_chapter_sorter')) return $original;
    if (!current_user_can('manage_options')) {
        wp_redirect(home_url('/'));
        exit;
    }

    // Handle AJAX-like update requests
    if (isset($_GET['act']) && $_GET['act'] === 'update' && !empty($_POST)) {
        epix_chapter_sorter_handle_update();
        exit;
    }

    // Render page
    epix_chapter_sorter_render();
    exit;
});

function epix_chapter_sorter_handle_update(): void {
    if (!wp_verify_nonce($_GET['nonce'] ?? '', 'epix_chapter_sorter')) {
        wp_send_json_error('Invalid nonce');
    }

    global $wpdb;

    $id   = absint($_POST['id']   ?? 0);
    $date = absint($_POST['date'] ?? 0);

    if (!$id || !$date) {
        wp_send_json_error('Invalid data');
    }

    $fmt     = 'Y-m-d H:i:s';
    $dt      = gmdate($fmt, $date);
    $dt_gmt  = gmdate($fmt, $date + (int)(get_option('gmt_offset') * HOUR_IN_SECONDS));

    $wpdb->update(
        $wpdb->posts,
        ['post_modified' => $dt, 'post_modified_gmt' => $dt_gmt, 'post_date' => $dt, 'post_date_gmt' => $dt_gmt],
        ['ID' => $id, 'post_type' => 'chapter'],
        ['%s', '%s', '%s', '%s'],
        ['%d', '%s']
    );
    clean_post_cache($id);
    wp_send_json_success();
}

function epix_chapter_sorter_render(): void {
    $nonce   = wp_create_nonce('epix_chapter_sorter');
    $series_id = absint($_GET['series_id'] ?? 0);
    $chapters = [];

    if ($series_id && wp_verify_nonce($_GET['skey'] ?? '', 'epix_chapter_sorter_view')) {
        $chapters = epix_get_series_chapters($series_id);
    }

    $all_series = get_posts(['post_type' => 'series', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);

    include EPIX_DIR . '/inc/parts/chapter-sorter.php';
}