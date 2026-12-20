<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * Pieces of HTML the templates share.
 */
class View
{
    /** @param string $text Key of the text (I18N). */
    public static function error(string $text): string
    {
        return '<div class="yrwp-body yrwp-error">' . esc_html(I18N::t($text)) . '</div>';
    }

    public static function updated(string $block, ?int $updated_at, ?\DateTimeZone $zone): void
    {
        if ($updated_at) {
            $time = wp_date(Shortcode::get_site_time_format(), $updated_at, $zone);
            echo '<p class="' . esc_attr($block) . '__updated">' . esc_html(I18N::t('updated', ['time' => $time])) . '</p>';
        }
    }

    /**
     * A value with its icon.
     *
     * @param string $block The template's block of classes.
     * @param string $key   MET's field.
     * @param mixed  $value Nothing is shown without it.
     */
    public static function detail(string $block, string $key, $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $label = I18N::field_label($key);
        $icon = Icons::detail_img($key);
        printf(
            '<div class="%1$s__detail %1$s__detail--%2$s">%3$s<span class="%1$s__detail-value">%4$s</span></div>',
            esc_attr($block),
            esc_attr(sanitize_key($key)),
            $icon !== '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here.
                ? '<span class="' . esc_attr($block) . '__detail-label ' . esc_attr($block) . '__detail-label--icon" title="' . esc_attr($label) . '">' . $icon . '</span>'
                : '<span class="' . esc_attr($block) . '__detail-label">' . esc_html($label) . '</span>',
            esc_html(I18N::format_value($key, $value))
        );
    }

    /**
     * Temperature, wind, humidity and clouds of a day or all of them.
     *
     * @param string $block   The template's block of classes.
     * @param array  $summary Forecast::summary().
     */
    public static function overview(string $block, array $summary): void
    {
        $texts = ['air_temperature' => 'temperature', 'wind_speed' => 'wind', 'relative_humidity' => 'humidity', 'cloud_area_fraction' => 'clouds'];

        echo '<div class="' . esc_attr($block) . '__overview">';
        foreach ($texts as $key => $text) {
            if (!isset($summary[$key])) {
                continue;
            }
            $value = is_array($summary[$key])
                ? $summary[$key]['min'] . '°C / ' . $summary[$key]['max'] . '°C'
                : I18N::format_value($key, $summary[$key]);
            printf(
                '<div class="%1$s__overview-item"><span class="%1$s__overview-label">%2$s</span><span class="%1$s__overview-value">%3$s</span></div>',
                esc_attr($block),
                esc_html(I18N::t($text)),
                esc_html($value)
            );
        }
        echo '</div>';
    }

    /** A JSON template: the data as text. */
    public static function json(string $period, array $meta, array $timeseries, array $days): void
    {
        if (!empty($meta['title_show'])) {
            echo '<h3 class="yrwp-title">' . esc_html($meta['_widget_title'] ?? '') . '</h3>';
        }
        echo '<pre class="yrwp-json-output">' . esc_html(Shortcode::render_period_json($period, compact('timeseries', 'days'))) . '</pre>';
    }
}
