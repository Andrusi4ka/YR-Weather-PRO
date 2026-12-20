<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * A widget's own HTML ("manual" in the code): its tokens, "{{ temperature }}",
 * and what they stand for. languages/tokens-*.php explain them.
 */
class Own_HTML
{
    /** Tokens of the values => MET's field, its names in the lists of hours and days (one, many), its icon's token. */
    private const FIELDS = [
        'temperature' => ['air_temperature', 'temperature', 'temperatures', 'icon-temperature'],
        'wind_speed' => ['wind_speed', 'wind_speed', 'wind_speeds', 'icon-wind-speed'],
        'wind_direction' => ['wind_from_direction', 'wind_direction', 'wind_directions', 'icon-wind-direction'],
        'humidity' => ['relative_humidity', 'humidity', 'humidities', 'icon-humidity'],
        'pressure' => ['air_pressure_at_sea_level', 'pressure', 'pressures', 'icon-pressure'],
        'clouds' => ['cloud_area_fraction', 'cloud', 'clouds', 'icon-cloud-area-fraction'],
        'precipitation' => ['precipitation_amount', 'precipitation', 'precipitation', 'icon-precipitation'],
    ];

    /** Lists of hours and days: end of their token => token of one of them. */
    private const WEATHER_LISTS = [
        'weather_icons' => 'weather_icon',
        'weather_texts' => 'weather_text',
        'weather_codes' => 'weather_code',
    ];

    private const DAY_LISTS = [
        'dates' => 'date',
        'weekdays' => 'weekday',
        'weekdays_short' => 'weekday_short',
        'min_temperatures' => 'min_temperature',
        'min_temperature_values' => 'min_temperature_value',
        'max_temperatures' => 'max_temperature',
        'max_temperature_values' => 'max_temperature_value',
        'temperature_icons' => 'icon-temperature',
    ];

    /** Templates (a period, or a period with "_item") => the HTML a new widget starts with, in own-html/. */
    private const STARTING = [
        'current' => 'current',
        'today' => 'today',
        'today_item' => 'hour',
        '7' => 'days',
        '7_item' => 'day',
        '9' => 'days',
        '9_item' => 'day',
    ];

    /** Detail icon's file => its token. */
    public static function icon_tokens(): array
    {
        $tokens = [];
        foreach (self::FIELDS as [$key, , , $icon]) {
            $tokens[Forecast::FIELDS[$key]] = $icon;
        }

        return $tokens;
    }

    public static function starting(string $template): string
    {
        $file = self::STARTING[$template] ?? '';

        return $file !== '' ? trim((string) file_get_contents(YRWP_PATH . 'includes/own-html/' . $file . '.html')) : '';
    }

    /** The widget's HTML of a template, the starting one when it has none. */
    public static function template(string $template, array $meta): string
    {
        return (string) ($meta['manual_templates'][$template] ?? self::starting($template));
    }

    /**
     * @param string          $template HTML with tokens. Unknown ones are left out.
     * @param Token_Set|array $tokens   tokens().
     */
    public static function render(string $template, $tokens): string
    {
        return (string) preg_replace_callback('/{{\s*([a-z0-9_-]+)\s*}}/i', static function (array $match) use ($tokens): string {
            return (string) ($tokens[strtolower($match[1])] ?? '');
        }, $template);
    }

    /**
     * @param string   $period     "current", "today", "7" or "9".
     * @param array    $meta       Widget's settings.
     * @param array    $source     A row for "current", rows for "today", days for the others.
     * @param int|null $updated_at When the forecast was fetched.
     */
    public static function tokens(string $period, array $meta, array $source, ?int $updated_at): Token_Set
    {
        if (!$source) {
            return new Token_Set([]);
        }

        $tokens = [
            'title' => esc_html((string) ($meta['_widget_title'] ?? '')),
            'updated_at' => $updated_at ? esc_html(self::time($updated_at, $meta)) : '',
            'short_text' => esc_html((string) ($meta['custom_short_text'] ?? '')),
            'long_text' => wp_kses_post((string) ($meta['custom_long_text'] ?? '')),
        ] + self::clocks($meta);

        if ($period === 'today') {
            $tokens += self::hours($meta, $source, $tokens);
        } elseif ($period === 'current') {
            $tokens += self::hour($meta, $source);
        } else {
            $tokens += self::days($period, $meta, $source);
        }

        return new Token_Set($tokens);
    }

    private static function time(int $timestamp, array $meta): string
    {
        return (string) wp_date(Shortcode::get_site_time_format(), $timestamp, Location::zone($meta));
    }

    private static function hour(array $meta, array $row): array
    {
        $timestamp = Forecast::timestamp($row);
        $values = [];
        foreach (self::FIELDS as [$key]) {
            $values[$key] = Forecast::value($row, $key);
        }
        $tokens = self::moment($timestamp, Location::zone($meta)) + self::weather([$row]) + self::values($values, $meta);

        return $tokens + [
            'wind' => $tokens['wind_speed'],
            'forecast-time' => $timestamp ? esc_html(self::time($timestamp, $meta)) : '',
        ];
    }

    /** A day: its rows in one. */
    private static function day(string $date, array $rows, array $meta): array
    {
        $summary = Forecast::summary($rows);
        $tokens = [];
        foreach ($summary['air_temperature'] ?? [] as $end => $value) {
            $both = self::values(['air_temperature' => $value], $meta);
            $tokens[$end . '_temperature'] = $both['temperature'];
            $tokens[$end . '_temperature_value'] = $both['temperature_value'];
        }
        $values = self::values(['air_temperature' => null] + $summary, $meta);

        return $tokens + self::moment(Forecast::day($date)) + self::weather($rows) + $values + self::clocks($meta);
    }

    private static function moment(int $timestamp, ?\DateTimeZone $zone = null): array
    {
        return [
            'date' => $timestamp ? esc_html(I18N::format_date($timestamp, $zone)) : '',
            'weekday' => $timestamp ? esc_html(I18N::weekday_name($timestamp, $zone)) : '',
            'weekday_short' => $timestamp ? esc_html(I18N::weekday_short_name($timestamp, $zone)) : '',
        ];
    }

    private static function weather(array $rows): array
    {
        $symbol = Forecast::symbol($rows);
        $text = esc_html(I18N::symbol_description($symbol));
        $icon = static function () use ($symbol): string {
            return Icons::weather_svg($symbol);
        };

        return ['weather_icon' => $icon, 'weather_icons' => $icon, 'weather_code' => $text, 'weather_text' => $text];
    }

    /**
     * Each value with its unit, without it, and its icon.
     *
     * @param array $values MET's field => value, null when there is none.
     */
    private static function values(array $values, array $meta): array
    {
        $has_units = !isset($meta['manual_show_units']) || (int) $meta['manual_show_units'] === 1;
        $tokens = [];
        foreach (self::FIELDS as $token => [$key, , , $icon]) {
            $value = $values[$key] ?? null;
            $tokens[$token] = esc_html($has_units ? I18N::format_value($key, $value) : (string) $value);
            $tokens[$token . '_value'] = esc_html((string) $value);
            $tokens[$icon] = static function () use ($key): string {
                return Icons::detail_img($key);
            };
        }

        return $tokens;
    }

    /** "Today": its hours, or every second or third. */
    private static function hours(array $meta, array $rows, array $shared): array
    {
        $step = max(1, min(3, (int) ($meta['today_manual_step'] ?? 1)));
        $sets = [];
        foreach (array_values($rows) as $index => $row) {
            if ($index % $step === 0) {
                $sets[] = new Token_Set($shared + self::hour($meta, $row));
            }
        }

        return self::moment(Forecast::timestamp(reset($rows)), Location::zone($meta))
            + ['hourly_count' => (string) count($sets)]
            + self::lists('hourly', ['times' => 'forecast-time'] + self::value_lists(), $sets, self::template('today_item', $meta));
    }

    /** "7 days" and "9 days". */
    private static function days(string $period, array $meta, array $days): array
    {
        if (empty($meta['manual_show_today_' . $period] ?? 1)) {
            unset($days[wp_date('Y-m-d', null, Location::zone($meta))]);
        }
        $sets = [];
        foreach ($days as $date => $rows) {
            $sets[] = new Token_Set(self::day((string) $date, $rows, $meta));
        }
        $lists = self::DAY_LISTS + self::value_lists();
        unset($lists['temperatures'], $lists['temperature_values']);

        return ['days_count' => (string) count($sets)] + self::lists('daily', $lists, $sets, self::template($period . '_item', $meta));
    }

    private static function value_lists(): array
    {
        $lists = self::WEATHER_LISTS;
        foreach (self::FIELDS as $token => [, $one, $many, $icon]) {
            $lists += [$many => $token, $one . '_icons' => $icon, $one . '_values' => $token . '_value'];
        }

        return $lists;
    }

    /**
     * Tokens that repeat for each hour or day: the blocks, and each value in a row.
     *
     * @param string      $prefix "hourly" or "daily".
     * @param array       $lists  End of the token => token of the hour or day.
     * @param Token_Set[] $sets   The hours or days.
     * @param string      $item   HTML of one of them.
     */
    private static function lists(string $prefix, array $lists, array $sets, string $item): array
    {
        $tokens = [$prefix . '_blocks' => static function () use ($sets, $item): string {
            $html = '';
            foreach ($sets as $set) {
                $html .= self::render($item, $set);
            }
            return $html;
        }];
        foreach ($lists as $name => $token) {
            $tokens[$prefix . '_' . $name] = static function () use ($sets, $token): string {
                $html = '';
                foreach ($sets as $set) {
                    $html .= $set[$token];
                }
                return $html;
            };
        }

        return $tokens;
    }

    /** The time now, on the site and in the place: kept going by assets/frontend.js. */
    private static function clocks(array $meta): array
    {
        $place = Location::zone($meta);

        return [
            'now-time' => self::clock('now-time', wp_timezone()),
            'location-now-time' => $place ? self::clock('location-now-time', $place) : '',
        ];
    }

    private static function clock(string $token, \DateTimeZone $zone): string
    {
        $format = Shortcode::get_site_time_format();

        return sprintf(
            '<span class="yrwp-live-time" data-yrwp-time-token="%s" data-yrwp-timezone="%s" data-yrwp-format="%s">%s</span>',
            esc_attr($token),
            esc_attr($zone->getName()),
            esc_attr($format),
            esc_html((string) wp_date($format, null, $zone))
        );
    }
}
