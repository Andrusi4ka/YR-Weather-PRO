<?php
/**
 * What is kept of the edit screen's fields, and how older settings are read.
 */

use YRWP\Own_HTML;
use YRWP\Settings;

class Test_YRWP_Settings extends YRWP_TestCase
{
    public function test_css_is_kept_whole_but_cannot_end_its_element()
    {
        $css = '@media (width < 600px) { .a > .b { color: red; } }';
        $this->assertSame($css, Settings::sanitize_css($css));
        $this->assertSame($css, Settings::sanitize_css(Settings::sanitize_css($css)));
        $this->assertSame('@media (width<600px){}', Settings::sanitize_css('@media (width<600px){}'));
        // As older versions saved it.
        $this->assertSame('.a > .b {}', Settings::sanitize_css('.a &gt; .b {}'));

        $this->assertStringNotContainsString('</', Settings::sanitize_css('a{}</style><script>alert(1)</script>'));
        $this->assertStringNotContainsString('</', Settings::sanitize_css('</sty</style>le>'));
    }

    public function test_only_known_values()
    {
        $meta = Settings::sanitize([
            'location_mode' => 'moon',
            'period' => ['x'],
            'template_map' => ['7' => '9-default'],
            'refresh' => 1,
            'today_manual_step' => 99,
            'city_timezone' => 'No/Where',
            'custom_class' => '"><b>',
            'manual_templates' => 'x',
        ]);
        $this->assertSame('manual_coords', $meta['location_mode']);
        $this->assertSame('current', $meta['period']);
        $this->assertSame('7-default', $meta['template_map']['7']);
        $this->assertSame(300, $meta['refresh']);
        $this->assertSame(3, $meta['today_manual_step']);
        $this->assertSame('', $meta['city_timezone']);
        $this->assertStringNotContainsString('>', $meta['custom_class']);
        $this->assertSame(Own_HTML::starting('current'), $meta['manual_templates']['current']);
    }

    public function test_quotes_of_older_versions_are_repaired_and_others_left()
    {
        $id = $this->widget(['manual_templates' => [
            'current' => '<p class="&quot;a&quot;">x</p>',
            'today' => '<p style="font-family: &quot;Open Sans&quot;, Arial">x</p>',
        ]]);
        $read = Settings::get($id)['manual_templates'];
        $this->assertSame('<p class="a">x</p>', $read['current']);
        $this->assertSame('<p style="font-family: &quot;Open Sans&quot;, Arial">x</p>', $read['today']);
    }

    public function test_the_nine_days_were_called_14()
    {
        $id = $this->widget(['period' => '14', 'template_map' => ['14' => '14-compact'], 'manual_templates' => ['14_item' => '<i>x</i>']]);
        $read = Settings::get($id);
        $this->assertSame('9', $read['period']);
        $this->assertSame(['9' => '9-compact'], $read['template_map']);
        $this->assertSame(['9_item' => '<i>x</i>'], $read['manual_templates']);
    }

    public function test_code_only_from_those_who_may_write_it()
    {
        $saved = $this->settings(['custom_css' => '.old{}', 'manual_templates' => ['current' => '<b>old</b>']]);
        $id = $this->widget($saved);
        $form = ['city_name' => 'Bergen', 'custom_css' => '.new{}', 'manual_templates' => ['current' => '<b>new</b>']] + $saved;

        $this->as_role('author');
        $meta = Settings::from_form($form, $id);
        $this->assertSame('Bergen', $meta['city_name']);
        $this->assertSame('.old{}', $meta['custom_css']);
        $this->assertSame('<b>old</b>', $meta['manual_templates']['current']);

        $this->as_role('administrator');
        $meta = Settings::from_form($form, $id);
        $this->assertSame('.new{}', $meta['custom_css']);
        $this->assertSame('<b>new</b>', $meta['manual_templates']['current']);
    }
}
