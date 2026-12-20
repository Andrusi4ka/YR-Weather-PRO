<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * Where a widget's weather is: its coordinates and time zone.
 */
class Location
{
    /**
     * @param array $meta Widget's settings.
     * @return array|null [latitude, longitude], null when they are not set.
     */
    public static function coordinates(array $meta): ?array
    {
        $prefix = ($meta['location_mode'] ?? '') === 'city' ? 'city_' : '';
        $lat = (float) ($meta[$prefix . 'lat'] ?? 0);
        $lon = (float) ($meta[$prefix . 'lon'] ?? 0);

        return $lat || $lon ? [$lat, $lon] : null;
    }

    /**
     * The place's time zone, '' when it cannot be found.
     *
     * @param array $meta Widget's settings.
     * @param array $api  MET's answer: it has the place of a visitor.
     */
    public static function timezone(array $meta, array $api): string
    {
        $mode = $meta['location_mode'] ?? '';
        $known = $mode === 'city' ? MET::normalize_timezone($meta['city_timezone'] ?? '') : '';
        if ($known !== '') {
            return $known;
        }

        $place = $mode === 'visitor_geo' ? null : self::coordinates($meta);
        if (!$place && isset($api['geometry']['coordinates'][0], $api['geometry']['coordinates'][1])) {
            $place = [(float) $api['geometry']['coordinates'][1], (float) $api['geometry']['coordinates'][0]];
        }

        return $place ? MET::timezone($place[0], $place[1]) : '';
    }

    /**
     * The time zone found for a forecast (Shortcode::render_from_api()).
     *
     * @return \DateTimeZone|null Null: the site's, as wp_date() takes it.
     */
    public static function zone(array $meta): ?\DateTimeZone
    {
        $name = MET::normalize_timezone($meta['location_timezone'] ?? '');

        return $name !== '' ? new \DateTimeZone($name) : null;
    }

    /** In words, for the list of widgets. */
    public static function label(array $meta): string
    {
        $mode = $meta['location_mode'] ?? 'manual_coords';
        if ($mode === 'visitor_geo') {
            return I18N::t('visitor_location');
        }
        if ($mode === 'city') {
            return (string) ($meta['city_name'] ?? '') ?: '—';
        }

        return implode(', ', array_filter([$meta['lat'] ?? '', $meta['lon'] ?? ''], 'strlen')) ?: '—';
    }
}
