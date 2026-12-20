<?php
/**
 * The routes frontend.js and others ask.
 */

class Test_YRWP_Rest extends YRWP_TestCase
{
    private function ask(string $route, array $query): WP_REST_Response
    {
        $request = new WP_REST_Request('GET', '/yrwp/v1/' . $route);
        $request->set_query_params($query);

        return rest_do_request($request);
    }

    private function visitor_widget(string $template = 'current-default'): int
    {
        return $this->widget($this->with_template($template, ['location_mode' => 'visitor_geo']));
    }

    public function test_a_widget_for_the_visitors_place()
    {
        $answer = $this->ask('weather', ['id' => $this->visitor_widget('7-manual'), 'lat' => '60.391', 'lon' => '5.322']);
        $this->assertSame(200, $answer->get_status());
        $this->assertTrue($answer->get_data()['ok']);
        $this->assertStringContainsString('°C', str_replace('&deg;', '°', $answer->get_data()['html']));
        // About 1 km is all MET is told.
        $this->assertStringContainsString('lat=60.39&lon=5.32', $this->asked[0]);
    }

    public function test_none_for_a_widget_in_the_trash_or_switched_off()
    {
        foreach ([$this->widget($this->settings(), 'trash'), $this->widget(['enabled' => 0] + $this->settings()), 999999999] as $id) {
            $this->assertSame(404, $this->ask('weather', ['id' => $id])->get_status());
            $this->assertSame(404, $this->ask('data', ['id' => $id])->get_status());
        }
        $this->assertSame([], $this->asked);
    }

    public function test_bad_places()
    {
        $id = $this->visitor_widget();
        foreach ([[], ['lat' => '91', 'lon' => '0'], ['lat' => '0', 'lon' => '181'], ['lat' => 'x', 'lon' => '1']] as $place) {
            $this->assertSame(400, $this->ask('weather', ['id' => $id] + $place)->get_status());
        }
        $this->assertSame(400, $this->ask('data', ['id' => $id, 'lat' => '1', 'lon' => '1', 'period' => 'year'])->get_status());
        $this->assertSame([], $this->asked);
    }

    public function test_made_up_places_run_out()
    {
        $id = $this->visitor_widget();
        for ($i = 1; $i <= 20; $i++) {
            $this->assertSame(200, $this->ask('weather', ['id' => $id, 'lat' => $i, 'lon' => 1])->get_status());
        }
        $this->assertSame(429, $this->ask('weather', ['id' => $id, 'lat' => 21, 'lon' => 1])->get_status());
        $this->assertSame(20, $this->met_requests());
        // Places kept already, and widgets with their own, cost nothing.
        $this->assertSame(200, $this->ask('weather', ['id' => $id, 'lat' => 5, 'lon' => 1])->get_status());
        $this->assertSame(200, $this->ask('weather', ['id' => $this->widget($this->settings())])->get_status());
    }

    public function test_data_by_the_places_days()
    {
        $this->zone = 'Asia/Tokyo';
        $days = $this->ask('data', ['id' => $this->visitor_widget(), 'lat' => '35.6', 'lon' => '139.7', 'period' => '7'])->get_data();
        $this->assertCount(7, $days);
        $this->assertSame(wp_date('Y-m-d', null, new DateTimeZone('Asia/Tokyo')), array_key_first($days));
    }
}
