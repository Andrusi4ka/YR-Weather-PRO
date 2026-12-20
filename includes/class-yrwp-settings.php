<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * A widget's settings: one array in its post meta. Cleaned before they are
 * saved or previewed, brought up to date when they are read.
 */
class Settings
{
    const META = '_yrwp';

    const PERIODS = ['current', 'today', '7', '9'];
    const TEMPLATES = ['default', 'compact', 'manual', 'json'];
    private const OWN_HTML = ['current', 'today', 'today_item', '7', '7_item', '9', '9_item'];

    /** Only for those who may put any code on the site (may_write_code()). */
    private const CODE = ['custom_css', 'manual_templates'];

    /**
     * @param array $in Fields of the edit screen's form, unslashed.
     */
    public static function sanitize(array $in): array
    {
        $meta = [];
        foreach (['enabled', 'title_show', 'show_credit', 'manual_show_units', 'manual_show_today_7', 'manual_show_today_9'] as $key) {
            $meta[$key] = !empty($in[$key]) ? 1 : 0;
        }
        foreach (['lat', 'lon', 'city_name', 'city_lat', 'city_lon', 'custom_short_text'] as $key) {
            $meta[$key] = sanitize_text_field(self::text($in, $key));
        }

        $meta['location_mode'] = self::one_of($in, 'location_mode', ['manual_coords', 'city', 'visitor_geo']);
        $meta['city_timezone'] = MET::normalize_timezone($in['city_timezone'] ?? '');
        $meta['period'] = self::one_of($in, 'period', self::PERIODS);
        $meta['template_map'] = self::template_map($in['template_map'] ?? []);
        $meta['refresh'] = max(300, (int) ($in['refresh'] ?? 1800));
        $meta['today_manual_step'] = max(1, min(3, (int) ($in['today_manual_step'] ?? 1)));
        $meta['custom_class'] = sanitize_html_class(self::text($in, 'custom_class'));
        $meta['custom_css'] = self::sanitize_css(self::text($in, 'custom_css'));
        $meta['custom_long_text'] = wp_kses_post(self::text($in, 'custom_long_text'));
        $meta['manual_templates'] = self::own_html($in['manual_templates'] ?? []);

        return $meta;
    }

    private static function text(array $in, string $key): string
    {
        return is_scalar($in[$key] ?? null) ? (string) $in[$key] : '';
    }

    /** The first of $values when it is none of them. */
    private static function one_of(array $in, string $key, array $values): string
    {
        $value = self::text($in, $key);

        return in_array($value, $values, true) ? $value : $values[0];
    }

    /**
     * @param mixed $in Period => template chosen for it.
     */
    private static function template_map($in): array
    {
        $map = [];
        foreach (self::PERIODS as $period) {
            $slugs = array_map(static function (string $template) use ($period): string {
                return $period . '-' . $template;
            }, self::TEMPLATES);
            $map[$period] = self::one_of(is_array($in) ? $in : [], $period, $slugs);
        }

        return $map;
    }

    /**
     * @param mixed $in Template => HTML; an empty one gets the starting HTML back.
     */
    private static function own_html($in): array
    {
        $templates = [];
        foreach (self::OWN_HTML as $key) {
            $html = wp_kses_post(self::text(is_array($in) ? $in : [], $key));
            $templates[$key] = trim($html) !== '' ? $html : Own_HTML::starting($key);
        }

        return $templates;
    }

    /**
     * Custom CSS as it may go inside <style>: nothing that ends it. "<" itself
     * is CSS ("@media (width < 600px)"), so is ">", which older versions saved
     * as "&gt;".
     */
    public static function sanitize_css(string $css): string
    {
        $css = (string) preg_replace('#</?style\b[^>]*>#i', '', str_replace('&gt;', '>', $css));

        return trim(str_replace('</', '<\\/', $css));
    }

    /** Own HTML and CSS reach every visitor of the site. */
    public static function may_write_code(): bool
    {
        return current_user_can('unfiltered_html') || current_user_can(Roles::ALL);
    }

    /**
     * The form's fields as settings: the code of those who may not write it
     * stays as it was saved.
     *
     * @param array $in      Fields, unslashed.
     * @param int   $post_id Widget.
     */
    public static function from_form(array $in, int $post_id): array
    {
        if (!self::may_write_code()) {
            $in = array_intersect_key(self::get($post_id), array_flip(self::CODE)) + array_diff_key($in, array_flip(self::CODE));
        }

        return self::sanitize($in);
    }

    public static function save(int $post_id, array $in): void
    {
        update_post_meta($post_id, self::META, wp_slash(self::from_form($in, $post_id)));
    }

    /** @return array [] for a new widget. */
    public static function get(int $post_id): array
    {
        $meta = get_post_meta($post_id, self::META, true);
        if (!is_array($meta)) {
            return [];
        }

        $meta = self::nine_days($meta);
        foreach ((array) ($meta['manual_templates'] ?? []) as $key => $html) {
            $meta['manual_templates'][$key] = self::repair_quotes((string) $html);
        }
        if (isset($meta['custom_long_text'])) {
            $meta['custom_long_text'] = self::repair_quotes((string) $meta['custom_long_text']);
        }

        return $meta;
    }

    /** Versions before 9 called the 9-day forecast "14". */
    private static function nine_days(array $meta): array
    {
        if (($meta['period'] ?? '') === '14') {
            $meta['period'] = '9';
        }
        if (isset($meta['template_map']['14'])) {
            $meta['template_map'] += ['9' => str_replace('14-', '9-', (string) $meta['template_map']['14'])];
            unset($meta['template_map']['14']);
        }
        foreach (['14' => '9', '14_item' => '9_item'] as $old => $new) {
            if (isset($meta['manual_templates'][$old])) {
                $meta['manual_templates'] += [$new => $meta['manual_templates'][$old]];
                unset($meta['manual_templates'][$old]);
            }
        }

        return $meta;
    }

    /**
     * HTML saved by 9.2.0 and older on WordPress 7.2, whose wp_kses_post()
     * takes class=\"a\" apart: class="&quot;a&quot;" is class="a" again.
     * Quotes further in, as round a font's name, are right.
     */
    private static function repair_quotes(string $html): string
    {
        return (string) preg_replace_callback('/<[a-z][^<>]*>/i', static function (array $tag): string {
            return (string) preg_replace('/="(?:&quot;|&apos;)+([^"]*?)(?:&quot;|&apos;)*"/', '="$1"', $tag[0]);
        }, $html);
    }
}
