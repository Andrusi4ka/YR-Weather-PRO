<?php
/**
 * Helpers shared by the tests: widgets, forecasts, users. No test asks the
 * network: requests are counted and answered here.
 */

use YRWP\Roles;
use YRWP\Settings;
use YRWP\Shortcode;

abstract class YRWP_TestCase extends WP_UnitTestCase
{
    /** @var string[] Addresses asked for. */
    protected $asked = [];

    /** @var bool Whether the services answer. */
    protected $is_online = true;

    /** @var string The zone Open-Meteo gives every place. */
    protected $zone = 'Europe/Oslo';

    public function set_up()
    {
        parent::set_up();
        $this->asked = [];
        $this->is_online = true;
        add_filter('pre_http_request', [$this, 'answer'], 10, 3);
    }

    /** pre_http_request. */
    public function answer($response, $args, $url)
    {
        $this->asked[] = $url;
        if (!$this->is_online) {
            return new WP_Error('http_request_failed', 'timed out');
        }
        $body = strpos($url, 'api.met.no') !== false ? $this->forecast() : ['timezone' => $this->zone];

        return ['headers' => [], 'body' => wp_json_encode($body), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
    }

    /** The requests to MET. */
    protected function met_requests(): int
    {
        return count(preg_grep('/api\.met\.no/', $this->asked));
    }

    /**
     * MET's answer: ten days of hours, the temperature is the hour in UTC.
     *
     * @param int|null $from First hour, the present one by default.
     */
    protected function forecast(?int $from = null): array
    {
        $from = $from ?? time() - time() % HOUR_IN_SECONDS;
        $rows = [];
        for ($i = 0; $i < 240; $i++) {
            $time = $from + $i * HOUR_IN_SECONDS;
            $rows[] = [
                'time' => gmdate('Y-m-d\TH:i:s\Z', $time),
                'data' => [
                    'instant' => ['details' => [
                        'air_temperature' => (int) gmdate('G', $time),
                        'wind_speed' => 3.4,
                        'wind_from_direction' => 180,
                        'relative_humidity' => 70,
                        'air_pressure_at_sea_level' => 1010,
                        'cloud_area_fraction' => 40,
                    ]],
                    'next_1_hours' => ['summary' => ['symbol_code' => 'rain'], 'details' => ['precipitation_amount' => 0.5]],
                ],
            ];
        }

        return ['geometry' => ['coordinates' => [10.7, 59.9]], 'properties' => ['timeseries' => $rows]];
    }

    /** Settings of a widget for Oslo, with these over them. */
    protected function settings(array $over = []): array
    {
        return Settings::sanitize($over + [
            'enabled' => 1,
            'location_mode' => 'city',
            'city_name' => 'Oslo',
            'city_lat' => '59.9139',
            'city_lon' => '10.7522',
            'city_timezone' => 'Europe/Oslo',
            'period' => 'current',
            'manual_show_units' => 1,
        ]);
    }

    /** Settings with this template, such as "today-manual". */
    protected function with_template(string $template, array $over = []): array
    {
        $period = explode('-', $template)[0];

        return $this->settings($over + ['period' => $period, 'template_map' => [$period => $template]]);
    }

    /** @return int A saved widget. */
    protected function widget(array $settings, string $status = 'publish'): int
    {
        $id = self::factory()->post->create(['post_type' => 'yrwp_widget', 'post_status' => $status, 'post_title' => 'My weather']);
        update_post_meta($id, Settings::META, wp_slash($settings));

        return $id;
    }

    protected function show(int $id): string
    {
        return (string) Shortcode::render(['id' => $id]);
    }

    protected function as_role(string $role): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => $role]));
    }

    /** What the roles may do: role => [action => 1]. */
    protected function allow(array $rights): void
    {
        $this->option(Roles::OPTION, $rights);
        Roles::forget();
    }

    /** @param mixed $value */
    protected function option(string $name, $value): void
    {
        update_option($name, $value);
    }
}
