<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * The plugin's texts in its three languages (languages/), and dates and
 * values in words.
 */
class I18N
{
    private const DEFAULT_LANGUAGE = 'en';

    /** The user meta with the language chosen for the admin screens. */
    const KEY = 'yrwp_language';

    /** The languages the plugin speaks, by their own names. */
    const NAMES = [
        'en' => 'English',
        'nb' => 'Norsk',
        'uk' => 'Українська',
    ];

    private const UNITS = [
        'air_temperature' => ' °C',
        'wind_speed' => ' m/s',
        'wind_from_direction' => ' °',
        'relative_humidity' => ' %',
        'air_pressure_at_sea_level' => ' hPa',
        'cloud_area_fraction' => ' %',
        'precipitation_amount' => ' mm',
    ];

    /** @var bool Texts for the site's visitors, made in the admin (the preview). */
    public static $for_site = false;

    /** @var array File in languages/ => what it holds. */
    private static $files = [];

    /**
     * @return string Language the user chose for the admin screens, '' for WordPress's.
     */
    public static function chosen(): string
    {
        $chosen = function_exists('wp_get_current_user') ? get_user_meta(get_current_user_id(), self::KEY, true) : '';

        return is_string($chosen) && isset(self::NAMES[$chosen]) ? $chosen : '';
    }

    /**
     * Language of the plugin's texts. In the admin the one the user chose;
     * otherwise from WordPress: the user's admin language in the admin, the
     * site language on the site. Ukrainian and Norwegian have their own
     * texts, every other locale gets English.
     */
    public static function get_language(): string
    {
        $chosen = is_admin() && !self::$for_site ? self::chosen() : '';
        if ($chosen !== '') {
            return $chosen;
        }

        $locale = strtolower((string) determine_locale());
        if (strpos($locale, 'uk') === 0) {
            return 'uk';
        }

        return in_array(substr($locale, 0, 2), ['nb', 'nn', 'no'], true) ? 'nb' : self::DEFAULT_LANGUAGE;
    }

    private static function file(string $name): array
    {
        if (!isset(self::$files[$name])) {
            self::$files[$name] = require YRWP_PATH . 'includes/languages/' . $name . '.php';
        }

        return self::$files[$name];
    }

    /**
     * @param string     $group A part of languages/{language}.php.
     * @param string|int $key   Key in it.
     */
    private static function find(string $group, $key): string
    {
        return self::file(self::get_language())[$group][$key] ?? self::file(self::DEFAULT_LANGUAGE)[$group][$key] ?? '';
    }

    public static function t(string $key, array $replacements = []): string
    {
        $text = self::find('texts', $key) ?: $key;
        foreach ($replacements as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }

        return $text;
    }

    /** The Info tab. */
    public static function info_content(): array
    {
        return self::file('info-' . self::get_language());
    }

    /**
     * What the tokens of one's own HTML mean.
     *
     * @param string $template "current", "today", "days" or "day_item".
     */
    public static function tokens(string $template): array
    {
        return self::file('tokens-' . self::get_language())[$template] ?? [];
    }

    public static function field_label(string $key): string
    {
        return self::find('fields', $key) ?: ucwords(str_replace('_', ' ', $key));
    }

    public static function symbol_description(?string $code): string
    {
        if (!$code) {
            return '';
        }

        return self::find('symbols', $code) ?: self::precipitation($code) ?: ucwords(str_replace(['_', '-'], ' ', $code));
    }

    /**
     * MET's other codes are put together, so their words are too:
     * "heavysleetshowersandthunder_day". (Two kinds are misspelt by MET
     * itself: "lightssleet…" and "lightssnow…".)
     */
    private static function precipitation(string $code): string
    {
        if (!preg_match('/^(lights?(?=s?(?:sleet|snow|rain))|heavy)?(rain|sleet|snow)(showers)?(andthunder)?(_|$)/', $code, $match)) {
            return '';
        }

        $language = self::get_language();
        $strength = $match[1] === '' ? '' : self::find('precipitation', $match[1] === 'heavy' ? 'heavy' : 'light');
        $what = self::find('precipitation', $match[2]);

        if (!empty($match[3]) && $language === 'nb') {
            $strength .= $strength !== '' ? 'e' : '';
            $what .= 'byger';
        } elseif (!empty($match[3])) {
            $what = $language === 'uk' ? 'короткочасний ' . $what : $what . ' showers';
        }

        $text = trim($strength . ' ' . $what) . (!empty($match[4]) ? self::find('precipitation', 'thunder') : '');

        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }

    /** @param mixed $value */
    public static function format_value(string $key, $value): string
    {
        return $value === null || $value === '' ? '' : $value . (self::UNITS[$key] ?? '');
    }

    /*
     * Dates: in $zone, the place's, or the site's without it. A whole day is
     * given by its noon (Forecast::day()).
     */

    public static function format_date(int $timestamp, ?\DateTimeZone $zone = null): string
    {
        return (string) wp_date((string) get_option('date_format', 'F j, Y'), $timestamp, $zone);
    }

    /** For "today, compact" templates copied to themes from older versions. */
    public static function format_short_date(int $timestamp): string
    {
        return self::format_date($timestamp);
    }

    public static function format_date_range(int $start, int $end): string
    {
        return self::format_date($start) . ' - ' . self::format_date($end);
    }

    public static function weekday_name(int $timestamp, ?\DateTimeZone $zone = null): string
    {
        return self::find('weekdays', (int) wp_date('w', $timestamp, $zone));
    }

    public static function weekday_short_name(int $timestamp, ?\DateTimeZone $zone = null): string
    {
        return self::find('weekdays_short', (int) wp_date('w', $timestamp, $zone));
    }
}
