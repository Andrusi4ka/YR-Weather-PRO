<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * [yr_weather id="123"]: a widget on the site.
 */
class Shortcode
{
    /** Styles of the templates that share a stylesheet => that one. */
    private const SHARED_STYLES = [
        '7-default' => 'days-default',
        '9-default' => 'days-default',
        '7-compact' => 'days-compact',
        '9-compact' => 'days-compact',
    ];

    public static function init()
    {
        add_shortcode('yr_weather', [__CLASS__, 'render']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'assets']);
    }

    /**
     * Registered on every page, enqueued only where a widget is: up front for
     * a post whose content has the shortcode, otherwise by render() (page
     * builders, widgets), in which case WordPress prints them in the footer.
     */
    public static function assets()
    {
        self::register_assets();

        $post = get_post();
        if (!is_singular() || !$post || !has_shortcode((string) $post->post_content, 'yr_weather')) {
            return;
        }
        self::enqueue_assets();
        preg_match_all('/\[yr_weather\b[^\]]*?\bid=["\']?(\d+)/', $post->post_content, $match);
        foreach ($match[1] as $id) {
            self::enqueue_template_style(self::active_template(self::widget((int) $id) ?: []));
        }
    }

    private static function register_assets()
    {
        if (wp_script_is('yrwp-frontend', 'registered')) {
            return;
        }

        self::register_style('yrwp-frontend', 'frontend.css');
        foreach (array_unique(self::SHARED_STYLES) as $shared) {
            self::register_style('yrwp-template-' . $shared, 'templates/template-' . $shared . '.css', ['yrwp-frontend']);
        }
        // Before the templates ask for them: a theme's copy of one gets the shared stylesheet too.
        foreach (Settings::PERIODS as $period) {
            foreach (['default', 'compact'] as $kind) {
                $slug = $period . '-' . $kind;
                $needs = isset(self::SHARED_STYLES[$slug]) ? 'yrwp-template-' . self::SHARED_STYLES[$slug] : 'yrwp-frontend';
                self::register_style('yrwp-template-' . $slug, 'templates/template-' . $slug . '.css', [$needs]);
            }
        }

        wp_register_script('yrwp-frontend', YRWP_URL . 'assets/frontend.js', [], yrwp_asset_version('assets/frontend.js'), true);
        wp_localize_script('yrwp-frontend', 'YRWP_FRONT', [
            'rest'  => esc_url_raw(rest_url('yrwp/v1/weather')),
            'locale' => str_replace('_', '-', determine_locale()),
            'strings' => [
                'unsupported' => I18N::t('geo_unsupported'),
                'unavailable' => I18N::t('weather_unavailable'),
                'denied' => I18N::t('geo_denied'),
            ],
        ]);
    }

    private static function register_style(string $handle, string $file, array $needs = [])
    {
        wp_register_style($handle, YRWP_URL . 'assets/style/' . $file, $needs, yrwp_asset_version('assets/style/' . $file));
    }

    private static function enqueue_assets()
    {
        self::register_assets();
        wp_enqueue_style('yrwp-frontend');
        wp_enqueue_script('yrwp-frontend');
    }

    /** One's own HTML and JSON have none. */
    private static function enqueue_template_style(string $template)
    {
        if (wp_style_is('yrwp-template-' . $template, 'registered')) {
            wp_enqueue_style('yrwp-template-' . $template);
        }
    }

    public static function render($atts)
    {
        $atts = shortcode_atts(['id' => 0], $atts);
        $meta = self::widget((int) $atts['id']);

        return $meta ? self::render_widget((int) $atts['id'], $meta) : '';
    }

    /**
     * @return array|null The settings of a widget that is shown, with its title in _widget_title.
     */
    public static function widget(int $id): ?array
    {
        $post = $id > 0 ? get_post($id) : null;
        if (!$post || $post->post_type !== CPT::POST_TYPE || $post->post_status === 'trash') {
            return null;
        }
        $meta = Settings::get($id);

        return empty($meta['enabled']) ? null : ['_widget_title' => get_the_title($id)] + $meta;
    }

    /**
     * @param int   $id   Widget, 0 in the preview.
     * @param array $meta Its settings, with its title in _widget_title.
     */
    public static function render_widget(int $id, array $meta): string
    {
        self::enqueue_assets();

        $template = self::active_template($meta);
        $body = ($meta['location_mode'] ?? '') === 'visitor_geo'
            ? self::loading($template)
            : self::forecast($meta);

        if (!self::is_raw($template)) {
            return self::wrap($id, $meta, $body);
        }
        // One's own HTML and JSON come without the plugin's. Where the place is
        // the visitor's, frontend.js needs to know which widget to ask for.
        if (($meta['location_mode'] ?? '') === 'visitor_geo') {
            $body = '<div ' . self::data($id, $meta) . ' data-yrwp-raw="1">' . $body . '</div>';
        }

        return (self::is($template, 'json') ? '' : self::style($meta)) . $body;
    }

    private static function wrap(int $id, array $meta, string $body): string
    {
        $class = trim('yrwp-widget ' . sanitize_html_class($meta['custom_class'] ?? ''));
        $title = !empty($meta['title_show']) ? '<h3 class="yrwp-title">' . esc_html($meta['_widget_title'] ?? '') . '</h3>' : '';

        return '<div class="' . esc_attr($class) . '" ' . self::data($id, $meta) . '>' . $title . self::style($meta) . $body . self::met_credit($meta) . '</div>';
    }

    private static function data(int $id, array $meta): string
    {
        return 'data-yrwp-id="' . $id . '" data-yrwp-mode="' . esc_attr($meta['location_mode'] ?? 'manual_coords') . '"';
    }

    private static function style(array $meta): string
    {
        $css = Settings::sanitize_css((string) ($meta['custom_css'] ?? ''));

        return $css !== '' ? '<style>' . $css . '</style>' : '';
    }

    /** Until the visitor's place is known; the template comes by REST, its stylesheet cannot. */
    private static function loading(string $template): string
    {
        self::enqueue_template_style($template);

        return '<div class="yrwp-body yrwp-loading">' . esc_html(I18N::t('loading_weather')) . '</div>';
    }

    private static function forecast(array $meta): string
    {
        $place = Location::coordinates($meta);
        if (!$place) {
            return self::error($meta, 'coordinates_not_set', 'Coordinates are not set.');
        }
        $forecast = MET::forecast($place[0], $place[1], (int) ($meta['refresh'] ?? 1800));

        return $forecast
            ? self::render_from_api($meta, $forecast['data'], $forecast['updated_at'])
            : self::error($meta, 'weather_unavailable', 'Weather unavailable.');
    }

    private static function error(array $meta, string $text, string $json_text): string
    {
        $template = self::active_template($meta);
        if (!self::is($template, 'json')) {
            return View::error($text);
        }

        return self::json(['ok' => false, 'period' => $meta['period'] ?? 'current', 'template' => $template, 'error' => $json_text]);
    }

    /**
     * Credit line MET Norway's licence (CC BY 4.0) asks for, unless the widget
     * switches it off (e.g. the site credits MET elsewhere). One's own HTML
     * and JSON leave it to whoever writes them.
     */
    private static function met_credit(array $meta): string
    {
        if (isset($meta['show_credit']) && empty($meta['show_credit'])) {
            return '';
        }

        return '<p class="yrwp-credit"><a href="https://www.met.no/" target="_blank" rel="noopener noreferrer">' . esc_html(I18N::t('met_credit')) . '</a></p>';
    }

    public static function render_from_api(array $meta, array $api, ?int $updated_at): string
    {
        $meta['location_timezone'] = Location::timezone($meta, $api);
        $timeseries = Forecast::upcoming($api['properties']['timeseries'] ?? []);
        if (!$timeseries) {
            return View::error('no_data');
        }

        $template = self::active_template($meta);

        return self::load_template($template, [
            'meta' => $meta,
            'period' => $meta['period'] ?? 'current',
            'timeseries' => $timeseries,
            'days' => Forecast::by_day($timeseries, Location::zone($meta) ?: wp_timezone()),
            'updated_at' => $updated_at,
            'template' => $template,
            'zone' => Location::zone($meta),
        ]);
    }

    /** "7-default": the one chosen for the widget's period. */
    private static function active_template(array $meta): string
    {
        $period = $meta['period'] ?? 'current';

        return (string) ($meta['template_map'][$period] ?? $period . '-default');
    }

    private static function is(string $template, string $kind): bool
    {
        return substr($template, -strlen($kind) - 1) === '-' . $kind;
    }

    private static function is_raw(string $template): bool
    {
        return self::is($template, 'manual') || self::is($template, 'json');
    }

    /**
     * The theme's own one, your-theme/yr-weather-pro/template-{$slug}.php,
     * else the plugin's.
     */
    private static function locate_template_file(string $slug): string
    {
        $name = 'template-' . sanitize_key($slug) . '.php';
        $in_theme = locate_template(['yr-weather-pro/' . $name]);
        if ($in_theme !== '') {
            return $in_theme;
        }

        return YRWP_PATH . 'templates/' . (file_exists(YRWP_PATH . 'templates/' . $name) ? $name : 'template-current-default.php');
    }

    private static function load_template(string $slug, array $data): string
    {
        $file = self::locate_template_file($slug);

        // Make variables available inside template:
        // $meta, $period, $timeseries, $days, $updated_at, $template, $zone
        extract($data, EXTR_SKIP); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract

        ob_start();
        include $file;
        return (string) ob_get_clean();
    }

    /** @param mixed $data */
    private static function json($data): string
    {
        return (string) wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /* ====== Functions for the templates, the theme's too (README.md) ====== */

    public static function get_site_time_format(): string
    {
        return (string) get_option('time_format', 'H:i');
    }

    public static function get_weather_icon_svg(?string $symbol_code): string
    {
        return Icons::weather_svg((string) $symbol_code);
    }

    public static function get_row_symbol_code(array $row): string
    {
        return Forecast::symbol([$row]);
    }

    public static function render_period_json(string $period, array $data): string
    {
        return self::json(Forecast::payload($period, $data['timeseries'] ?? [], $data['days'] ?? []));
    }

    public static function get_manual_template_tokens(string $period, array $meta, array $source, ?int $updated_at): Token_Set
    {
        return Own_HTML::tokens($period, $meta, $source, $updated_at);
    }

    /** @param Token_Set|array $tokens */
    public static function render_manual_template(string $template, $tokens): string
    {
        return Own_HTML::render($template, $tokens);
    }
}
