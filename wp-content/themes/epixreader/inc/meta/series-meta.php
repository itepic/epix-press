<?php
/**
 * EpixReader - Series Meta Boxes
 */

defined('ABSPATH') || exit('!');

add_action('add_meta_boxes', 'epix_register_series_meta_boxes');

function epix_register_series_meta_boxes(): void {
    add_meta_box('epix_series_info',    __('Series Info',    'epixreader'), 'epix_series_info_cb',    'series', 'normal', 'high');
    add_meta_box('epix_series_creators', __('Authors, Artists & Studios', 'epixreader'), 'epix_series_creators_cb', 'series', 'normal', 'default');
    add_meta_box('epix_series_scans',   __('Scanlation Scans', 'epixreader'), 'epix_series_scans_cb',  'series', 'normal', 'default');
    add_meta_box('epix_series_flags',   __('Display Flags', 'epixreader'), 'epix_series_flags_cb',   'series', 'side',   'default');
}

// ─── Series Info ───────────────────────────────────────────────────────────────

function epix_series_info_cb(\WP_Post $post): void {
    wp_nonce_field('epix_series_meta', 'epix_series_nonce');

    $types = get_terms(['taxonomy' => 'epix_types', 'hide_empty' => false]);
    $type_options = [];
    foreach ($types as $t) $type_options[$t->slug] = $t->name;

    $statuses = get_terms(['taxonomy' => 'epix_status', 'hide_empty' => false]);
    $status_options = [];
    foreach ($statuses as $s) $status_options[$s->slug] = $s->name;

    $fields = [
        '_epix_year'           => ['label' => __('Year Released', 'epixreader'),     'type' => 'number'],
        'epix_types'           => ['label' => __('Type', 'epixreader'),              'type' => 'select', 'options' => $type_options],
        'epix_status'          => ['label' => __('Status', 'epixreader'),            'type' => 'select', 'options' => $status_options],
        '_epix_serialization'  => ['label' => __('Serialization', 'epixreader'),     'type' => 'text'],
        '_epix_score'          => ['label' => __('Score (0-10)', 'epixreader'),      'type' => 'number', 'step' => '0.01', 'min' => '0', 'max' => '10'],

    ];

    echo '<div class="epix-meta-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
    foreach ($fields as $key => $field) {
        $val = (strpos($key, '_epix_') === 0) 
             ? get_post_meta($post->ID, $key, true)
             : current(wp_get_object_terms($post->ID, $key, ['fields' => 'slugs']));

        echo '<div class="epix-meta-field">';
        echo '<label for="' . esc_attr($key) . '" style="display:block;margin-bottom:5px;font-weight:bold;">' . esc_html($field['label']) . '</label>';

        if ($field['type'] === 'select') {
            echo '<select name="' . esc_attr($key) . '" id="' . esc_attr($key) . '" style="width:100%;">';
            echo '<option value="">' . __('— Select —', 'epixreader') . '</option>';
            foreach ($field['options'] as $v => $l) {
                echo '<option value="' . esc_attr($v) . '"' . selected($val, $v, false) . '>' . esc_html($l) . '</option>';
            }
            echo '</select>';
        } else {
            $extra = '';
            if (isset($field['step'])) $extra .= ' step="' . esc_attr($field['step']) . '"';
            if (isset($field['min']))  $extra .= ' min="' . esc_attr($field['min']) . '"';
            if (isset($field['max']))  $extra .= ' max="' . esc_attr($field['max']) . '"';
            echo '<input type="' . esc_attr($field['type']) . '" name="' . esc_attr($key) . '" id="' . esc_attr($key) . '" value="' . esc_attr($val) . '"' . $extra . ' style="width:100%;">';
        }
        echo '</div>';
    }
    echo '</div>';

    // ── Alternative Titles (Multi-language) ───────────────────────────────────
    $alt_titles = get_post_meta($post->ID, '_epix_alternative_titles', true);
    if (!is_array($alt_titles)) $alt_titles = [];
    ?>
    <hr>
    <h4><?php _e('Alternative Titles (with Language)', 'epixreader'); ?></h4>
    <div id="epix-alt-titles-wrap">
        <?php foreach ($alt_titles as $i => $alt): ?>
            <div class="epix-repeatable-row">
                <input type="text" name="_epix_alternative_titles[<?php echo $i; ?>][title]" value="<?php echo esc_attr($alt['title']); ?>" placeholder="<?php _e('Title', 'epixreader'); ?>" style="width:70%;">
                <input type="text" name="_epix_alternative_titles[<?php echo $i; ?>][lang]" value="<?php echo esc_attr($alt['lang']); ?>" placeholder="<?php _e('Language', 'epixreader'); ?>" style="width:20%;">
                <button type="button" class="button epix-remove-row">×</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="button" id="epix-add-alt-title">+ <?php _e('Add Alternative Title', 'epixreader'); ?></button>

    <hr>
    <h4><?php _e('Official Entities', 'epixreader'); ?></h4>
    <div class="epix-meta-grid" style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
        <div class="epix-meta-field">
            <label style="display:block;margin-bottom:5px;font-weight:bold;"><?php _e('Official Publisher', 'epixreader'); ?></label>
            <?php 
            $pub_id = get_post_meta($post->ID, '_epix_official_publisher', true);
            $publishers = get_posts(['post_type' => 'epix_publisher', 'posts_per_page' => -1, 'post_status' => 'publish']);
            ?>
            <select name="_epix_official_publisher" style="width:100%;">
                <option value="">— <?php _e('None', 'epixreader'); ?> —</option>
                <?php foreach ($publishers as $p) echo '<option value="'.$p->ID.'" '.selected($pub_id, $p->ID, false).'>'.$p->post_title.'</option>'; ?>
            </select>
        </div>
        <div class="epix-meta-field">
            <label style="display:block;margin-bottom:5px;font-weight:bold;"><?php _e('Official Translator', 'epixreader'); ?></label>
            <?php 
            $trans_id = get_post_meta($post->ID, '_epix_official_translator', true);
            $translators = get_posts(['post_type' => 'epix_translator', 'posts_per_page' => -1, 'post_status' => 'publish']);
            ?>
            <select name="_epix_official_translator" style="width:100%;">
                <option value="">— <?php _e('None', 'epixreader'); ?> —</option>
                <?php foreach ($translators as $t) echo '<option value="'.$t->ID.'" '.selected($trans_id, $t->ID, false).'>'.$t->post_title.'</option>'; ?>
            </select>
        </div>
        <div class="epix-meta-field">
            <label style="display:block;margin-bottom:5px;font-weight:bold;"><?php _e('Translation Language', 'epixreader'); ?></label>
            <input type="text" name="_epix_trans_lang" value="<?php echo esc_attr(get_post_meta($post->ID, '_epix_trans_lang', true)); ?>" placeholder="e.g. Arabic" style="width:100%;">
        </div>
    </div>

    <hr>
    <h4><?php _e('Related Works', 'epixreader'); ?></h4>
    <div id="epix-related-works-wrap">
        <?php 
        $related = get_post_meta($post->ID, '_epix_related_works', true);
        if (!is_array($related)) $related = [];
        foreach ($related as $i => $rel): 
            $rel_post = get_post($rel['id']);
            if (!$rel_post) continue;
            ?>
            <div class="epix-repeatable-row">
                <select name="_epix_related_works[<?php echo $i; ?>][id]" class="epix-series-select" style="width:60%;">
                    <option value="<?php echo $rel_post->ID; ?>" selected><?php echo $rel_post->post_title; ?></option>
                </select>
                <select name="_epix_related_works[<?php echo $i; ?>][type]" style="width:30%;">
                    <?php 
                    $rel_types = ['sequel'=>'Sequel', 'prequel'=>'Prequel', 'spinoff'=>'Spin-off', 'adaptation'=>'Adaptation', 'other'=>'Other'];
                    foreach ($rel_types as $rk => $rv) echo '<option value="'.$rk.'" '.selected($rel['type'] ?? '', $rk, false).'>'.$rv.'</option>';
                    ?>
                </select>
                <button type="button" class="button epix-remove-row">×</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="button" id="epix-add-related-work">+ <?php _e('Add Related Work', 'epixreader'); ?></button>

    <script>
    jQuery(function($){
        var rowIdx = <?php echo count($alt_titles); ?>;
        $('#epix-add-alt-title').on('click', function(){
            var html = '<div class="epix-repeatable-row">' +
                '<input type="text" name="_epix_alternative_titles['+rowIdx+'][title]" placeholder="Title" style="width:70%;">' +
                '<input type="text" name="_epix_alternative_titles['+rowIdx+'][lang]" placeholder="Lang" style="width:20%;">' +
                '<button type="button" class="button epix-remove-row">×</button>' +
            '</div>';
            $('#epix-alt-titles-wrap').append(html);
            rowIdx++;
        });

        function initSeriesSelect(el) {
            if (typeof TomSelect === "undefined") return;
            new TomSelect(el, {
                valueField: 'id',
                labelField: 'text',
                searchField: 'text',
                load: function(query, callback) {
                    var url = epixAdmin.ajaxurl + '?action=epix_search_series&nonce=' + epixAdmin.nonce + '&q=' + encodeURIComponent(query);
                    fetch(url).then(r => r.json()).then(j => callback(j.data)).catch(() => callback());
                }
            });
        }

        $('.epix-series-select').each(function(){ initSeriesSelect(this); });

        var relIdx = <?php echo count($related); ?>;
        $('#epix-add-related-work').on('click', function(){
            var html = '<div class="epix-repeatable-row">' +
                '<select name="_epix_related_works['+relIdx+'][id]" class="epix-series-select" style="width:60%;">' +
                    '<option value="">' + <?php echo json_encode(__('Search Series...', 'epixreader')); ?> + '</option>' +
                '</select>' +
                '<select name="_epix_related_works['+relIdx+'][type]" style="width:30%;">' +
                    '<option value="sequel">Sequel</option><option value="prequel">Prequel</option><option value="spinoff">Spin-off</option><option value="adaptation">Adaptation</option><option value="other">Other</option>' +
                '</select>' +
                '<button type="button" class="button epix-remove-row">×</button>' +
            '</div>';
            var $row = $(html);
            $('#epix-related-works-wrap').append($row);
            initSeriesSelect($row.find('.epix-series-select')[0]);
            relIdx++;
        });

        $(document).on('click', '.epix-remove-row', function(){ $(this).parent().remove(); });
    });
    </script>
    <style>.epix-repeatable-row { display:flex; gap:10px; margin-bottom:10px; align-items:center; }</style>
    <?php
}

// ─── Creators (Authors, Artists, Studios) ─────────────────────────────────────

function epix_series_creators_cb(\WP_Post $post): void {
    $creators = get_post_meta($post->ID, '_epix_series_creators', true);
    if (!is_array($creators)) $creators = [];

    $roles = [
        'author' => [
            'original' => __('Original Novel', 'epixreader'),
            'adaptation' => __('Adaptation', 'epixreader'),
            'script' => __('Scriptwriter', 'epixreader'),
            'story' => __('Story', 'epixreader'),
        ],
        'artist' => [
            'main' => __('Main Artist', 'epixreader'),
            'chapters' => __('Specific Chapters', 'epixreader'),
            'assistant' => __('Assistant', 'epixreader'),
            'studio' => __('Studio Team', 'epixreader'),
        ]
    ];

    ?>
    <div id="epix-creators-wrap">
        <?php foreach ($creators as $i => $c): 
            $creator_post = get_post($c['id']);
            if (!$creator_post) continue;
            ?>
            <div class="epix-repeatable-row">
                <select name="_epix_series_creators[<?php echo $i; ?>][id]" class="epix-creator-select" style="width:40%;">
                    <option value="<?php echo $creator_post->ID; ?>" selected><?php echo $creator_post->post_title; ?></option>
                </select>
                <select name="_epix_series_creators[<?php echo $i; ?>][role]" style="width:30%;">
                    <option value="">— <?php _e('Role', 'epixreader'); ?> —</option>
                    <?php 
                    foreach ($roles as $group => $opts) {
                        foreach ($opts as $rk => $rv) echo '<option value="'.$rk.'" '.selected($c['role'] ?? '', $rk, false).'>'.$rv.'</option>';
                    }
                    ?>
                </select>
                <input type="text" name="_epix_series_creators[<?php echo $i; ?>][note]" value="<?php echo esc_attr($c['note'] ?? ''); ?>" placeholder="Note (e.g. Ch. 1-10)" style="width:20%;">
                <button type="button" class="button epix-remove-row">×</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="button" id="epix-add-creator">+ <?php _e('Add Creator', 'epixreader'); ?></button>

    <script>
    jQuery(function($){
        var creIdx = <?php echo count($creators); ?>;
        
        function initCreatorSelect(el) {
            if (typeof TomSelect === "undefined") return;
            new TomSelect(el, {
                valueField: 'id',
                labelField: 'text',
                searchField: 'text',
                load: function(query, callback) {
                    var url = epixAdmin.ajaxurl + '?action=epix_search_creators&nonce=' + epixAdmin.nonce + '&q=' + encodeURIComponent(query);
                    fetch(url)
                        .then(response => response.json())
                        .then(json => {
                            callback(json.data);
                        }).catch(()=>{
                            callback();
                        });
                },
                render: {
                    option: function(item, escape) {
                        return '<div>' + escape(item.text) + '</div>';
                    },
                    item: function(item, escape) {
                        return '<div>' + escape(item.text) + '</div>';
                    }
                }
            });
        }

        $('.epix-creator-select').each(function(){ initCreatorSelect(this); });

        $('#epix-add-creator').on('click', function(){
            var html = '<div class="epix-repeatable-row">' +
                '<select name="_epix_series_creators['+creIdx+'][id]" class="epix-creator-select" style="width:40%;">' +
                    '<option value="">' + <?php echo json_encode(__('Search Creator...', 'epixreader')); ?> + '</option>' +
                '</select>' +
                '<select name="_epix_series_creators['+creIdx+'][role]" style="width:30%;">' +
                    '<option value="">— Role —</option>' +
                    <?php 
                    foreach ($roles as $group => $opts) {
                        foreach ($opts as $rk => $rv) echo "'<option value=\"".$rk."\">".esc_js($rv)."</option>' + ";
                    }
                    ?>
                '</select>' +
                '<input type="text" name="_epix_series_creators['+creIdx+'][note]" placeholder="Note" style="width:20%;">' +
                '<button type="button" class="button epix-remove-row">×</button>' +
            '</div>';
            var $row = $(html);
            $('#epix-creators-wrap').append($row);
            initCreatorSelect($row.find('.epix-creator-select')[0]);
            creIdx++;
        });
    });
    </script>
    <?php
}

// ─── Scans ────────────────────────────────────────────────────────────────────

function epix_series_scans_cb(\WP_Post $post): void {
    $series_scans = epix_get_series_scans($post->ID);
    $all_scans   = get_posts(['post_type' => 'epix_scan', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);

    echo '<p class="description">' . __('Current = actively scanlating. Past = previously worked on this series.', 'epixreader') . '</p>';

    foreach (['current' => __('Current Scans', 'epixreader'), 'past' => __('Past Scans', 'epixreader')] as $type => $label) {
        echo '<div style="margin-bottom:16px;">';
        echo '<strong>' . esc_html($label) . '</strong><br>';
        echo '<select name="_epix_series_scans[' . $type . '][]" multiple style="width:100%;min-height:80px;">';
        foreach ($all_scans as $t) {
            $sel = in_array($t->ID, (array)($series_scans[$type] ?? []), false) ? 'selected' : '';
            echo '<option value="' . esc_attr($t->ID) . '" ' . $sel . '>' . esc_html($t->post_title) . '</option>';
        }
        echo '</select>';
        echo '</div>';
    }

    echo '<p class="description">' . __('Hold Ctrl/Cmd to select multiple.', 'epixreader') . '</p>';
    echo '<a href="' . esc_url(admin_url('post-new.php?post_type=epix_scan')) . '" target="_blank" class="button">' . __('Create New Scan', 'epixreader') . '</a>';
}

// ─── Flags ────────────────────────────────────────────────────────────────────

function epix_series_flags_cb(\WP_Post $post): void {
    $flags = [
        '_epix_is_hot'      => __('Hot / Featured (slider)',  'epixreader'),
        '_epix_is_project'  => __('Our Project',              'epixreader'),
        '_epix_is_nsfw'     => __('Adult / NSFW',             'epixreader'),
        '_epix_is_licensed' => __('Licensed (restrict)',       'epixreader'),
    ];

    echo '<div style="line-height:2;">';
    foreach ($flags as $key => $label) {
        $val = get_post_meta($post->ID, $key, true);
        echo '<label style="display:flex;align-items:center;gap:8px;">';
        echo '<input type="checkbox" name="' . esc_attr($key) . '" value="1"' . checked($val, '1', false) . '>';
        echo esc_html($label);
        echo '</label>';
    }
    echo '</div>';
}

// ─── Save ─────────────────────────────────────────────────────────────────────

add_action('save_post_series', 'epix_save_series_meta', 10, 2);

function epix_save_series_meta(int $post_id, \WP_Post $post): void {
    if (!isset($_POST['epix_series_nonce']) || !wp_verify_nonce($_POST['epix_series_nonce'], 'epix_series_meta')) return;
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;
    if (!current_user_can('edit_post', $post_id)) return;

    // Scalar fields
    $scalar_fields = [
        '_epix_year', '_epix_serialization', '_epix_score',
        '_epix_official_publisher', '_epix_official_translator', '_epix_trans_lang'
    ];
    foreach ($scalar_fields as $key) {
        if (isset($_POST[$key])) {
            update_post_meta($post_id, $key, sanitize_text_field(wp_unslash($_POST[$key])));
        }
    }

    // Taxonomy fields
    $tax_fields = ['epix_types', 'epix_status'];
    foreach ($tax_fields as $tax) {
        if (isset($_POST[$tax])) {
            wp_set_object_terms($post_id, sanitize_text_field($_POST[$tax]), $tax);
        }
    }

    // Advanced repeatables
    $repeatables = [
        '_epix_alternative_titles' => ['title', 'lang'],
        '_epix_related_works'      => ['id', 'type'],
        '_epix_series_creators'    => ['id', 'role', 'note']
    ];
    foreach ($repeatables as $key => $cols) {
        if (isset($_POST[$key]) && is_array($_POST[$key])) {
            $data = [];
            foreach ($_POST[$key] as $row) {
                $clean_row = [];
                foreach ($cols as $col) {
                    $clean_row[$col] = sanitize_text_field($row[$col] ?? '');
                }
                if (!empty($clean_row[$cols[0]])) {
                    $data[] = $clean_row;
                }
            }
            update_post_meta($post_id, $key, $data);
        } else {
            delete_post_meta($post_id, $key);
        }
    }

    // Flags (checkboxes)
    $flags = ['_epix_is_hot', '_epix_is_project', '_epix_is_nsfw', '_epix_is_licensed'];
    foreach ($flags as $key) {
        update_post_meta($post_id, $key, isset($_POST[$key]) ? '1' : '0');
    }

    // Scans
    if (isset($_POST['_epix_series_scans'])) {
        $current = array_map('intval', (array)($_POST['_epix_series_scans']['current'] ?? []));
        $past    = array_map('intval', (array)($_POST['_epix_series_scans']['past']    ?? []));
        epix_save_series_scans($post_id, $current, $past);
    }
}
