<?php
/**
 * EpixReader - REST API Extensions
 */

defined('ABSPATH') || exit('!');

add_action('rest_api_init', 'epix_register_rest_fields');

function epix_register_rest_fields(): void
{

    // ── Series fields ──────────────────────────────────────────────────────────
    $series_fields = [
        'epix_alternative' => '_epix_alternative',
        'epix_score' => '_epix_score',
        'epix_year' => '_epix_year',
        'epix_country' => '_epix_country',
        'epix_serialization' => '_epix_serialization',
        'epix_is_nsfw' => '_epix_is_nsfw',
        'epix_is_hot' => '_epix_is_hot',
        'epix_is_project' => '_epix_is_project',
    ];

    foreach ($series_fields as $field => $meta_key) {
        register_rest_field('series', $field, [
            'get_callback' => fn($obj) => get_post_meta($obj['id'], $meta_key, true),
            'update_callback' => null,
            'schema' => null,
        ]);
    }

    // Taxonomy fields
    $tax_fields = [
        'epix_type' => 'epix_types',
        'epix_status' => 'epix_status',
    ];

    foreach ($tax_fields as $field => $tax) {
        register_rest_field('series', $field, [
            'get_callback' => function ($obj) use ($tax) {
                $terms = wp_get_object_terms($obj['id'], $tax);
                return !empty($terms) ? ['id' => $terms[0]->term_id, 'slug' => $terms[0]->slug, 'name' => $terms[0]->name] : null;
            },
            'schema' => null,
        ]);
    }

    // Cover images
    register_rest_field('series', 'epix_covers', [
        'get_callback' => function ($obj) {
            $id = $obj['id'];
            return [
                'thumbnail' => get_the_post_thumbnail_url($id, 'epix-cover-sm'),
                'medium' => get_the_post_thumbnail_url($id, 'epix-cover'),
                'large' => get_the_post_thumbnail_url($id, 'epix-cover-lg'),
                'full' => get_the_post_thumbnail_url($id, 'full'),
            ];
        },
        'schema' => null,
    ]);

    // Latest chapters
    register_rest_field('series', 'epix_latest_chapters', [
        'get_callback' => fn($obj) => epix_get_latest_chapters($obj['id']),
        'schema' => null,
    ]);

    // Creators (authors/artists/studios)
    foreach (['authors', 'artists', 'studios'] as $ct) {
        register_rest_field('series', "epix_{$ct}", [
            'get_callback' => function ($obj) use ($ct) {
                $ids = get_post_meta($obj['id'], "_epix_series_{$ct}", true);
                if (!is_array($ids) || empty($ids))
                    return [];

                $result = [];
                foreach ($ids as $id) {
                    $creator = get_post($id);
                    if ($creator) {
                        $result[] = [
                            'id' => $creator->ID,
                            'name' => $creator->post_title,
                            'url' => get_permalink($creator->ID)
                        ];
                    }
                }
                return $result;
            },
            'schema' => null,
        ]);
    }

    // Scans
    register_rest_field('series', 'epix_scans', [
        'get_callback' => function ($obj) {
            $scans = epix_get_series_scans($obj['id']);
            $result = ['current' => [], 'past' => []];
            foreach (['current', 'past'] as $type) {
                foreach ((array) ($scans[$type] ?? []) as $tid) {
                    $scan = get_post((int) $tid);
                    if ($scan) {
                        $result[$type][] = [
                            'id' => $scan->ID,
                            'name' => $scan->post_title,
                            'url' => get_permalink($scan->ID),
                        ];
                    }
                }
            }
            return $result;
        },
        'schema' => null,
    ]);

    // Views
    register_rest_field('series', 'epix_views', [
        'get_callback' => fn($obj) => [
            'total' => epix_get_views($obj['id'], 'total'),
            'weekly' => epix_get_views($obj['id'], 'weekly'),
            'monthly' => epix_get_views($obj['id'], 'monthly'),
        ],
        'schema' => null,
    ]);

    // ── Chapter / post fields ─────────────────────────────────────────────────

    register_rest_field('chapter', 'epix_chapter_number', [
        'get_callback' => fn($obj) => get_post_meta($obj['id'], '_epix_chapter_number', true),
        'schema' => null,
    ]);
    register_rest_field('chapter', 'epix_chapter_title', [
        'get_callback' => fn($obj) => get_post_meta($obj['id'], '_epix_chapter_title', true),
        'schema' => null,
    ]);
    register_rest_field('chapter', 'epix_series_id', [
        'get_callback' => fn($obj) => (int) get_post_meta($obj['id'], '_epix_series_id', true),
        'schema' => null,
    ]);
    register_rest_field('chapter', 'epix_chapter_scans', [
        'get_callback' => fn($obj) => epix_get_chapter_scans($obj['id']),
        'schema' => null,
    ]);
    register_rest_field('chapter', 'epix_chapter_credits', [
        'get_callback' => function ($obj) {
            $credits = epix_get_chapter_credits($obj['id']);
            return array_map(function ($c) {
                return [
                    'member' => $c['user']->display_name,
                    'member_id' => $c['user']->ID,
                    'roles' => $c['roles'],
                    'role_labels' => $c['role_labels'],
                ];
            }
                , $credits);
        },
        'schema' => null,
    ]);
}

// ── Custom REST Endpoints ──────────────────────────────────────────────────────

add_action('rest_api_init', function (): void {

    // GET /wp-json/epix/v1/series/{id}/chapters
    register_rest_route('epix/v1', '/series/(?P<id>\d+)/chapters', [
        'methods' => 'GET',
        'callback' => function (\WP_REST_Request $req) {
            $series_id = (int) $req->get_param('id');
            $chapters = epix_get_series_chapters($series_id);

            $data = array_map(function ($ch) {
                return [
                    'id' => $ch->ID,
                    'title' => $ch->post_title,
                    'chapter_number' => get_post_meta($ch->ID, '_epix_chapter_number', true),
                    'chapter_title' => get_post_meta($ch->ID, '_epix_chapter_title', true),
                    'date' => $ch->post_date,
                    'url' => get_permalink($ch->ID),
                ];
            }
                , $chapters);

            return new \WP_REST_Response($data, 200);
        }
        ,
        'permission_callback' => '__return_true',
    ]);

    // POST /wp-json/epix/v1/views/{id}
    register_rest_route('epix/v1', '/views/(?P<id>\d+)', [
        'methods' => 'POST',
        'callback' => function (\WP_REST_Request $req) {
            $post_id = (int) $req->get_param('id');
            if (!get_post($post_id))
                return new \WP_REST_Response(['error' => 'Post not found'], 404);

            epix_increment_views($post_id);
            return new \WP_REST_Response(['success' => true, 'views' => epix_get_views($post_id)], 200);
        }
        ,
        'permission_callback' => '__return_true',
    ]);

    // GET /wp-json/epix/v1/search?q=...
    register_rest_route('epix/v1', '/search', [
        'methods' => 'GET',
        'callback' => function (\WP_REST_Request $req) {
            $query = sanitize_text_field($req->get_param('q') ?? '');
            $limit = min(20, absint($req->get_param('limit') ?? 10));

            if (strlen($query) < 2)
                return new \WP_REST_Response([], 200);

            $posts = get_posts([
                's' => $query,
                'post_type' => 'series',
                'posts_per_page' => $limit,
                'post_status' => 'publish',
            ]);

            $data = array_map(function ($p) {
                return [
                    'id' => $p->ID,
                    'title' => $p->post_title,
                    'type' => get_post_meta($p->ID, '_epix_type', true),
                    'status' => get_post_meta($p->ID, '_epix_status', true),
                    'cover' => get_the_post_thumbnail_url($p->ID, 'epix-cover-sm'),
                    'url' => get_permalink($p->ID),
                    'latest_ch' => epix_get_latest_chapters($p->ID, 1)[0] ?? null,
                ];
            }
                , $posts);

            return new \WP_REST_Response($data, 200);
        }
        ,
        'permission_callback' => '__return_true',
        'args' => [
            'q' => ['required' => true, 'sanitize_callback' => 'sanitize_text_field'],
            'limit' => ['default' => 10, 'sanitize_callback' => 'absint'],
        ],
    ]);
    // GET /wp-json/epix/v1/mangaupdates/{id}
    register_rest_route('epix/v1', '/mangaupdates/(?P<id>[a-zA-Z0-9]+)', [
        'methods' => 'GET',
        'callback' => function (\WP_REST_Request $req) {
            $mu_id = sanitize_text_field($req->get_param('id'));

            // MangaUpdates API v1 expects integer IDs, but the website uses alphanumeric base36 IDs.
            if (!ctype_digit($mu_id)) {
                $mu_id = base_convert($mu_id, 36, 10);
            }

            $url = "https://api.mangaupdates.com/v1/series/{$mu_id}";
            
            $resp = wp_remote_get($url, ['timeout' => 15]);
            if (is_wp_error($resp))
                return new \WP_REST_Response(['error' => $resp->get_error_message()], 500);

            $code = wp_remote_retrieve_response_code($resp);
            if ($code !== 200)
                return new \WP_REST_Response(['error' => "MangaUpdates API returned status $code"], 500);

            $body = wp_remote_retrieve_body($resp);
            $json = json_decode($body, true);
            if (!$json || empty($json['title']))
                return new \WP_REST_Response(['error' => 'Invalid data from MangaUpdates'], 500);

            $data = [
                'title'         => $json['title'] ?? '',
                'description'   => $json['description'] ?? '',
                'year'          => $json['year'] ?? '',
                'type'          => !empty($json['type'])   ? sanitize_title($json['type']) : '',
                'status'        => !empty($json['status']) ? sanitize_title($json['status']) : '',
                'score'         => !empty($json['rating']['average']) ? number_format((float)$json['rating']['average'], 1) : '0.0',
                'serialization' => $json['serialization'] ?? '',
                'genres'        => [],
                'genre_ids'     => [],
                'associated'    => [],
                'authors'       => [],
                'artists'       => [],
                'type_id'       => null,
                'status_id'     => null,
            ];

            if (!empty($json['genres']) && is_array($json['genres'])) {
                $data['genres'] = array_column($json['genres'], 'genre');
                foreach ($data['genres'] as $gn) {
                    $term = get_term_by('name', $gn, 'epix_genres');
                    if ($term) $data['genre_ids'][] = $term->term_id;
                }
            }

            if (!empty($data['type'])) {
                $term = get_term_by('slug', $data['type'], 'epix_types') ?: get_term_by('name', $json['type'], 'epix_types');
                if ($term) $data['type_id'] = $term->term_id;
            }

            if (!empty($data['status'])) {
                $s_slug = $data['status'];
                if ($s_slug === 'complete') $s_slug = 'completed'; // Handle common mismatch
                $term = get_term_by('slug', $s_slug, 'epix_status') ?: get_term_by('name', $json['status'], 'epix_status');
                if ($term) $data['status_id'] = $term->term_id;
            }

            if (!empty($json['associated']) && is_array($json['associated'])) {
                $data['associated'] = array_column($json['associated'], 'title');
            }

            // Helper to get or create creator
            $get_or_create_creator = function ($name, $pt) {
                $exists = get_page_by_title($name, OBJECT, $pt);
                if ($exists)
                    return ['id' => $exists->ID, 'name' => $exists->post_title];
                $new_id = wp_insert_post([
                    'post_title'  => $name,
                    'post_type'   => $pt,
                    'post_status' => 'publish',
                ]);
                return ['id' => $new_id, 'name' => $name];
            };

            if (!empty($json['authors']) && is_array($json['authors'])) {
                foreach ($json['authors'] as $auth) {
                    $name = $auth['name'] ?? '';
                    $type = strtolower($auth['type'] ?? '');
                    if (!$name)
                        continue;

                    if (strpos($type, 'art') !== false) {
                        $data['artists'][] = $get_or_create_creator($name, 'epix_artist');
                    } else {
                        $data['authors'][] = $get_or_create_creator($name, 'epix_author');
                    }
                }
            }

            // Deduplicate
            $data['artists'] = array_map('unserialize', array_unique(array_map('serialize', $data['artists'])));
            $data['authors'] = array_map('unserialize', array_unique(array_map('serialize', $data['authors'])));

            return new \WP_REST_Response(['data' => $data], 200);
        }
        ,
        'permission_callback' => function () {
            return current_user_can('edit_posts');
        }
        ,
    ]);
});