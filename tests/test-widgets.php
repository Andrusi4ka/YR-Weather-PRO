<?php
/**
 * [yr_weather]: what a widget shows, and when it shows nothing.
 */

use YRWP\Forecast;
use YRWP\Own_HTML;
use YRWP\Settings;
use YRWP\Tokens;

class Test_YRWP_Widgets extends YRWP_TestCase
{
    private function degrees(string $html): string
    {
        return str_replace('&deg;', '°', $html);
    }

    public function test_every_template_shows_the_forecast()
    {
        foreach (Settings::PERIODS as $period) {
            foreach (Settings::TEMPLATES as $kind) {
                $html = $this->show($this->widget($this->with_template("$period-$kind")));
                $this->assertStringContainsString($kind === 'json' ? 'air_temperature' : '°', $this->degrees($html), "$period-$kind");
                $this->assertSame(in_array($kind, ['default', 'compact'], true), strpos($html, 'class="yrwp-widget') !== false, "$period-$kind");
            }
        }
    }

    public function test_not_shown_in_the_trash_switched_off_or_missing()
    {
        $this->assertNotSame('', $this->show($this->widget($this->settings())));
        $this->assertSame('', $this->show($this->widget($this->settings(), 'trash')));
        $this->assertSame('', $this->show($this->widget(['enabled' => 0] + $this->settings())));
        $this->assertSame('', $this->show(0));
        $this->assertSame('', $this->show(999999999));
    }

    public function test_a_visitors_place_is_asked_for_in_every_template()
    {
        foreach (['default' => false, 'compact' => false, 'manual' => true, 'json' => true] as $kind => $is_raw) {
            $id = $this->widget($this->with_template("7-$kind", ['location_mode' => 'visitor_geo']));
            $html = $this->show($id);
            $this->assertStringContainsString('data-yrwp-id="' . $id . '" data-yrwp-mode="visitor_geo"', $html, $kind);
            $this->assertStringContainsString('yrwp-body yrwp-loading', $html, $kind);
            $this->assertSame($is_raw, strpos($html, 'data-yrwp-raw="1"') !== false, $kind);
        }
        $this->assertSame([], $this->asked);
    }

    public function test_pages_kept_in_a_cache_hold_nothing_that_expires()
    {
        $this->show($this->widget($this->settings(['location_mode' => 'visitor_geo'])));
        $this->assertStringNotContainsString('nonce', (string) wp_scripts()->get_data('yrwp-frontend', 'data'));
        $this->assertStringNotContainsString('nonce', strtolower(file_get_contents(YRWP_PATH . 'assets/frontend.js')));
    }

    public function test_errors()
    {
        $no_place = ['city_lat' => '', 'city_lon' => ''];
        $this->assertStringContainsString('yrwp-error', $this->show($this->widget($this->settings($no_place))));
        $json = json_decode($this->show($this->widget($this->with_template('7-json', $no_place))), true);
        $this->assertFalse($json['ok']);
        $this->assertSame('7', $json['period']);

        $this->is_online = false;
        $this->assertStringContainsString('yrwp-error', $this->show($this->widget($this->settings())));
    }

    public function test_title_credit_and_css()
    {
        $html = $this->show($this->widget($this->settings(['title_show' => 1, 'show_credit' => 1, 'custom_css' => '.a > .b{}'])));
        $this->assertStringContainsString('<h3 class="yrwp-title">My weather</h3>', $html);
        $this->assertStringContainsString('https://www.met.no/', $html);
        $this->assertStringContainsString('<style>.a > .b{}</style>', $html);

        $html = $this->show($this->widget($this->settings()));
        $this->assertStringNotContainsString('yrwp-title', $html);
        $this->assertStringNotContainsString('https://www.met.no/', $html);
        $this->assertStringNotContainsString('<style>', $html);
    }

    public function test_own_html()
    {
        $own = ['manual_templates' => ['current' => '<p class="x">{{ temperature }}|{{title}}|{{ no_such_token }}|</p>']];
        $html = $this->show($this->widget($this->with_template('current-manual', $own)));
        $this->assertStringContainsString('°C|My weather|', $this->degrees($html));
        $this->assertStringNotContainsString('{{', $html);
    }

    /** Copies of a released version's templates in a theme keep working. */
    public function test_templates_of_9_2_0()
    {
        $zone = new DateTimeZone('Europe/Oslo');
        $timeseries = $this->forecast()['properties']['timeseries'];
        $days = Forecast::by_day($timeseries, $zone);
        $updated_at = time();
        foreach (['7-default', 'today-manual'] as $template) {
            $meta = ['location_timezone' => 'Europe/Oslo', '_widget_title' => 'T'] + $this->with_template($template);
            $period = $meta['period'];
            ob_start();
            include __DIR__ . '/data/template-' . $template . '.php';
            $html = ob_get_clean();
            $this->assertStringContainsString('°C', $this->degrees($html), $template);
            $this->assertStringNotContainsString('{{', $html, $template);
        }
    }

    public function test_the_starting_html_uses_known_tokens_only()
    {
        foreach (['current', 'today', 'today_item', '7', '7_item', '9', '9_item'] as $key) {
            preg_match_all('/\{\{\s*(\w+)\s*\}\}/', Own_HTML::starting($key), $used);
            $this->assertNotEmpty($used[1], $key);
            $this->assertSame([], array_values(array_diff($used[1], array_keys(Tokens::help($key)))), $key);
        }
    }
}
