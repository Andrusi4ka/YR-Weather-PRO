<?php
namespace YRWP;

if (!defined('ABSPATH')) exit;

class Admin {
    const OPT_KEY = 'yrwp_options';
    const PAGE = 'yrwp_main';

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_menu', [__CLASS__, 'widgets_first'], 100);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('wp_ajax_yrwp_city_search', [__CLASS__, 'ajax_city_search']);
        add_filter('plugin_action_links_' . plugin_basename(YRWP_FILE), [__CLASS__, 'action_links']);
    }

    /**
     * "Settings" link next to Deactivate in the Plugins list.
     */
    public static function action_links($links) {
        if (!current_user_can(Roles::ALL)) {
            return $links;
        }

        array_unshift($links, '<a href="' . esc_url(self::url()) . '">' . esc_html(I18N::t('settings')) . '</a>');

        return $links;
    }

    public static function menu() {
        $widgets = 'post_type=' . CPT::POST_TYPE;

        add_menu_page(I18N::t('yr_weather'), I18N::t('yr_weather'), Roles::EDIT, self::PAGE, [__CLASS__, 'render'], 'dashicons-cloud', 56);
        // WordPress lets a role that may not write posts open this screen only when the menu has it.
        add_submenu_page(self::PAGE, I18N::t('add_weather_widget'), I18N::t('add_weather_widget'), Roles::CREATE, 'post-new.php?' . $widgets);
        add_submenu_page(self::PAGE, I18N::t('settings'), I18N::t('settings'), Roles::ALL, self::PAGE, [__CLASS__, 'render']);
    }

    /**
     * The widgets come first in the menu, and so a click on "YR Weather" opens them.
     */
    public static function widgets_first() {
        global $submenu;

        $widgets = 'edit.php?post_type=' . CPT::POST_TYPE;
        $items = $submenu[self::PAGE] ?? [];
        $order = [$widgets => 0, 'post-new.php?post_type=' . CPT::POST_TYPE => 1];
        usort($items, static function ($a, $b) use ($order) {
            return ($order[$a[2]] ?? 2) - ($order[$b[2]] ?? 2);
        });
        $submenu[self::PAGE] = $items; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
    }

    public static function register_settings() {
        register_setting('yrwp_general', self::OPT_KEY, [
            'type' => 'array',
            'sanitize_callback' => [__CLASS__, 'sanitize_options']
        ]);

        add_settings_section('yrwp_sec_general', '', '__return_false', 'yrwp_general');
        add_settings_field('language', I18N::t('language'), [__CLASS__, 'field_language'], 'yrwp_general', 'yrwp_sec_general', ['label_for' => 'yrwp_language']);
        add_settings_field('user_agent_email', I18N::t('contact_email'), [__CLASS__, 'field_email'], 'yrwp_general', 'yrwp_sec_general');
    }

    public static function sanitize_options($opts) {
        $opts = is_array($opts) ? $opts : [];
        $out = [];

        // The language belongs to the user, not to the site's options.
        if (isset($opts['language']) && get_current_user_id()) {
            $language = (string) $opts['language'];
            update_user_meta(get_current_user_id(), I18N::KEY, isset(I18N::NAMES[$language]) ? $language : '');
        }

        $out['user_agent_email'] = sanitize_email($opts['user_agent_email'] ?? '');
        return $out;
    }

    public static function field_language() {
        $chosen = I18N::chosen();
        echo '<select id="yrwp_language" name="' . esc_attr(self::OPT_KEY) . '[language]">';
        foreach (['' => I18N::t('language_auto')] + I18N::NAMES as $language => $name) {
            echo '<option value="' . esc_attr($language) . '" ' . selected($chosen, $language, false) . '>' . esc_html($name) . '</option>';
        }
        echo '</select><p class="description">' . esc_html(I18N::t('language_help')) . '</p>';
    }

    public static function field_email() {
        $opts = get_option(self::OPT_KEY, []);
        $email = $opts['user_agent_email'] ?? '';
        echo '<input type="email" class="regular-text" name="' . esc_attr(self::OPT_KEY) . '[user_agent_email]" value="' . esc_attr($email) . '" placeholder="name@example.com">';
        if ($email) {
            echo '<p class="description">' . wp_kses_post(str_replace('{email}', '<strong>' . esc_html($email) . '</strong>', I18N::t('saved_email'))) . '</p>';
        } else {
            echo '<p class="description">' . esc_html(I18N::t('user_agent_help')) . '</p>';
        }
    }

    /**
     * @return array tab => label.
     */
    private static function tabs(): array {
        return [
            'general' => I18N::t('tab_general'),
            'weather' => I18N::t('weather_icons'),
            'details' => I18N::t('detail_icons'),
            'roles' => I18N::t('roles'),
            'info' => I18N::t('info'),
        ];
    }

    /**
     * @param string $tab  One of tabs().
     * @param array  $args More of the address.
     */
    public static function url(string $tab = 'general', array $args = []): string {
        return add_query_arg(['page' => self::PAGE, 'tab' => $tab] + $args, admin_url('admin.php'));
    }

    public static function render() {
        if (!current_user_can(Roles::ALL)) wp_die(esc_html(I18N::t('settings_forbidden')), '', ['response' => 403]);

        $tab = sanitize_key($_GET['tab'] ?? 'general');
        $tab = isset(self::tabs()[$tab]) ? $tab : 'general';

        echo '<div class="wrap yrwp-settings"><h1>' . esc_html(I18N::t('yr_weather')) . '</h1>';
        settings_errors();
        Icons::render_notice();
        echo '<nav class="nav-tab-wrapper">';
        foreach (self::tabs() as $key => $label) {
            echo '<a class="nav-tab' . ($key === $tab ? ' nav-tab-active" aria-current="page' : '') . '" href="' . esc_url(self::url($key)) . '">' . esc_html($label) . '</a>';
        }
        echo '</nav>';

        if ($tab === 'info') {
            Info::render();
        } elseif ($tab === 'roles') {
            Roles::render();
        } elseif ($tab === 'general') {
            echo '<form method="post" action="options.php" class="yrwp-settings__fields">';
            settings_fields('yrwp_general');
            do_settings_sections('yrwp_general');
            submit_button(I18N::t('save'));
            echo '</form>';
        } else {
            Icons::render($tab);
        }

        echo '</div>';
    }

    /** The list of widgets, a widget, the settings. */
    public static function is_own_screen($screen): bool {
        return $screen->id === 'toplevel_page_' . self::PAGE || $screen->post_type === CPT::POST_TYPE;
    }

    private static function script(string $name, array $needs) {
        wp_enqueue_script('yrwp-' . $name, YRWP_URL . 'assets/' . $name . '.js', $needs, yrwp_asset_version('assets/' . $name . '.js'), true);
    }

    private static function style(string $name, array $needs = []) {
        wp_enqueue_style('yrwp-' . $name, YRWP_URL . 'assets/style/' . $name . '.css', $needs, yrwp_asset_version('assets/style/' . $name . '.css'));
    }

    public static function assets() {
        $screen = get_current_screen();
        if (!$screen || !self::is_own_screen($screen)) return;

        self::style('admin');
        self::script('admin', ['jquery']);
        self::script('unsaved', ['jquery']);
        wp_localize_script('yrwp-admin', 'YRWP_ADMIN', [
            'copied' => I18N::t('shortcode_copied'),
            'confirmReset' => I18N::t('icon_reset_confirm'),
        ]);

        if ($screen->base === 'post') self::editor_assets();
    }

    private static function editor_assets() {
        self::style('editor', ['yrwp-admin']);
        self::style('editor-fields', ['yrwp-editor']);
        self::style('editor-preview', ['yrwp-editor']);
        self::script('editor', ['jquery']);
        self::script('preview', ['yrwp-editor']);
        wp_localize_script('yrwp-editor', 'YRWP_EDITOR', [
            'ajax' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('yrwp_admin'),
            // False when the user has switched syntax highlighting off: plain fields then.
            'css' => wp_enqueue_code_editor(['type' => 'text/css']),
            'html' => wp_enqueue_code_editor(['type' => 'text/html', 'codemirror' => ['lint' => false]]),
            'texts' => [
                'pick' => I18N::t('city_help'),
                'noCity' => I18N::t('no_city'),
                'geoUnsupported' => I18N::t('geo_unsupported'),
                'geoDenied' => I18N::t('geo_denied'),
            ],
        ]);
    }

    public static function ajax_city_search() {
        check_ajax_referer('yrwp_admin', 'nonce');
        if (!current_user_can(Roles::EDIT)) {
            wp_send_json_error(['message' => 'Forbidden'], 403);
        }

        $q = sanitize_text_field(wp_unslash($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) wp_send_json_success(['results' => []]);

        $url = add_query_arg([
            'name' => rawurlencode($q),
            'count' => 8,
            'language' => 'en',
            'format' => 'json'
        ], 'https://geocoding-api.open-meteo.com/v1/search');

        $resp = wp_remote_get($url, ['timeout' => 10]);
        if (is_wp_error($resp)) wp_send_json_error(['message' => 'Geocoding unavailable']);

        $data = json_decode(wp_remote_retrieve_body($resp), true);
        $results = [];

        foreach (($data['results'] ?? []) as $row) {
            $results[] = [
                'label' => trim(($row['name'] ?? '') . ', ' . ($row['admin1'] ?? '') . ', ' . ($row['country'] ?? '')),
                'lat' => $row['latitude'] ?? null,
                'lon' => $row['longitude'] ?? null,
                'timezone' => MET::normalize_timezone($row['timezone'] ?? ''),
            ];
        }

        wp_send_json_success(['results' => $results]);
    }
}
