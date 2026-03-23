<?php
/**
 * EpixReader - Creators Meta Boxes (Author, Artist, Studio, Publisher, Translator)
 */

defined('ABSPATH') || exit('!');

// ─── Creators Meta ────────────────────────────────────────────────────────────

add_action('add_meta_boxes', 'epix_register_creators_meta_boxes');

function epix_register_creators_meta_boxes(): void {
    $types = ['epix_author', 'epix_artist', 'epix_studio', 'epix_publisher', 'epix_translator'];
    foreach ($types as $pt) {
        add_meta_box('epix_creator_info', __('Profile Info', 'epixreader'), 'epix_creator_info_cb', $pt, 'normal', 'high');
    }
}

// ─── Profile Info ─────────────────────────────────────────────────────────────

function epix_creator_info_cb(\WP_Post $post): void {
    wp_nonce_field('epix_creator_meta', 'epix_creator_nonce');

    $fields = [
        '_epix_creator_website'  => ['label' => __('Website / Portfolio', 'epixreader'), 'type' => 'url'],
        '_epix_creator_twitter'  => ['label' => __('Twitter / X', 'epixreader'),         'type' => 'text', 'placeholder' => '@handle'],
        '_epix_creator_pixiv'    => ['label' => __('Pixiv ID', 'epixreader'),             'type' => 'text'],
        '_epix_creator_mal'      => ['label' => __('MAL URL', 'epixreader'),              'type' => 'url'],
        '_epix_creator_country'  => ['label' => __('Country', 'epixreader'),              'type' => 'text'],
        '_epix_creator_birthday' => ['label' => __('Birthday / Founded', 'epixreader'),   'type' => 'text', 'placeholder' => 'YYYY-MM-DD'],
        '_epix_creator_aliases'  => ['label' => __('Aliases / Alternative Names', 'epixreader'), 'type' => 'textarea', 'placeholder' => __('One name per line', 'epixreader')],
    ];

    echo '<div class="epix-meta-grid">';
    foreach ($fields as $key => $f) {
        $val = get_post_meta($post->ID, $key, true);
        echo '<div class="epix-meta-field" style="margin-bottom:15px;">';
        echo '<label for="' . esc_attr($key) . '" style="display:block;margin-bottom:5px;font-weight:bold;">' . esc_html($f['label']) . '</label>';
        
        if ($f['type'] === 'textarea') {
            echo '<textarea name="' . esc_attr($key) . '" id="' . esc_attr($key) . '" rows="3" style="width:100%;" placeholder="' . esc_attr($f['placeholder'] ?? '') . '">' . esc_textarea($val) . '</textarea>';
        } else {
            echo '<input type="' . esc_attr($f['type']) . '" name="' . esc_attr($key) . '" id="' . esc_attr($key) . '" value="' . esc_attr($val) . '" placeholder="' . esc_attr($f['placeholder'] ?? '') . '" style="width:100%;">';
        }
        echo '</div>';
    }
    echo '</div>';
}

add_action('save_post', function (int $post_id, \WP_Post $post): void {
    $types = ['epix_author', 'epix_artist', 'epix_studio', 'epix_publisher', 'epix_translator'];
    if (!in_array($post->post_type, $types, true)) return;
    if (!isset($_POST['epix_creator_nonce']) || !wp_verify_nonce($_POST['epix_creator_nonce'], 'epix_creator_meta')) return;
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;

    $fields = ['_epix_creator_website', '_epix_creator_twitter', '_epix_creator_pixiv', '_epix_creator_mal', '_epix_creator_country', '_epix_creator_birthday', '_epix_creator_aliases'];
    foreach ($fields as $key) {
        if (isset($_POST[$key])) {
            $val = $key === '_epix_creator_aliases' ? sanitize_textarea_field($_POST[$key]) : sanitize_text_field($_POST[$key]);
            update_post_meta($post_id, $key, wp_unslash($val));
        }
    }
}, 10, 2);