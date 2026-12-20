<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * Reads MET's forecast: its rows (one an hour, later one every six hours),
 * the days they make, and the values in them.
 */
class Forecast
{
    /** MET's fields => their icons (assets/icons/details). */
    const FIELDS = [
        'air_temperature' => 'temperature.svg',
        'wind_speed' => 'wind_speed.svg',
        'wind_from_direction' => 'wind_direction.svg',
        'relative_humidity' => 'humidity.svg',
        'air_pressure_at_sea_level' => 'pressure.svg',
        'cloud_area_fraction' => 'precipitation_amount.svg',
        'precipitation_amount' => 'precipitation.svg',
    ];

    /**
     * The rows from the present hour on: a forecast is kept for a while.
     * All of them when none is left.
     */
    public static function upcoming(array $rows): array
    {
        $hour = time() - HOUR_IN_SECONDS;
        $left = array_filter($rows, static function (array $row) use ($hour): bool {
            return self::timestamp($row) > $hour;
        });

        return array_values($left ?: $rows);
    }

    /**
     * @param array              $rows Rows.
     * @param \DateTimeZone|null $zone The place's: its days begin at its own midnight. UTC without it.
     * @return array "2026-12-20" => rows.
     */
    public static function by_day(array $rows, ?\DateTimeZone $zone = null): array
    {
        $zone = $zone ?: new \DateTimeZone('UTC');
        $days = [];
        foreach ($rows as $row) {
            $timestamp = self::timestamp($row);
            if ($timestamp) {
                $days[wp_date('Y-m-d', $timestamp, $zone)][] = $row;
            }
        }

        return $days;
    }

    public static function timestamp(array $row): int
    {
        return (int) strtotime((string) ($row['time'] ?? ''));
    }

    /** Noon of a day of by_day(), on the site: what its dates are written from. */
    public static function day(string $date): int
    {
        return (new \DateTimeImmutable($date . ' 12:00:00', wp_timezone()))->getTimestamp();
    }

    /** @return mixed A field of a row, null when it has none. */
    public static function value(array $row, string $key)
    {
        if ($key === 'precipitation_amount') {
            $value = $row['data']['next_1_hours']['details'][$key] ?? $row['data']['next_6_hours']['details'][$key] ?? null;
            if ($value !== null) {
                return $value;
            }
        }

        return $row['data']['instant']['details'][$key] ?? null;
    }

    /** MET's weather code of the first of the rows that has one. */
    public static function symbol(array $rows): string
    {
        foreach ($rows as $row) {
            foreach (['next_1_hours', 'next_6_hours', 'next_12_hours'] as $span) {
                if (!empty($row['data'][$span]['summary']['symbol_code'])) {
                    return (string) $row['data'][$span]['summary']['symbol_code'];
                }
            }
        }

        return '';
    }

    /**
     * Rows in one: the lowest and highest temperature, the mean of the rest.
     *
     * @return array field => value, air_temperature => [min, max].
     */
    public static function summary(array $rows): array
    {
        $values = [];
        foreach ($rows as $row) {
            $fields = array_keys($row['data']['instant']['details'] ?? []);
            foreach (array_unique(array_merge($fields, ['precipitation_amount'])) as $key) {
                $value = self::value($row, $key);
                if (is_numeric($value)) {
                    $values[$key][] = $value;
                }
            }
        }

        $summary = [];
        foreach ($values as $key => $all) {
            $summary[$key] = $key === 'air_temperature'
                ? ['min' => min($all), 'max' => max($all)]
                : self::mean($all);
        }

        return $summary;
    }

    private static function mean(array $values): float
    {
        return round(array_sum($values) / count($values), 1);
    }

    /**
     * A day as the cards of the templates show it; [] without temperatures.
     */
    public static function card(string $date, array $rows): array
    {
        $summary = self::summary($rows);
        if (empty($summary['air_temperature'])) {
            return [];
        }
        $symbol = self::symbol($rows);

        return [
            'weekday' => I18N::weekday_name(self::day($date)),
            'date' => I18N::format_date(self::day($date)),
            'summary' => $summary,
            'icon' => Icons::weather_svg($symbol),
            'text' => I18N::symbol_description($symbol),
        ];
    }

    /**
     * Summaries in one: the lowest and highest temperature, the mean of the means.
     */
    public static function overview(array $summaries): array
    {
        $values = [];
        foreach ($summaries as $summary) {
            foreach ($summary as $key => $value) {
                $values[$key][] = $value;
            }
        }

        $overview = [];
        foreach ($values as $key => $all) {
            $overview[$key] = $key === 'air_temperature'
                ? ['min' => min(array_column($all, 'min')), 'max' => max(array_column($all, 'max'))]
                : self::mean($all);
        }

        return $overview;
    }

    /** A period's data, for the JSON templates and the REST route. */
    public static function payload(string $period, array $rows, array $days): array
    {
        if ($period === 'current') {
            return $rows[0] ?? [];
        }
        if ($period === 'today') {
            return reset($days) ?: [];
        }

        return array_slice($days, 0, $period === '9' ? 9 : 7, true);
    }
}
