<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * What each role may do with the widgets, as in Relevant Slider: checkboxes in
 * YR Weather → Settings → Roles. Roles that manage the site (Administrators)
 * always may do all of it, and only they open the settings.
 *
 * The rights are the plugin's own capabilities, given at run time
 * (user_has_cap) from the option, never written into the roles: deleting the
 * plugin leaves the roles as they were.
 */
class Roles
{
    const OPTION = 'yrwp_roles';

    /** Who manages the site. */
    const ALL = 'manage_options';

    const EDIT = 'yrwp_edit_widgets';
    const CREATE = 'yrwp_create_widgets';
    const DELETE = 'yrwp_delete_widgets';

    /** Boxes of the table => the capability each gives. The others need "edit". */
    const ACTIONS = [
        'edit' => self::EDIT,
        'create' => self::CREATE,
        'delete' => self::DELETE,
    ];

    /** @var array|null rights(), once worked out: asked for on every check of a capability. */
    private static $rights = null;

    public static function init(): void
    {
        add_filter('user_has_cap', [__CLASS__, 'grant'], 10, 4);
        add_action('admin_init', [__CLASS__, 'register']);
        foreach (['add_option_', 'update_option_', 'delete_option_'] as $hook) {
            add_action($hook . self::OPTION, [__CLASS__, 'forget']);
        }
    }

    public static function register(): void
    {
        register_setting(self::OPTION, self::OPTION, [
            'type' => 'array',
            'sanitize_callback' => [__CLASS__, 'sanitize'],
            'default' => [],
        ]);
    }

    /** The post type's capabilities: WordPress maps editing one widget and the like to them. */
    public static function post_type_capabilities(): array
    {
        return array_fill_keys(['edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'read_private_posts'], self::EDIT)
            + array_fill_keys(['create_posts', 'publish_posts'], self::CREATE)
            + array_fill_keys(['delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts'], self::DELETE);
    }

    public static function forget(): void
    {
        self::$rights = null;
    }

    /** @return array role => [action => true]. */
    private static function rights(): array
    {
        if (self::$rights === null) {
            self::$rights = self::sanitize(get_option(self::OPTION, []));
        }

        return self::$rights;
    }

    private static function is_full(string $role): bool
    {
        $object = get_role($role);

        return $object && $object->has_cap(self::ALL);
    }

    /**
     * What is kept: the site's roles that do not manage it, known actions;
     * nothing without "edit".
     *
     * @param mixed $value Posted or saved.
     */
    public static function sanitize($value): array
    {
        $clean = [];
        foreach (is_array($value) ? $value : [] as $role => $actions) {
            if (!get_role((string) $role) || self::is_full((string) $role) || !is_array($actions) || empty($actions['edit'])) {
                continue;
            }
            foreach (array_keys(self::ACTIONS) as $action) {
                if (!empty($actions[$action])) {
                    $clean[$role][$action] = true;
                }
            }
        }

        return $clean;
    }

    /**
     * user_has_cap: the plugin's capabilities, from the user's roles.
     *
     * @param array    $allcaps The user's capabilities.
     * @param array    $caps    Asked for.
     * @param array    $args    The check.
     * @param \WP_User $user    The user.
     */
    public static function grant($allcaps, $caps, $args, $user)
    {
        if (!empty($allcaps[self::ALL])) {
            return array_fill_keys(self::ACTIONS, true) + $allcaps;
        }

        foreach ((array) ($user->roles ?? []) as $role) {
            foreach (array_keys(self::rights()[$role] ?? []) as $action) {
                $allcaps[self::ACTIONS[$action]] = true;
            }
        }

        return $allcaps;
    }

    /** The Roles tab. */
    public static function render(): void
    {
        $texts = ['edit' => I18N::t('role_edit'), 'create' => I18N::t('role_create'), 'delete' => I18N::t('role_delete')];

        echo '<form method="post" action="options.php" class="yrwp-settings__fields">';
        settings_fields(self::OPTION);
        echo '<p class="yrwp-icons-intro">' . esc_html(I18N::t('roles_help')) . '</p>';
        echo '<table class="widefat striped yrwp-roles"><thead><tr><th scope="col">' . esc_html(I18N::t('role')) . '</th>';
        foreach ($texts as $action => $text) {
            echo '<th scope="col" class="yrwp-roles__action" title="' . esc_attr(I18N::t('role_' . $action . '_help')) . '">' . esc_html($text) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach (wp_roles()->get_names() as $role => $name) {
            self::render_row((string) $role, translate_user_role($name), $texts);
        }
        echo '</tbody></table>';
        submit_button(I18N::t('save'));
        echo '</form>';
    }

    private static function render_row(string $role, string $name, array $texts): void
    {
        $is_full = self::is_full($role);
        echo '<tr><th scope="row">' . esc_html($name) . ($is_full ? '<span class="yrwp-roles__always">' . esc_html(I18N::t('role_always')) . '</span>' : '') . '</th>';
        foreach ($texts as $action => $text) {
            printf(
                '<td class="yrwp-roles__action"><input type="checkbox" data-action="%1$s" aria-label="%2$s" name="%3$s" value="1" %4$s %5$s></td>',
                esc_attr($action),
                esc_attr($text . ': ' . $name),
                esc_attr(self::OPTION . '[' . $role . '][' . $action . ']'),
                checked($is_full || !empty(self::rights()[$role][$action]), true, false),
                disabled($is_full, true, false)
            );
        }
        echo '</tr>';
    }
}
