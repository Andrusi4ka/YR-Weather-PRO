<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * Preview beside a widget's settings, as in Relevant Slider: a frame with the
 * widget as the form's values draw it, saved or not. Nothing of the widget is
 * saved: assets/preview.js posts the form and shows the page it gets back.
 * The page has the widget and the plugin's own assets, without the theme.
 */
class Preview
{
    const ACTION = 'yrwp_preview';

    /** Shown while there is no place to show: Oslo. */
    private const EXAMPLE = ['59.9139', '10.7522', 'Europe/Oslo'];

    /**
     * The devices drawn round the frame (Relevant Slider's drawings): the
     * frame's size in px; the drawing's size, its screen's box and corner
     * radius in the drawing's units.
     */
    private const DEVICES = [
        'desktop' => [
            'size' => [1280, 721],
            'file' => 'desktop.svg',
            'drawing' => [1000.2, 793.1],
            'screen' => [22.89, 23.39, 954.91, 537.91],
            'radius' => 0,
        ],
        'tablet' => [
            'size' => [820, 1101],
            'file' => 'tablet.svg',
            'drawing' => [1379.63, 1789.88],
            'screen' => [78.02, 84.23, 1214.8, 1631.04],
            'radius' => 17.15,
        ],
        'mobile' => [
            'size' => [390, 844],
            'file' => 'phone.svg',
            'drawing' => [213.04, 429.61],
            'screen' => [12.01, 10.13, 188.99, 409.35],
            'radius' => 24.05,
        ],
    ];

    public static function init(): void
    {
        add_action('wp_ajax_' . self::ACTION, [__CLASS__, 'send']);
    }

    /** The preview's column on the edit screen. */
    public static function render_panel(int $post_id): void
    {
        $icons = ['desktop' => 'desktop', 'tablet' => 'tablet', 'mobile' => 'smartphone'];

        printf(
            '<div class="yrwp-preview" data-post="%d" data-nonce="%s" data-devices="%s">',
            $post_id,
            esc_attr(wp_create_nonce(self::ACTION . '_' . $post_id)),
            esc_attr(wp_json_encode(self::DEVICES))
        );
        echo '<div class="yrwp-preview__bar"><span class="yrwp-preview__title">' . esc_html(I18N::t('preview')) . '</span>';
        self::icon_button('turn', 'rotate.svg', I18N::t('preview_turn'));
        self::icon_button('dark', 'light-dark.svg', I18N::t('preview_dark'));
        echo '<div class="yrwp-segments yrwp-preview__devices" role="group" aria-label="' . esc_attr(I18N::t('preview_device')) . '">';
        foreach ($icons as $device => $icon) {
            $label = I18N::t('device_' . $device);
            printf(
                '<button type="button" data-device="%1$s" aria-pressed="false" title="%2$s" aria-label="%2$s"><span class="dashicons dashicons-%3$s" aria-hidden="true"></span></button>',
                esc_attr($device),
                esc_attr($label),
                esc_attr($icon)
            );
        }
        echo '</div>';
        echo '<button type="button" class="button yrwp-preview__update"><span class="dashicons dashicons-update" aria-hidden="true"></span>' . esc_html(I18N::t('preview_update')) . '</button></div>';

        foreach (['failed', 'off', 'visitor', 'no_place'] as $note) {
            echo '<p class="yrwp-preview__note" data-note="' . esc_attr($note) . '" hidden>' . esc_html(I18N::t('preview_' . $note)) . '</p>';
        }

        echo '<div class="yrwp-preview__stage"><iframe class="yrwp-preview__frame" title="' . esc_attr(I18N::t('preview')) . '" src="about:blank"></iframe>';
        foreach (self::DEVICES as $device => $drawn) {
            echo '<img class="yrwp-preview__device" data-device="' . esc_attr($device) . '" src="' . esc_url(YRWP_URL . 'assets/images/preview/' . $drawn['file']) . '" alt="" hidden>';
        }
        echo '</div></div>';
    }

    private static function icon_button(string $name, string $file, string $label): void
    {
        printf(
            '<button type="button" class="button yrwp-preview__%1$s" aria-pressed="false" title="%2$s" aria-label="%2$s">%3$s</button>',
            esc_attr($name),
            esc_attr($label),
            file_get_contents(YRWP_PATH . 'assets/images/preview/' . $file) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own SVG.
        );
    }

    /** Answers the editor with the preview's page. */
    public static function send(): void
    {
        $post_id = absint($_POST['post_id'] ?? 0);
        $post = $post_id ? get_post($post_id) : null;

        if (
            !$post || $post->post_type !== CPT::POST_TYPE
            || !check_ajax_referer(self::ACTION . '_' . $post_id, 'nonce', false)
            || !current_user_can('edit_post', $post_id)
        ) {
            wp_die('', '', ['response' => 403]);
        }

        $in = wp_unslash($_POST['yrwp'] ?? []); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- CPT::sanitize().

        nocache_headers();
        header('Content-Type: text/html; charset=' . get_option('blog_charset'));
        echo self::page($post_id, is_array($in) ? $in : [], sanitize_text_field(wp_unslash($_POST['title'] ?? ''))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
        exit;
    }

    /**
     * @param int    $post_id The widget.
     * @param array  $in      Fields of the form, unslashed.
     * @param string $title   The widget's title.
     * @return string The page in the frame.
     */
    public static function page(int $post_id, array $in, string $title): string
    {
        // In the site's language, as visitors get it, not the user's own.
        $switched = switch_to_locale(get_locale());
        I18N::$for_site = true;

        $meta = Settings::from_form($in, $post_id);
        $meta['_widget_title'] = $title;
        $widget = Shortcode::render_widget(0, self::with_place($meta));

        ob_start();
        ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html($title); ?></title>
<style>
html, body { margin: 0; background: #fff; }
body { box-sizing: border-box; min-height: 100vh; padding: 24px; color: #1d2327; font: 16px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
html.yrwp-dark, html.yrwp-dark body { background: #121212; color: #e6e6e6; }
@media (max-width: 767px) { body { padding: 48px 14px 24px; } }
@media (max-width: 1024px) {
  html { scrollbar-width: thin; scrollbar-color: rgba(128, 128, 128, 0.6) transparent; }
}
</style>
<?php wp_print_styles(wp_styles()->queue); ?>
</head>
<body>
<?php echo $widget; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as on the site. ?>
<?php wp_print_scripts(wp_scripts()->queue); ?>
</body>
</html>
        <?php
        $page = (string) ob_get_clean();
        I18N::$for_site = false;

        if ($switched) {
            restore_previous_locale();
        }

        return $page;
    }

    /**
     * The example place where the widget has none yet or takes the visitor's.
     */
    private static function with_place(array $meta): array
    {
        if ($meta['location_mode'] === 'visitor_geo' || !Location::coordinates($meta)) {
            $meta['location_mode'] = 'city';
            [$meta['city_lat'], $meta['city_lon'], $meta['city_timezone']] = self::EXAMPLE;
            $meta['city_name'] = 'Oslo';
        }

        return $meta;
    }
}
