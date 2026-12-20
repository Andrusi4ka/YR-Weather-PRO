# Tests

PHPUnit tests with the WordPress test suite ([wp-phpunit](https://github.com/wp-phpunit/wp-phpunit)): the settings and their cleaning, the forecast's days and how seldom MET is asked, every template, the REST routes and their limit, roles, "What's new", own SVG icons, the three languages, deleting the plugin, and the size of files and functions. No test uses the network.

GitHub Actions runs them on every push to `main` and pull request (`.github/workflows/tests.yml`: PHP 7.4 with WordPress 6.0 and 7.2, PHP 8.3 with WordPress 7.2), and before every release: a tag whose tests fail gets no release.

## Running them locally

Needs PHP 7.4+ with `mysqli`, Composer, WP-CLI and a MySQL database **for the tests only** (they drop and recreate its tables).

```
composer install
wp core download --version=7.2 --path=/tmp/wordpress --skip-content
WP_CORE_DIR=/tmp/wordpress WP_TESTS_DB_HOST=localhost tests/vendor/bin/phpunit
```

`tests/wp-tests-config.php` reads `WP_CORE_DIR`, `WP_TESTS_DB_NAME` (`yrwp_tests`), `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` and `WP_TESTS_DB_HOST`.

`tests/data` has two templates as version 9.2.0 had them: copies in themes must keep working.
