<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * The routes: /weather, a widget drawn for a visitor's place (assets/frontend.js),
 * and /data, its forecast as data. Open to everyone, as the widgets are.
 */
class Rest
{
    /**
     * New places one visitor may ask for in ten minutes, and all of them
     * together: each costs a request to MET and a kept forecast.
     */
    private const PLACES_PER_VISITOR = 20;
    private const PLACES_PER_SITE = 200;

    public static function init()
    {
        add_action('rest_api_init', [__CLASS__, 'routes']);
    }

    public static function routes()
    {
        $number = ['validate_callback' => static function ($value): bool {
            return is_numeric($value);
        }];
        $args = [
            'id' => ['required' => true] + $number,
            'lat' => $number,
            'lon' => $number,
            'period' => ['enum' => Settings::PERIODS, 'validate_callback' => 'rest_validate_request_arg', 'type' => 'string'],
        ];
        foreach (['/weather' => 'get_weather', '/data' => 'get_weather_data'] as $route => $callback) {
            register_rest_route('yrwp/v1', $route, [
                'methods' => 'GET',
                'permission_callback' => '__return_true',
                'args' => $args,
                'callback' => [__CLASS__, $callback],
            ]);
        }
    }

    public static function get_weather(\WP_REST_Request $request)
    {
        $found = self::find($request);
        if ($found instanceof \WP_REST_Response) {
            return $found;
        }
        [$meta, $forecast] = $found;

        return new \WP_REST_Response([
            'ok' => true,
            'html' => Shortcode::render_from_api($meta, $forecast['data'], $forecast['updated_at']),
        ]);
    }

    public static function get_weather_data(\WP_REST_Request $request)
    {
        $found = self::find($request);
        if ($found instanceof \WP_REST_Response) {
            return $found;
        }
        [$meta, $forecast] = $found;

        $meta['location_timezone'] = Location::timezone($meta, $forecast['data']);
        $rows = Forecast::upcoming($forecast['data']['properties']['timeseries'] ?? []);
        $period = (string) ($request->get_param('period') ?: $meta['period'] ?? 'current');

        return new \WP_REST_Response(Forecast::payload($period, $rows, Forecast::by_day($rows, Location::zone($meta) ?: wp_timezone())));
    }

    private static function error(string $text, int $status = 200): \WP_REST_Response
    {
        return new \WP_REST_Response(['ok' => false, 'error' => $text], $status);
    }

    /**
     * @return array|\WP_REST_Response [the widget's settings, its forecast], or why there is none.
     */
    private static function find(\WP_REST_Request $request)
    {
        $meta = Shortcode::widget((int) $request->get_param('id'));
        if (!$meta) {
            return self::error('Not found', 404);
        }

        $is_visitor = ($meta['location_mode'] ?? '') === 'visitor_geo';
        $place = $is_visitor ? self::visitor_place($request) : Location::coordinates($meta);
        if (!$place) {
            return $is_visitor ? self::error('Invalid parameters', 400) : self::error('Coordinates are not set');
        }
        if ($is_visitor && !MET::kept($place[0], $place[1]) && !self::may_ask()) {
            return self::error('Too many places', 429);
        }
        $forecast = MET::forecast($place[0], $place[1], (int) ($meta['refresh'] ?? 1800));

        return $forecast ? [$meta, $forecast] : self::error('Weather unavailable');
    }

    /**
     * The place sent with the request, rounded to 2 decimals (about 1 km).
     * Only for a widget that shows the visitor's: the others have their own.
     */
    private static function visitor_place(\WP_REST_Request $request): ?array
    {
        $lat = $request->get_param('lat');
        $lon = $request->get_param('lon');
        if (!is_numeric($lat) || !is_numeric($lon) || abs((float) $lat) > 90 || abs((float) $lon) > 180) {
            return null;
        }

        return [round((float) $lat, 2), round((float) $lon, 2)];
    }

    /** Counts a new place. The visitor's address is kept only as a hash, for those ten minutes. */
    private static function may_ask(): bool
    {
        $limits = [
            'yrwp_limit_' . substr(wp_hash((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 20) => self::PLACES_PER_VISITOR,
            'yrwp_limit_site' => self::PLACES_PER_SITE,
        ];
        foreach ($limits as $key => $limit) {
            $window = (int) floor(time() / (10 * MINUTE_IN_SECONDS));
            $count = get_transient($key);
            $asked = isset($count[$window]) ? (int) $count[$window] : 0;
            if ($asked >= $limit) {
                return false;
            }
            set_transient($key, [$window => $asked + 1], 10 * MINUTE_IN_SECONDS);
        }

        return true;
    }
}
