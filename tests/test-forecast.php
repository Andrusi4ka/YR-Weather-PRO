<?php
/**
 * Days and values read from MET's answer, and how seldom MET is asked.
 */

use YRWP\Forecast;
use YRWP\Location;
use YRWP\MET;

class Test_YRWP_Forecast extends YRWP_TestCase
{
    public function test_a_day_begins_at_the_places_midnight()
    {
        $rows = $this->forecast(strtotime('2026-07-10T21:00:00Z'))['properties']['timeseries'];
        $days = Forecast::by_day($rows, new DateTimeZone('Europe/Oslo'));
        // 21:00 UTC is 23:00 in Oslo: one hour left of the 10th.
        $this->assertCount(1, $days['2026-07-10']);
        $this->assertCount(24, $days['2026-07-11']);
        $this->assertSame('2026-07-10T22:00:00Z', $days['2026-07-11'][0]['time']);
        $this->assertSame('2026-07-11', wp_date('Y-m-d', Forecast::day('2026-07-11')));
    }

    public function test_hours_gone_are_left_out()
    {
        $now = time() - time() % HOUR_IN_SECONDS;
        $rows = Forecast::upcoming($this->forecast($now - 5 * HOUR_IN_SECONDS)['properties']['timeseries']);
        $this->assertSame($now, Forecast::timestamp($rows[0]));
        $old = $this->forecast($now - 20 * DAY_IN_SECONDS)['properties']['timeseries'];
        $this->assertSame($old, Forecast::upcoming($old));
    }

    public function test_a_days_summary()
    {
        $rows = $this->forecast(strtotime('2026-07-10T00:00:00Z'))['properties']['timeseries'];
        $summary = Forecast::summary(Forecast::by_day($rows)['2026-07-10']);
        $this->assertSame(['min' => 0, 'max' => 23], $summary['air_temperature']);
        $this->assertSame(3.4, $summary['wind_speed']);
        $this->assertSame(0.5, $summary['precipitation_amount']);
        $this->assertSame([], Forecast::card('2026-07-10', []));
    }

    public function test_widgets_of_one_place_share_a_request()
    {
        foreach (['current-default', 'today-compact', '7-manual'] as $template) {
            $this->assertNotSame('', $this->show($this->widget($this->with_template($template))));
        }
        $this->assertSame(1, $this->met_requests());
    }

    public function test_a_service_that_fails_is_left_alone_for_a_while()
    {
        $this->is_online = false;
        $this->assertNull(MET::forecast(1.0, 2.0, 1800));
        $this->assertNull(MET::forecast(1.0, 2.0, 1800));
        $this->assertSame(1, $this->met_requests());

        $this->assertSame('', MET::timezone(1.0, 2.0));
        $this->assertSame('', MET::timezone(1.0, 2.0));
        $this->assertCount(2, $this->asked);
    }

    public function test_the_last_forecast_is_shown_while_met_does_not_answer()
    {
        MET::forecast(1.0, 2.0, 1800);
        $key = 'yrwp_cache_' . md5('1.0000:2.0000');
        $kept = get_transient($key);
        $kept['updated_at'] = time() - 2 * HOUR_IN_SECONDS;
        set_transient($key, $kept, HOUR_IN_SECONDS);

        $this->is_online = false;
        $this->assertSame($kept['updated_at'], MET::forecast(1.0, 2.0, 1800)['updated_at']);
        $this->assertSame(2, $this->met_requests());
    }

    public function test_the_place_and_its_zone()
    {
        $this->assertNull(Location::coordinates(['location_mode' => 'city', 'lat' => '1', 'lon' => '2']));
        $this->assertSame([1.0, 2.0], Location::coordinates(['location_mode' => 'manual_coords', 'lat' => '1', 'lon' => '2']));
        $this->assertSame('Europe/Oslo', Location::timezone($this->settings(), []));
        $this->assertSame([], $this->asked);

        $this->zone = 'Asia/Tokyo';
        $this->assertSame('Asia/Tokyo', Location::timezone(['location_mode' => 'visitor_geo'], $this->forecast()));
    }
}
