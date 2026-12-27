<?php

// Stand-ins for the WordPress functions and constants the classes use

define('ABSPATH', __DIR__ . '/');
define('WP_CONTENT_DIR', __DIR__ . '/wp-content');
define('DB_HOST', '127.0.0.1:1');
define('DB_USER', 'nobody');
define('DB_PASSWORD', '');
define('DB_NAME', 'none');

$GLOBALS['beaconx_test_transients'] = [];
$GLOBALS['beaconx_test_options'] = ['blogname' => 'Tom &amp; Jerry&#039;s'];

function get_transient(string $key)
{
    return $GLOBALS['beaconx_test_transients'][$key] ?? false;
}

function set_transient(string $key, $value, int $expiration = 0): bool
{
    $GLOBALS['beaconx_test_transients'][$key] = $value;

    return true;
}

function get_option(string $name, $default = false)
{
    return $GLOBALS['beaconx_test_options'][$name] ?? $default;
}

function get_bloginfo(string $show = ''): string
{
    return $show === 'version' ? '6.8.1' : '';
}

function home_url(): string
{
    return 'http://site.test';
}

function wp_get_environment_type(): string
{
    return 'staging';
}

function wp_get_upload_dir(): array
{
    return ['basedir' => WP_CONTENT_DIR . '/uploads'];
}

function wp_using_ext_object_cache(): bool
{
    return false;
}
