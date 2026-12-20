<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * The weather widgets in the admin: their post type, list, edit screen's
 * boxes and saving.
 */
class CPT
{
    const POST_TYPE = 'yrwp_widget';

    public static function init()
    {
        add_action('init', [__CLASS__, 'register']);
        add_action('add_meta_boxes', [__CLASS__, 'metaboxes']);
        add_action('save_post_' . self::POST_TYPE, [__CLASS__, 'save']);
        add_filter('manage_' . self::POST_TYPE . '_posts_columns', [__CLASS__, 'add_admin_columns']);
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', [__CLASS__, 'render_admin_column'], 10, 2);
    }

    public static function register()
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name' => I18N::t('yr_weather'),
                'singular_name' => I18N::t('weather_widget'),
                'add_new' => I18N::t('add_weather_widget'),
                'add_new_item' => I18N::t('add_weather_widget'),
                'edit_item' => I18N::t('edit_weather_widget'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => Admin::PAGE,
            'supports' => ['title'],
            // The plugin's own, given per role in its settings: any widget, whoever made it.
            'capability_type' => self::POST_TYPE,
            'capabilities' => Roles::post_type_capabilities(),
            'map_meta_cap' => true,
        ]);
    }

    public static function metaboxes()
    {
        add_meta_box('yrwp_settings', I18N::t('widget_settings'), [Editor::class, 'render'], self::POST_TYPE, 'normal', 'high');
        add_meta_box('yrwp_shortcode', I18N::t('shortcode'), [__CLASS__, 'render_shortcode_box'], self::POST_TYPE, 'side', 'default');
    }

    public static function render_shortcode_box($post)
    {
        self::render_shortcode((int) $post->ID, true);
        echo '<p style="margin-top:8px;">' . esc_html(I18N::t('copy_paste')) . '</p>';
    }

    public static function add_admin_columns(array $columns): array
    {
        unset($columns['date']);

        return $columns + [
            'yrwp_status' => I18N::t('status'),
            'yrwp_place' => I18N::t('tab_location'),
            'yrwp_look' => I18N::t('tab_look'),
            'yrwp_shortcode' => I18N::t('shortcode'),
        ];
    }

    public static function render_admin_column(string $column, int $post_id): void
    {
        if ($column === 'yrwp_shortcode') {
            self::render_shortcode($post_id);
            return;
        }

        $meta = Settings::get($post_id);
        if ($column === 'yrwp_status') {
            $on = !empty($meta['enabled']);
            echo '<span class="yrwp-status' . ($on ? ' is-on' : '') . '">' . esc_html(I18N::t($on ? 'status_on' : 'status_off')) . '</span>';
        } elseif ($column === 'yrwp_place') {
            echo esc_html(Location::label($meta));
        } elseif ($column === 'yrwp_look') {
            $period = (string) ($meta['period'] ?? 'current');
            $template = str_replace($period . '-', '', (string) ($meta['template_map'][$period] ?? 'default'));
            echo esc_html((Editor::periods()[$period] ?? $period) . ' · ' . ($template === 'json' ? 'JSON' : I18N::t($template)));
        }
    }

    private static function render_shortcode(int $post_id, bool $is_sidebar = false): void
    {
        $shortcode = '[yr_weather id="' . $post_id . '"]';

        printf(
            '<div class="yrwp-shortcode-box%1$s"><code class="yrwp-shortcode-value">%2$s</code><button type="button" class="button button-small yrwp-copy-shortcode" data-shortcode="%3$s">%4$s</button></div>',
            $is_sidebar ? ' is-sidebar' : '',
            esc_html($shortcode),
            esc_attr($shortcode),
            esc_html(I18N::t('copy'))
        );
    }

    public static function save($post_id)
    {
        $nonce = $_POST['yrwp_nonce'] ?? '';
        if (!is_string($nonce) || !wp_verify_nonce($nonce, 'yrwp_save_widget')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        // Unslashed before it is cleaned: since WordPress 7.2 wp_kses_post() takes
        // class=\"a b\" apart ("&quot;a", the rest lost).
        $in = wp_unslash($_POST['yrwp'] ?? []); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Settings::sanitize().
        Settings::save((int) $post_id, is_array($in) ? $in : []);
    }

    /**
     * For templates in themes that older versions were copied from.
     */
    public static function default_manual_template(string $period): string
    {
        return Own_HTML::starting($period);
    }
}
