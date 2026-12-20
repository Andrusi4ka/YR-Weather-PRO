<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * A widget's settings on its edit screen, as in Relevant Slider: the menu on
 * the left (location, look, template, which only manual ones have, advanced), the
 * chosen page beside it, then the preview. assets/editor.js shows what belongs to the
 * chosen period and template; CPT::save() takes the fields in.
 */
class Editor
{
    /** Pictures of the templates in assets/images. */
    private const PREVIEWS = [
        'current-default' => 'screen-2.png',
        'current-compact' => 'screen-3.png',
        'today-default' => 'screen-1.png',
        'today-compact' => 'screen-6.png',
        '7-default' => 'screen-8.png',
        '7-compact' => 'screen-10.png',
        '9-default' => 'screen-11.png',
        '9-compact' => 'screen-12.png',
    ];

    /** @var array Settings of the widget shown. */
    private static $meta = [];

    public static function periods(): array
    {
        return [
            'current' => I18N::t('current_weather'),
            'today' => I18N::t('today'),
            '7' => I18N::t('days_7'),
            '9' => I18N::t('days_9'),
        ];
    }

    public static function render($post): void
    {
        // A new widget starts switched on, with the simplest way to set its place.
        self::$meta = Settings::get((int) $post->ID) ?: ['enabled' => 1, 'location_mode' => 'city'];

        $tabs = [
            'location' => [I18N::t('tab_location'), 'location'],
            'look' => [I18N::t('tab_look'), 'admin-appearance'],
            'template' => [I18N::t('template'), 'editor-code'],
            'advanced' => [I18N::t('tab_advanced'), 'admin-generic'],
        ];

        wp_nonce_field('yrwp_save_widget', 'yrwp_nonce');
        echo '<div class="yrwp-editor" data-widget="' . intval($post->ID) . '">';
        echo '<div class="yrwp-editor__columns"><div class="yrwp-editor__menu">';
        self::toggle('enabled', I18N::t('show_on_site'), self::flag('enabled', false), 'yrwp-switch');
        echo '<div class="yrwp-tabs" role="tablist" aria-orientation="vertical" aria-label="' . esc_attr(I18N::t('widget_settings')) . '">';
        foreach ($tabs as $tab => [$label, $icon]) {
            printf(
                '<button type="button" role="tab" class="yrwp-tab" id="yrwp-tab-%1$s" aria-controls="yrwp-panel-%1$s" aria-selected="%2$s"%3$s><span class="dashicons dashicons-%4$s" aria-hidden="true"></span>%5$s</button>',
                esc_attr($tab),
                $tab === 'location' ? 'true' : 'false',
                $tab === 'template' ? ' title="' . esc_attr(I18N::t('template_only_manual')) . '" disabled' : '',
                esc_attr($icon),
                esc_html($label)
            );
        }
        echo '</div></div>';

        echo '<div class="yrwp-editor__settings">';
        foreach ($tabs as $tab => [$label]) {
            printf('<fieldset class="yrwp-panel%2$s" role="tabpanel" id="yrwp-panel-%1$s" aria-labelledby="yrwp-tab-%1$s"><legend>%3$s</legend>', esc_attr($tab), $tab === 'location' ? ' is-active' : '', esc_html($label));
            call_user_func([__CLASS__, 'panel_' . $tab]);
            echo '</fieldset>';
        }
        echo '</div>';
        Preview::render_panel((int) $post->ID);
        echo '</div></div>';
    }

    private static function panel_location(): void
    {
        $mode = self::value('location_mode', 'manual_coords');
        $modes = [
            'city' => I18N::t('city'),
            'manual_coords' => I18N::t('coordinates'),
            'visitor_geo' => I18N::t('visitor_location'),
        ];

        self::open_field(I18N::t('location_source'));
        self::segments('yrwp[location_mode]', $modes, $mode);
        self::close_field();

        $lat = self::value('city_lat');
        $lon = self::value('city_lon');
        self::open_field(I18N::t('city'), 'yrwp_city_name', ['data-location' => 'city']);
        echo '<div class="yrwp-city-field">';
        echo '<input type="text" id="yrwp_city_name" class="yrwp-city" name="yrwp[city_name]" value="' . esc_attr(self::value('city_name')) . '" placeholder="' . esc_attr(I18N::t('city_placeholder')) . '" autocomplete="off">';
        foreach (['city_lat', 'city_lon', 'city_timezone'] as $key) {
            echo '<input type="hidden" name="yrwp[' . esc_attr($key) . ']" value="' . esc_attr(self::value($key)) . '">';
        }
        echo '</div>';
        echo '<p class="yrwp-city-status' . ($lat !== '' && $lon !== '' ? ' is-set' : '') . '" aria-live="polite">' . esc_html($lat !== '' && $lon !== '' ? "$lat, $lon" : I18N::t('city_help')) . '</p>';
        self::close_field();

        self::open_field(I18N::t('coordinates'), 'yrwp_lat', ['data-location' => 'manual_coords'], I18N::t('coords_help'));
        echo '<div class="yrwp-inline">';
        foreach (['lat' => 'latitude', 'lon' => 'longitude'] as $key => $label) {
            echo '<label class="yrwp-coordinate"><span>' . esc_html(I18N::t($label)) . '</span><input type="text" inputmode="decimal" id="yrwp_' . esc_attr($key) . '" name="yrwp[' . esc_attr($key) . ']" value="' . esc_attr(self::value($key)) . '" placeholder="' . ($key === 'lat' ? '59.9139' : '10.7522') . '"></label>';
        }
        echo '<button type="button" class="button yrwp-use-browser-geo">' . esc_html(I18N::t('use_my_location')) . '</button></div>';
        self::close_field();

        echo '<p class="yrwp-note" data-location="visitor_geo">' . esc_html(I18N::t('visitor_geo_help')) . '</p>';
    }

    private static function panel_look(): void
    {
        self::open_field(I18N::t('forecast_period'));
        self::segments('yrwp[period]', self::periods(), (string) self::value('period', 'current'));
        self::close_field();

        $map = self::value('template_map', []);
        foreach (self::periods() as $period => $label) {
            $chosen = $map[$period] ?? $period . '-default';
            self::open_field(I18N::t('template'), '', ['data-periods' => $period]);
            echo '<div class="yrwp-cards" role="radiogroup" aria-label="' . esc_attr(I18N::t('template') . ': ' . $label) . '">';
            foreach (Settings::TEMPLATES as $template) {
                self::card((string) $period, $template, $chosen);
            }
            echo '</div>';
            self::close_field();
        }

        self::open_field(I18N::t('show_in_widget'), '', ['data-templates' => 'default compact']);
        self::toggle('title_show', I18N::t('widget_title'), self::flag('title_show', false));
        self::toggle('show_credit', I18N::t('met_credit'), self::flag('show_credit', true), '', I18N::t('show_credit_help'));
        self::close_field();
    }

    private static function card(string $period, string $template, string $chosen): void
    {
        $slug = $period . '-' . $template;
        $labels = [
            'default' => [I18N::t('default'), I18N::t('default_help')],
            'compact' => [I18N::t('compact'), I18N::t('compact_help')],
            'manual' => [I18N::t('manual'), I18N::t('manual_help')],
            'json' => ['JSON', I18N::t('json_help')],
        ];

        echo '<label class="yrwp-card"><input type="radio" name="yrwp[template_map][' . esc_attr($period) . ']" value="' . esc_attr($slug) . '" ' . checked($chosen, $slug, false) . '>';
        echo '<span class="yrwp-card__picture">';
        if (isset(self::PREVIEWS[$slug])) {
            echo '<img src="' . esc_url(YRWP_URL . 'assets/images/' . self::PREVIEWS[$slug]) . '" alt="" loading="lazy">';
        } else {
            echo '<span class="dashicons dashicons-' . ($template === 'json' ? 'rest-api' : 'editor-code') . '" aria-hidden="true"></span>';
        }
        echo '</span><span class="yrwp-card__name">' . esc_html($labels[$template][0]) . '</span><span class="yrwp-card__text">' . esc_html($labels[$template][1]) . '</span></label>';
    }

    private static function panel_template(): void
    {
        self::code_note();
        self::code_field('current', 'current', I18N::t('manual_template'), I18N::t('manual_help_current'));
        self::code_field('today', 'today', I18N::t('manual_template'), I18N::t('manual_help_today'));
        self::code_field('today_item', 'today', I18N::t('hourly_block_template'), I18N::t('hourly_block_help'));
        foreach (['7', '9'] as $period) {
            self::code_field($period, $period, I18N::t('manual_template'), I18N::t('manual_help_days'));
            self::code_field($period . '_item', $period, I18N::t('day_block_template'), I18N::t('day_block_help'));
        }

        self::open_field(I18N::t('hour_step'), 'yrwp_today_manual_step', ['data-periods' => 'today'], I18N::t('step_help'));
        self::select('today_manual_step', [1 => I18N::t('step_1'), 2 => I18N::t('step_2'), 3 => I18N::t('step_3')], max(1, min(3, intval(self::value('today_manual_step', 1)))));
        self::close_field();

        self::open_field(I18N::t('options'));
        self::toggle('manual_show_units', I18N::t('show_units'), self::flag('manual_show_units', true), '', I18N::t('units_help'));
        foreach (['7', '9'] as $period) {
            echo '<div data-periods="' . esc_attr($period) . '">';
            self::toggle('manual_show_today_' . $period, I18N::t('show_today_day'), self::flag('manual_show_today_' . $period, true), '', I18N::t('without_today_help'));
            echo '</div>';
        }
        self::close_field();

        self::open_field(I18N::t('short_text'), 'yrwp_custom_short_text', [], I18N::t('short_text_help'));
        echo '<input type="text" id="yrwp_custom_short_text" name="yrwp[custom_short_text]" value="' . esc_attr(self::value('custom_short_text')) . '" placeholder="' . esc_attr(I18N::t('short_text_example')) . '">';
        self::close_field();

        self::open_field(I18N::t('long_text'), 'yrwp_custom_long_text', [], I18N::t('long_text_help'));
        wp_editor(self::value('custom_long_text'), 'yrwp_custom_long_text', [
            'textarea_name' => 'yrwp[custom_long_text]',
            'textarea_rows' => 6,
            'media_buttons' => false,
            'teeny' => true,
            'quicktags' => true,
        ]);
        self::close_field();
    }

    private static function panel_advanced(): void
    {
        self::code_note();
        self::open_field(I18N::t('update_frequency'), 'yrwp_refresh', [], I18N::t('refresh_help'));
        self::select('refresh', [
            900 => I18N::t('every_15_min'),
            1800 => I18N::t('every_30_min'),
            3600 => I18N::t('every_hour'),
            10800 => I18N::t('every_3_hours'),
        ], intval(self::value('refresh', 1800)));
        self::close_field();

        self::open_field(I18N::t('custom_css_class'), 'yrwp_custom_class', ['data-templates' => 'default compact']);
        echo '<input type="text" id="yrwp_custom_class" name="yrwp[custom_class]" value="' . esc_attr(self::value('custom_class')) . '" placeholder="' . esc_attr(I18N::t('css_class_example')) . '">';
        self::close_field();

        self::open_field(I18N::t('custom_css'), 'yrwp_custom_css', ['data-templates' => 'default compact manual'], I18N::t('css_help'));
        echo '<div class="yrwp-code" data-mode="css"><textarea id="yrwp_custom_css" name="yrwp[custom_css]" rows="10" class="code" placeholder=".my-weather-block { }"' . self::code_lock() . '>' . esc_textarea(self::value('custom_css')) . '</textarea></div>';
        self::close_field();
    }

    /** Own HTML and CSS are for those who may put any code on the site (Settings::from_form()). */
    private static function code_lock(): string
    {
        return Settings::may_write_code() ? '' : ' readonly';
    }

    private static function code_note(): void
    {
        if (!Settings::may_write_code()) {
            echo '<p class="yrwp-note yrwp-note--locked">' . esc_html(I18N::t('code_locked')) . '</p>';
        }
    }

    /**
     * A template's code with its tokens beside it: a click puts one in.
     */
    private static function code_field(string $key, string $period, string $label, string $help): void
    {
        $id = 'yrwp_manual_template_' . $key;

        self::open_field($label, $id, ['data-periods' => $period], $help);
        echo '<div class="yrwp-code-with-tokens"><div class="yrwp-code" data-mode="html">';
        echo '<textarea id="' . esc_attr($id) . '" name="yrwp[manual_templates][' . esc_attr($key) . ']" rows="14" class="code"' . self::code_lock() . '>' . esc_textarea(Own_HTML::template($key, self::$meta)) . '</textarea></div>';
        echo '<div class="yrwp-tokens"><strong>' . esc_html(I18N::t('tokens_title')) . '</strong><ul>';
        foreach (Tokens::help($key) as $token => $text) {
            echo '<li><button type="button" class="yrwp-token" data-editor="' . esc_attr($id) . '">{{ ' . esc_html($token) . ' }}</button><span>' . esc_html($text) . '</span></li>';
        }
        echo '</ul></div></div>';
        self::close_field();
    }

    /**
     * @param string $label Label.
     * @param string $for   Id of its only input, '' for a group.
     * @param array  $when  data-location, data-periods, data-templates: when it is shown.
     * @param string $help  HTML under the field.
     */
    private static function open_field(string $label, string $for = '', array $when = [], string $help = ''): void
    {
        self::$help = $help;
        echo '<div class="yrwp-field"';
        foreach ($when as $name => $value) {
            echo ' ' . esc_attr($name) . '="' . esc_attr($value) . '"';
        }
        echo '>';
        echo $for !== '' ? '<label class="yrwp-field__label" for="' . esc_attr($for) . '">' : '<span class="yrwp-field__label">';
        echo esc_html($label) . ($for !== '' ? '</label>' : '</span>');
        echo '<div class="yrwp-field__body">';
    }

    /** @var string Help of the field open now. */
    private static $help = '';

    private static function close_field(): void
    {
        if (self::$help !== '') {
            echo '<p class="yrwp-help">' . wp_kses_post(self::$help) . '</p>';
        }
        echo '</div></div>';
    }

    private static function segments(string $name, array $options, string $chosen): void
    {
        echo '<div class="yrwp-segments">';
        foreach ($options as $value => $label) {
            echo '<label><input type="radio" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" ' . checked($chosen, (string) $value, false) . '><span>' . esc_html($label) . '</span></label>';
        }
        echo '</div>';
    }

    private static function toggle(string $key, string $label, bool $on, string $class = '', string $help = ''): void
    {
        echo '<label class="yrwp-toggle ' . esc_attr($class) . '"><input type="checkbox" name="yrwp[' . esc_attr($key) . ']" value="1" ' . checked($on, true, false) . '><span class="yrwp-toggle__track" aria-hidden="true"></span><span>' . esc_html($label) . '</span></label>';
        if ($help !== '') {
            echo '<p class="yrwp-help">' . wp_kses_post($help) . '</p>';
        }
    }

    private static function select(string $key, array $options, int $chosen): void
    {
        // A value saved by an older version or by code stays choosable.
        if (!isset($options[$chosen])) {
            $options[$chosen] = (string) $chosen;
        }
        echo '<select id="yrwp_' . esc_attr($key) . '" name="yrwp[' . esc_attr($key) . ']">';
        foreach ($options as $value => $label) {
            echo '<option value="' . esc_attr($value) . '" ' . selected($chosen, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
    }

    private static function value(string $key, $default = '')
    {
        return self::$meta[$key] ?? $default;
    }

    private static function flag(string $key, bool $default): bool
    {
        return isset(self::$meta[$key]) ? !empty(self::$meta[$key]) : $default;
    }
}
