<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

class Icons
{
    const WEATHER_SUBDIR = 'yrwp-icons';
    const DETAIL_SUBDIR = 'yrwp-detail-icons';
    const WEATHER_BUILTIN_DIR = 'assets/icons/weather/svg';
    const DETAIL_BUILTIN_DIR = 'assets/icons/details';

    public static function init()
    {
        add_action('admin_post_yrwp_icons_upload', [__CLASS__, 'handle_upload']);
        add_action('admin_post_yrwp_icons_delete', [__CLASS__, 'handle_delete']);
    }

    /**
     * The weather icon for MET's code, to print in the page: one's own, else
     * the built-in one, else a cloud. '' without a code.
     */
    public static function weather_svg(string $symbol_code): string
    {
        static $icons = [];
        $name = sanitize_file_name($symbol_code);
        if ($name === '') {
            return '';
        }
        if (!isset($icons[$name])) {
            $own = self::custom_dir_abs('weather') . $name . '.svg';
            $built_in = self::builtin_dir_abs('weather') . $name . '.svg';
            // Cleaned here too: it may have been uploaded to an older version, or by FTP.
            $icons[$name] = file_exists($own) ? Svg::clean((string) file_get_contents($own)) : '';
            if ($icons[$name] === '') {
                $icons[$name] = (string) file_get_contents(file_exists($built_in) ? $built_in : self::builtin_dir_abs('weather') . 'cloudy.svg');
            }
        }

        return $icons[$name];
    }

    /** The icon of one of MET's fields, '' when it has none. */
    public static function detail_img(string $field, string $class = ''): string
    {
        $url = self::get_detail_icon_url(Forecast::FIELDS[$field] ?? '');

        return $url === '' ? '' : '<img' . ($class !== '' ? ' class="' . esc_attr($class) . '"' : '') . ' src="' . esc_url($url) . '" alt="' . esc_attr(I18N::field_label($field)) . '">';
    }

    public static function get_detail_icon_url(string $filename): string
    {
        $filename = sanitize_file_name($filename);
        if ($filename === '') {
            return '';
        }

        $custom_file = self::custom_dir_abs('details') . $filename;
        if (file_exists($custom_file)) {
            return self::custom_dir_url('details') . rawurlencode($filename);
        }

        $builtin_file = self::builtin_dir_abs('details') . $filename;
        if (file_exists($builtin_file)) {
            return YRWP_URL . self::DETAIL_BUILTIN_DIR . '/' . rawurlencode($filename);
        }

        return '';
    }

    private static function custom_dir_abs(string $type): string
    {
        $u = wp_upload_dir();
        $subdir = $type === 'details' ? self::DETAIL_SUBDIR : self::WEATHER_SUBDIR;
        return trailingslashit($u['basedir']) . $subdir . '/';
    }

    private static function custom_dir_url(string $type): string
    {
        $u = wp_upload_dir();
        $subdir = $type === 'details' ? self::DETAIL_SUBDIR : self::WEATHER_SUBDIR;
        return trailingslashit($u['baseurl']) . $subdir . '/';
    }

    private static function builtin_dir_abs(string $type): string
    {
        $dir = $type === 'details' ? self::DETAIL_BUILTIN_DIR : self::WEATHER_BUILTIN_DIR;
        return trailingslashit(YRWP_PATH . $dir);
    }

    private static function ensure_dir(string $type): bool
    {
        $dir = self::custom_dir_abs($type);
        if (!file_exists($dir)) {
            return wp_mkdir_p($dir);
        }

        return is_dir($dir) && is_writable($dir);
    }

    private static function list_builtin_svgs(string $type): array
    {
        $dir = self::builtin_dir_abs($type);
        if (!is_dir($dir)) return [];

        $files = glob($dir . '*.svg');
        if (!$files) return [];

        usort($files, static fn($a, $b) => strcmp(basename($a), basename($b)));
        return $files;
    }

    /** Icon's file => its token in one's own HTML. */
    private static function detail_icon_tokens(): array
    {
        return array_map(static function (string $token): string {
            return '{{ ' . $token . ' }}';
        }, Own_HTML::icon_tokens());
    }

    /** What redirect() may say. */
    private const NOTICES = [
        'saved' => 'success',
        'reset' => 'success',
        'no_file' => 'error',
        'not_writable' => 'error',
        'not_svg' => 'error',
        'not_found' => 'error',
    ];

    public static function render_notice(): void
    {
        $notice = sanitize_key($_GET['yrwp_notice'] ?? '');
        if (isset(self::NOTICES[$notice])) {
            echo '<div class="notice is-dismissible notice-' . esc_attr(self::NOTICES[$notice]) . '"><p>' . esc_html(I18N::t('icon_' . $notice)) . '</p></div>';
        }
    }

    /**
     * Every icon as a card: the one shown now, and buttons to put one's own
     * in its place or to go back to the built-in one.
     *
     * @param string $type "weather" or "details".
     */
    public static function render(string $type): void
    {
        $type = self::normalize_type($type);
        $tokens = $type === 'details' ? self::detail_icon_tokens() : [];

        echo '<p class="yrwp-icons-intro">' . wp_kses_post(I18N::t($type . '_icons_help')) . '</p><div class="yrwp-icons">';
        foreach (self::list_builtin_svgs($type) as $file) {
            $name = basename($file);
            $is_own = file_exists(self::custom_dir_abs($type) . $name);
            self::render_icon($type, $name, $is_own, $tokens[$name] ?? '');
        }
        echo '</div>';
    }

    private static function render_icon(string $type, string $name, bool $is_own, string $token): void
    {
        $base = YRWP_URL . ($type === 'details' ? self::DETAIL_BUILTIN_DIR : self::WEATHER_BUILTIN_DIR) . '/';
        $src = ($is_own ? self::custom_dir_url($type) : $base) . rawurlencode($name);
        // A replaced file keeps its name: the browser must not show the old one.
        $src .= $is_own ? '?' . filemtime(self::custom_dir_abs($type) . $name) : '';
        $code = basename($name, '.svg');

        echo '<div class="yrwp-icon' . ($is_own ? ' is-own' : '') . '">';
        echo '<img src="' . esc_url($src) . '" alt="" loading="lazy">';
        echo '<strong>' . esc_html($type === 'weather' ? self::weather_name($code) : ucfirst(str_replace('_', ' ', $code))) . '</strong>';
        echo '<code>' . esc_html($token !== '' ? $token : $name) . '</code>';

        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('yrwp_icons_upload', 'yrwp_icons_nonce');
        echo '<input type="hidden" name="action" value="yrwp_icons_upload">';
        echo '<input type="hidden" name="icon_type" value="' . esc_attr($type) . '">';
        echo '<input type="hidden" name="force_name" value="' . esc_attr($name) . '">';
        echo '<label class="button button-small">' . esc_html(I18N::t('icon_replace')) . '<input type="file" name="svg" class="yrwp-icon-file screen-reader-text" accept=".svg,image/svg+xml"></label>';
        if ($is_own) {
            $url = add_query_arg(['action' => 'yrwp_icons_delete', 'icon_type' => $type, 'file' => rawurlencode($name)], admin_url('admin-post.php'));
            echo ' <a class="yrwp-icon-reset" href="' . esc_url(wp_nonce_url($url, 'yrwp_icons_delete', 'yrwp_icons_nonce')) . '">' . esc_html(I18N::t('icon_reset_link')) . '</a>';
        }
        echo '</form></div>';
    }

    /**
     * @param string $code MET's symbol code, perhaps with _day, _night or _polartwilight.
     */
    private static function weather_name(string $code): string
    {
        $time = preg_match('/_(day|night|polartwilight)$/', $code, $match) ? $match[1] : '';

        $plain = $time !== '' ? str_replace('_' . $time, '_day', $code) : $code;

        return I18N::symbol_description($plain) . ($time !== '' ? ' (' . I18N::t('time_' . $time) . ')' : '');
    }

    public static function handle_upload()
    {
        if (!current_user_can('manage_options')) wp_die('Forbidden', '', ['response' => 403]);
        check_admin_referer('yrwp_icons_upload', 'yrwp_icons_nonce');

        $type = self::normalize_type(sanitize_key($_POST['icon_type'] ?? ''));

        if (empty($_FILES['svg']['tmp_name'])) self::redirect('no_file', $type);
        if (!self::ensure_dir($type)) self::redirect('not_writable', $type);

        // Only in place of a built-in icon.
        $name = sanitize_file_name(wp_unslash($_POST['force_name'] ?? ''));
        if (!in_array($name, array_map('basename', self::list_builtin_svgs($type)), true)) self::redirect('not_found', $type);

        $raw = file_get_contents($_FILES['svg']['tmp_name']);
        if ($raw === false) self::redirect('no_file', $type);

        $clean = Svg::clean($raw);
        if ($clean === '') self::redirect('not_svg', $type);

        $dest = self::custom_dir_abs($type) . $name;
        if (!file_put_contents($dest, $clean)) {
            self::redirect('not_writable', $type);
        }

        self::redirect('saved', $type);
    }

    public static function handle_delete()
    {
        if (!current_user_can('manage_options')) wp_die('Forbidden', '', ['response' => 403]);
        check_admin_referer('yrwp_icons_delete', 'yrwp_icons_nonce');

        $type = self::normalize_type(sanitize_key($_GET['icon_type'] ?? ''));
        $file = sanitize_file_name(wp_unslash($_GET['file'] ?? ''));
        $path = self::custom_dir_abs($type) . $file;

        if (!$file || !file_exists($path)) self::redirect('not_found', $type);

        unlink($path);
        self::redirect('reset', $type);
    }

    private static function normalize_type(string $type): string
    {
        return $type === 'details' ? 'details' : 'weather';
    }

    private static function redirect(string $notice, string $type): void
    {
        wp_safe_redirect(Admin::url($type, ['yrwp_notice' => $notice]));
        exit;
    }
}
