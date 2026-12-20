<?php
/**
 * The Info tab in English (I18N).
 */

if (!defined('ABSPATH')) exit;

return [
    'header_title' => 'YR Weather Pro',
    'header_intro' => 'The plugin uses official MET Norway forecast data, combines it with local SVG icons and template logic, and outputs weather widgets through shortcodes. This page summarizes the APIs, database usage, requirements, features, template modes, and important usage notes.',
    'sections' => [
        [
            'title' => 'Where The Plugin Gets Data',
            'items' => [
                '<strong>Weather forecast:</strong> official MET Norway API endpoint <code>{forecast_api}</code>.',
                '<strong>Relation to YR:</strong> this is the same MET forecast platform used by <code>yr.no</code>.',
                '<strong>City autocomplete:</strong> Open-Meteo geocoding endpoint <code>{geocoding_api}</code> is used only for finding coordinates by city name.',
                '<strong>Icons:</strong> both weather icons and detail icons are stored locally in the plugin package.',
            ],
        ],
        [
            'title' => 'Database Usage',
            'items' => [
                'The plugin <strong>does not create new custom database tables</strong>.',
                'The plugin <strong>does not add new SQL columns</strong> to the WordPress database schema.',
                'Weather widgets are stored as custom post type entries in <code>wp_posts</code>.',
                'Per-widget settings are stored in <code>wp_postmeta</code> under the meta key <code>_yrwp</code>.',
                'Global plugin settings are stored in <code>wp_options</code> under the option key <code>yrwp_options</code>, what the roles may do under <code>yrwp_roles</code>.',
                'Cached weather responses are stored through WordPress transients, which usually means additional records in <code>wp_options</code> such as <code>yrwp_cache_*</code>.',
            ],
        ],
        [
            'title' => 'Important API Rules',
            'items' => [
                'MET Norway expects a valid <strong>User-Agent</strong> that identifies your website or application.',
                'The plugin provides a dedicated contact email field in <strong>Settings</strong>.',
                'Using a real contact email is strongly recommended for compliance and supportability.',
                'Weather responses are cached with WordPress transients to reduce repeated API traffic.',
            ],
        ],
        [
            'title' => 'Forecast Periods',
            'items' => [
                '<strong>Current weather</strong>',
                '<strong>Today</strong>',
                '<strong>7 days</strong>',
                '<strong>9 days</strong>',
            ],
            'description' => 'Each period can use its own template type.',
        ],
        [
            'title' => 'Template Types',
            'items' => [
                '<strong>Default:</strong> ready-made standard layout.',
                '<strong>Compact:</strong> reduced layout for smaller blocks.',
                '<strong>Manual:</strong> custom HTML templates with placeholders.',
                '<strong>JSON:</strong> structured raw output for integrations or debugging.',
            ],
        ],
        [
            'title' => 'Manual Template Features',
            'items' => [
                'Editable HTML templates directly in the admin area.',
                'Placeholder lists for all supported manual template modes.',
                'A click on a placeholder puts it in the template.',
                'Optional display of measurement units for formatted Manual placeholders.',
                'Separate block templates for hourly and daily repeated items.',
            ],
        ],
        [
            'title' => 'Icons',
            'items' => [
                'Weather icons are mapped from MET <code>symbol_code</code> values.',
                'Detail icons are available for temperature, wind, humidity, pressure, precipitation and cloud cover.',
                'Icons are loaded from local plugin assets, not from a remote CDN.',
            ],
            'description' => 'Assets base path: <code>{icons_path}</code>',
        ],
        [
            'title' => 'Location Modes',
            'items' => [
                '<strong>Manual coordinates</strong> for exact fixed points.',
                '<strong>City search</strong> for quick coordinate lookup.',
                '<strong>Visitor geolocation</strong> via browser permission and plugin REST flow.',
            ],
        ],
        [
            'title' => 'Key Plugin Capabilities',
            'items' => [
                'Create multiple widget instances and configure each one independently.',
                'Use shortcode output with <code>[yr_weather id="123"]</code>.',
                'Apply per-widget custom CSS.',
                'Use built-in templates or fully custom Manual layouts.',
                'Choose refresh intervals for cached weather data.',
                'Render localized labels and condition text from plugin logic.',
            ],
        ],
        [
            'title' => 'Best Practices',
            'items' => [
                'Always fill in the User-Agent email before production use.',
                'Do not set refresh intervals lower than you actually need.',
                'Keep custom CSS scoped to widget classes to avoid accidental global styling.',
                'Remember that Manual templates render placeholders only and do not execute PHP code.',
                'Expect visitor geolocation to depend on browser permission and device support.',
            ],
        ],
    ],
];
