<?php
/**
 * EpixReader - Cache System
 */

defined('ABSPATH') || exit('!');

class EpixCache
{

    private static string $base_dir = '';

    // ── Init ──────────────────────────────────────────────────────────────────

    public static function init(): void
    {
        self::$base_dir = WP_CONTENT_DIR . '/cache/epixreader';
    }

    public static function is_enabled(): bool
    {
        return get_option('epix_settings', [])['cache_enabled'] ?? false;
    }

    private static function cache_dir(string $sub = ''): string
    {
        if (!self::$base_dir)
            self::init();
        $path = rtrim(self::$base_dir, '/');
        if ($sub)
            $path .= '/' . trim($sub, '/');
        return $path;
    }

    private static function ensure_dir(string $path): bool
    {
        if (is_dir($path))
            return is_writable($path);
        if (!is_writable(dirname($path)))
            return false;
        return wp_mkdir_p($path);
    }

    private static function key_to_filename(string $key): string
    {
        return md5($key);
    }

    // ── Fragment Cache ────────────────────────────────────────────────────────

    public static function fragment(string $key, int $ttl, callable $fn): void
    {
        if (!self::is_enabled()) {
            call_user_func($fn);
            return;
        }

        $dir = self::cache_dir('fragments');
        $file = $dir . '/' . self::key_to_filename($key);

        if (!self::ensure_dir($dir)) {
            call_user_func($fn);
            return;
        }

        if (is_file($file)) {
            $data = @unserialize(@file_get_contents($file));
            if (is_array($data) && isset($data['expire']) && $data['expire'] > time()) {
                echo '<!-- epix-cache-start:' . esc_html($key) . ' -->';
                echo $data['content'];
                echo '<!-- epix-cache-end -->';
                return;
            }
            @unlink($file);
        }

        ob_start();
        call_user_func($fn);
        $content = ob_get_clean();

        @file_put_contents($file, serialize([
            'expire' => time() + $ttl,
            'content' => $content,
        ]));

        echo $content;
    }

    public static function fragment_flush(string $key): bool
    {
        $dir = self::cache_dir('fragments');
        $file = $dir . '/' . self::key_to_filename($key);
        if (is_file($file))
            return @unlink($file);
        return true;
    }

    // ── Object Cache ──────────────────────────────────────────────────────────

    public static function set(string $key, mixed $data, int $ttl = 3600): bool
    {
        if (!self::is_enabled())
            return false;

        $dir = self::cache_dir('objects');
        $file = $dir . '/' . self::key_to_filename($key);

        if (!self::ensure_dir($dir))
            return false;

        return (bool)@file_put_contents($file, serialize([
            'expire' => time() + $ttl,
            'data' => $data,
        ]));
    }

    public static function get(string $key): mixed
    {
        $dir = self::cache_dir('objects');
        $file = $dir . '/' . self::key_to_filename($key);

        if (!is_file($file))
            return false;

        $data = @unserialize(@file_get_contents($file));
        if (!is_array($data) || !isset($data['expire'])) {
            @unlink($file);
            return false;
        }

        if ($data['expire'] < time()) {
            @unlink($file);
            return false;
        }

        return $data['data'];
    }

    public static function delete(string $key): bool
    {
        $dir = self::cache_dir('objects');
        $file = $dir . '/' . self::key_to_filename($key);
        if (is_file($file))
            return @unlink($file);
        return true;
    }

    // ── Flush All ─────────────────────────────────────────────────────────────

    public static function flush(): void
    {
        foreach (['fragments', 'objects', 'ajax'] as $sub) {
            self::flush_dir(self::cache_dir($sub));
        }
    }

    private static function flush_dir(string $dir): void
    {
        if (!is_dir($dir))
            return;
        foreach (scandir($dir) as $file) {
            if ($file === '.' || $file === '..')
                continue;
            $path = $dir . '/' . $file;
            if (is_file($path))
                @unlink($path);
        }
    }

    // ── Related Cache (series/Chapter) ─────────────────────────────────────────

    public static function flush_related(int $post_id): void
    {
        self::delete('series_post_' . $post_id);
        self::delete('series_chapters_' . $post_id);
        self::delete('series_latest_' . $post_id);
        self::delete('series_people_' . $post_id);
        self::delete('search_item_' . $post_id);
        self::fragment_flush('series_slider');
        self::fragment_flush('home_latest');
        self::third_party_flush($post_id);
    }

    public static function third_party_flush(int $post_id): void
    {
        // LiteSpeed
        if (function_exists('litespeed_purge_single_post')) {
            litespeed_purge_single_post($post_id);
        }
        // WP Fastest Cache
        if (!empty($GLOBALS['wp_fastest_cache'])) {
            try {
                $GLOBALS['wp_fastest_cache']->singleDeleteCache(false, $post_id);
            }
            catch (\Throwable $e) {
            }
        }
        // W3 Total Cache
        if (function_exists('w3tc_flush_post')) {
            w3tc_flush_post($post_id);
        }
    }

    // ── Remember Helper ───────────────────────────────────────────────────────

    public static function remember(string $key, int $ttl, callable $fn): mixed
    {
        $cached = self::get($key);
        if ($cached !== false)
            return $cached;

        $result = call_user_func($fn);
        self::set($key, $result, $ttl);
        return $result;
    }
}

// Init + AJAX flush handler
EpixCache::init();

add_action('wp_ajax_epix_flush_cache', function (): void {
    check_ajax_referer('epix_admin_nonce', 'nonce');
    if (!current_user_can('manage_options'))
        wp_send_json_error('Unauthorized');
    EpixCache::flush();
    wp_send_json_success(__('Cache cleared successfully.', 'epixreader'));
});