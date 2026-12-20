<?php
/**
 * Deleting the plugin leaves nothing of it behind, and all else alone.
 */

class Test_YRWP_Uninstall extends YRWP_TestCase
{
    public function test_nothing_is_left()
    {
        global $wpdb;

        foreach (['publish', 'draft', 'trash'] as $status) {
            $this->widget($this->settings(), $status);
        }
        $post = self::factory()->post->create();
        foreach (['yrwp_options', 'yrwp_roles', 'yrwp_version', 'yrwp_updated_from', 'not_ours'] as $option) {
            update_option($option, 'x');
        }
        foreach (['yrwp_cache_a', 'yrwp_timezone_a', 'yrwp_retry_a', 'yrwp_limit_a'] as $transient) {
            set_transient($transient, 1, 60);
        }
        $user = self::factory()->user->create();
        update_user_meta($user, 'yrwp_seen_version', '1');
        $uploads = wp_upload_dir(null, false)['basedir'];
        foreach (['yrwp-icons', 'yrwp-detail-icons'] as $folder) {
            wp_mkdir_p("$uploads/$folder");
            file_put_contents("$uploads/$folder/fog.svg", '<svg/>');
        }

        if (!defined('WP_UNINSTALL_PLUGIN')) {
            define('WP_UNINSTALL_PLUGIN', 'yr-weather-pro/yr-weather-pro.php');
        }
        include YRWP_PATH . 'uninstall.php';

        $this->assertSame('0', $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'yrwp_widget'"));
        $this->assertSame('0', $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '%yrwp%'"));
        $this->assertSame('0', $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key LIKE 'yrwp%'"));
        $this->assertDirectoryDoesNotExist("$uploads/yrwp-icons");
        $this->assertDirectoryDoesNotExist("$uploads/yrwp-detail-icons");
        $this->assertNotNull(get_post($post));
        $this->assertSame('x', get_option('not_ours'));
    }
}
