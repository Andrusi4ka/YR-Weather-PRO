<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * The Info tab of the settings (languages/info-*.php).
 */
class Info
{
    public static function render(): void
    {
        $content = I18N::info_content();

        echo '<div class="yrwp-info-page"><article class="yrwp-info-article">';
        echo '<header class="yrwp-info-header"><h2>' . esc_html($content['header_title']) . '</h2><p>' . esc_html($content['header_intro']) . '</p></header>';
        foreach ($content['sections'] as $section) {
            self::render_section($section);
        }
        self::render_footer();
        echo '</article></div>';
    }

    private static function render_section(array $section): void
    {
        echo '<section class="yrwp-info-section"><h3>' . esc_html($section['title']) . '</h3><ul>';
        foreach ($section['items'] ?? [] as $item) {
            echo '<li>' . wp_kses_post(self::fill($item)) . '</li>';
        }
        echo '</ul>';
        if (!empty($section['description'])) {
            echo '<p class="description">' . wp_kses_post(self::fill($section['description'])) . '</p>';
        }
        echo '</section>';
    }

    private static function fill(string $text): string
    {
        return strtr($text, [
            '{forecast_api}' => 'https://api.met.no/weatherapi/locationforecast/2.0/compact',
            '{geocoding_api}' => 'https://geocoding-api.open-meteo.com/v1/search',
            '{icons_path}' => esc_html(YRWP_URL . 'assets/icons/'),
        ]);
    }

    private static function render_footer(): void
    {
        $text = I18N::t('version_footer', [
            'label' => I18N::t('version_label'),
            'version' => YRWP_VERSION,
            'year' => gmdate('Y'),
        ]);

        echo '<footer class="yrwp-info-footer"><div class="yrwp-info-footer__meta">' . esc_html($text) . '</div>';
        echo '<a class="yrwp-info-footer__brand" href="https://relevant.no/" target="_blank" rel="noopener noreferrer">';
        echo '<img src="' . esc_url(YRWP_URL . 'assets/images/Relevant-logo.png') . '" alt="Relevant logo"></a></footer>';
    }
}
