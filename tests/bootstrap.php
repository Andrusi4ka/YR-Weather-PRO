<?php
/**
 * PHPUnit bootstrap: the WordPress test suite (wp-phpunit, installed by
 * Composer) with this plugin loaded as a must-use plugin.
 */

$yrwp_root = dirname( __DIR__ );
$yrwp_deps = $yrwp_root . '/tests/vendor';

if ( ! file_exists( $yrwp_deps . '/autoload.php' ) ) {
	fwrite( STDERR, "Run `composer install` first (see tests/README.md).\n" );
	exit( 1 );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $yrwp_deps . '/yoast/phpunit-polyfills' );
putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );

$yrwp_tests_dir = $yrwp_deps . '/wp-phpunit/wp-phpunit';
require_once $yrwp_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	function () use ( $yrwp_root ) {
		require $yrwp_root . '/yr-weather-pro.php';
	}
);

require $yrwp_tests_dir . '/includes/bootstrap.php';
require __DIR__ . '/class-yrwp-testcase.php';
