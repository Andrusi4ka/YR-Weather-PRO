<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * Forecasts from MET Norway and time zones from Open-Meteo, kept in
 * transients: one forecast per place, whichever widgets show it.
 */
class MET
{
    private const FORECAST = 'https://api.met.no/weatherapi/locationforecast/2.0/compact';
    private const ZONE = 'https://api.open-meteo.com/v1/forecast';

    /** How long a forecast is kept for when no newer one can be had. */
    private const KEEP = 6 * HOUR_IN_SECONDS;

    /** How long a service that did not answer is left alone: no page waits for it again until then. */
    private const RETRY = 5 * MINUTE_IN_SECONDS;

    private static function user_agent(): string
    {
        $options = get_option(Admin::OPT_KEY, []);

        return trim('YRWP/' . YRWP_VERSION . ' ' . home_url() . ' ' . ($options['user_agent_email'] ?? ''));
    }

    /**
     * @return array|null The answer, null when there is none.
     */
    private static function ask(string $url, array $args, int $timeout): ?array
    {
        $response = wp_remote_get(add_query_arg($args, $url), [
            'timeout' => $timeout,
            'headers' => ['User-Agent' => self::user_agent()], // MET requires an identifying one.
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);

        return is_array($data) ? $data : null;
    }

    /** MET asks for at most 4 decimals (it ignores the rest). */
    private static function place(float $lat, float $lon): string
    {
        return md5(sprintf('%.4F:%.4F', $lat, $lon));
    }

    /**
     * @param float $lat Latitude.
     * @param float $lon Longitude.
     * @param int   $ttl Seconds a kept forecast is good for.
     * @return array|null [data => MET's answer, updated_at => timestamp]; the
     *                    last one kept while MET does not answer, null without it.
     */
    public static function forecast(float $lat, float $lon, int $ttl): ?array
    {
        $kept = self::kept($lat, $lon);
        $place = self::place($lat, $lon);
        if ($kept && $kept['updated_at'] > time() - max(MINUTE_IN_SECONDS, $ttl)) {
            return $kept;
        }
        if (get_transient('yrwp_retry_' . $place)) {
            return $kept;
        }

        $data = self::ask(self::FORECAST, ['lat' => round($lat, 4), 'lon' => round($lon, 4)], 15);
        if (empty($data['properties']['timeseries'])) {
            set_transient('yrwp_retry_' . $place, 1, self::RETRY);
            return $kept;
        }

        $forecast = ['data' => $data, 'updated_at' => time()];
        set_transient('yrwp_cache_' . $place, $forecast, max(self::KEEP, $ttl));

        return $forecast;
    }

    /** The forecast kept for a place, however old. */
    public static function kept(float $lat, float $lon): ?array
    {
        $kept = get_transient('yrwp_cache_' . self::place($lat, $lon));

        return isset($kept['data'], $kept['updated_at']) ? $kept : null;
    }

    /** @param mixed $timezone */
    public static function normalize_timezone($timezone): string
    {
        $timezone = is_scalar($timezone) ? trim((string) $timezone) : '';

        return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : '';
    }

    /**
     * A place's time zone, '' when it is not known. Open-Meteo has no reverse
     * geocoding; its forecast API with timezone=auto and no variables returns
     * just the zone.
     */
    public static function timezone(float $lat, float $lon): string
    {
        $key = 'yrwp_timezone_' . self::place($lat, $lon);
        $kept = get_transient($key);
        if (is_string($kept)) {
            return self::normalize_timezone($kept);
        }

        $data = self::ask(self::ZONE, ['latitude' => round($lat, 4), 'longitude' => round($lon, 4), 'timezone' => 'auto'], 10);
        $timezone = self::normalize_timezone($data['timezone'] ?? '');
        set_transient($key, $timezone, $timezone !== '' ? 4 * WEEK_IN_SECONDS : HOUR_IN_SECONDS);

        return $timezone;
    }
}
