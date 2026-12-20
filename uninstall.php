<?php
/**
 * Runs when the plugin is deleted under Plugins (not on deactivation or an
 * update): removes everything it stored, on every site of a network. Widgets
 * in the trash too, and one's own icons in the uploads folder.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) exit;

require_once __DIR__ . '/beacon/load.php';

// All in functions without names: nothing left in the global scope.
(static function () {
    /** Kept forecasts, time zones and the like, in the options or a network's table. */
    $delete_kept = static function (string $table, string $column): void {
        global $wpdb;

        foreach (['cache', 'timezone', 'retry', 'limit'] as $name) {
            foreach (['_transient_yrwp_', '_transient_timeout_yrwp_'] as $prefix) {
                $like = $wpdb->esc_like($prefix . $name . '_') . '%';
                $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE {$column} LIKE %s", $like)); // phpcs:ignore WordPress.DB -- one-off cleanup.
            }
        }
    };

    $delete_site = static function () use ($delete_kept): void {
        global $wpdb;

        $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'yrwp_widget')); // phpcs:ignore WordPress.DB -- one-off cleanup.
        foreach ($ids as $id) {
            wp_delete_post((int) $id, true);
        }
        foreach (['yrwp_options', 'yrwp_roles', 'yrwp_version', 'yrwp_updated_from'] as $option) {
            delete_option($option);
        }
        $delete_kept($wpdb->options, 'option_name');

        $uploads = wp_upload_dir(null, false);
        foreach (['yrwp-icons', 'yrwp-detail-icons'] as $name) {
            $folder = trailingslashit($uploads['basedir']) . $name;
            if (is_dir($folder)) {
                array_map('unlink', glob($folder . '/*.svg') ?: []);
                @rmdir($folder); // phpcs:ignore -- stays when someone put other files in it.
            }
        }

        // Tells the centre that the plugin is gone (beacon/README.md).
        Relevant_Beacon_Loader::uninstall('yr-weather-pro');
    };

    if (is_multisite()) {
        foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $site) {
            switch_to_blog($site);
            $delete_site();
            restore_current_blog();
        }
        $delete_kept($GLOBALS['wpdb']->sitemeta, 'meta_key');
    } else {
        $delete_site();
    }

    // Users are shared by a network's sites.
    delete_metadata('user', 0, 'yrwp_language', '', true);
    delete_metadata('user', 0, 'yrwp_seen_version', '', true);
    delete_site_option('yrwp_options');
    delete_site_option('external_updates-yr-weather-pro');
})();
