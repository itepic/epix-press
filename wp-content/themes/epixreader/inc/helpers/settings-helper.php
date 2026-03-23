<?php
/**
 * EpixReader Settings Helper Class
 * Provides a centralized way to access theme settings and common data.
 */

defined('ABSPATH') || exit;

class Epix {
    private static $settings = null;
    private static $translations = null;

    /**
     * Get a theme setting
     */
    public static function get(string $key, $default = '') {
        if (self::$settings === null) {
            self::$settings = get_option('epix_settings', []);
        }
        return self::$settings[$key] ?? $default;
    }

    /**
     * Get the current theme language
     */
    public static function get_lang() {
        return self::get('theme_lang', 'en');
    }

    /**
     * Get all available languages in the inc/lang directory
     */
    public static function get_available_langs() {
        static $available_langs = null;
        if ($available_langs !== null) return $available_langs;

        $langs = [];
        $dir = EPIX_DIR . '/inc/lang';
        
        if (is_dir($dir)) {
            $files = glob($dir . '/*.php');
            foreach ($files as $file) {
                $basename = basename($file, '.php');
                $data = include $file;
                $langs[$basename] = $data['__name'] ?? strtoupper($basename);
            }
        }
        
        if (!isset($langs['en'])) {
            $langs['en'] = 'English (Default)';
        }
        
        $available_langs = $langs;
        return $langs;
    }

    /**
     * Translate a string using the custom dictionary
     */
    public static function translate($text) {
        if (self::$translations === null) {
            $lang = self::get_lang();
            $file = EPIX_DIR . "/inc/lang/{$lang}.php";
            
            if (file_exists($file)) {
                self::$translations = include $file;
            } else {
                self::$translations = [];
            }
        }

        return self::$translations[$text] ?? $text;
    }
}
