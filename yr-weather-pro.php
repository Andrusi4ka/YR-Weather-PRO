<?php
/*
Plugin Name:       YR Weather Pro
Plugin URI:        https://github.com/Andrusi4ka/YR-Weather-PRO
Description:       Weather widgets powered by api.met.no (yr.no). Multiple instances, shortcode, geolocation, admin tabs, custom CSS.
Version:           9.3.0
Requires at least: 6.0
Requires PHP:      7.4
Author:            Relevant AS
Author URI:        https://relevant.no/
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html
Update URI:        https://github.com/Andrusi4ka/YR-Weather-PRO
*/

// "Update URI": updates come from this plugin's GitHub releases
// (yrwp_updates()), never from a wordpress.org plugin of the same folder name.

if (!defined('ABSPATH')) exit;

define('YRWP_VERSION', '9.3.0');
define('YRWP_REPOSITORY', 'https://github.com/Andrusi4ka/YR-Weather-PRO/');
define('YRWP_FILE', __FILE__);
define('YRWP_PATH', plugin_dir_path(__FILE__));
define('YRWP_URL', plugin_dir_url(__FILE__));

// Reports to Relevant (beacon/README.md): never on the site's own pages.
require_once YRWP_PATH . 'beacon/load.php';
Relevant_Beacon_Loader::plugin('yr-weather-pro', __FILE__, 'YR Weather Pro', 'yrwp_edit_widgets', 'Andrusi4ka/YR-Weather-PRO');

require_once YRWP_PATH . 'includes/class-yrwp-plugin.php';

/**
 * Version of an asset in its address. In a git working copy it follows the
 * file's changes: the version itself changes only with a release.
 */
function yrwp_asset_version($file) {
    return yrwp_is_working_copy() ? YRWP_VERSION . '.' . filemtime(YRWP_PATH . $file) : YRWP_VERSION;
}

function yrwp_boot() {
    \YRWP\Plugin::instance();
}
add_action('plugins_loaded', 'yrwp_boot');

/**
 * Whether this copy is a git working copy (a ".git" folder in it): an update replaces
 * the whole folder and would wipe the work in progress, so such a copy is never offered updates.
 */
function yrwp_is_working_copy() {
    return (bool) apply_filters('yrwp_is_working_copy', file_exists(YRWP_PATH . '.git'));
}

/**
 * Updates from the GitHub releases, shown under Plugins like any other update.
 * The site reads the release's update.json (.github/update-json.php), a plain file: GitHub's
 * API allows 60 requests an hour from one server, too few for many sites with many plugins
 * on it ("HTTP status code: 403"). Not for a git working copy.
 */
function yrwp_updates() {
    $library = YRWP_PATH . 'vendor/plugin-update-checker/plugin-update-checker.php';
    // Only where WordPress looks for updates: the admin and its cron.
    if ((!is_admin() && !wp_doing_cron()) || !file_exists($library) || yrwp_is_working_copy()) {
        return;
    }
    require_once $library;

    $checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(YRWP_REPOSITORY . 'releases/latest/download/update.json', YRWP_FILE, 'yr-weather-pro');
    // A file takes no questions: nothing about the site (its versions, its language) goes with the request.
    $checker->addQueryArgFilter('__return_empty_array');
}
add_action('plugins_loaded', 'yrwp_updates');
