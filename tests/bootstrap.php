<?php

require __DIR__ . '/../vendor/autoload.php';

// The plugin file refuses to run outside WordPress
define('ABSPATH', __DIR__ . '/');

// Stand-ins for the WordPress functions the classes call
$GLOBALS['beaconx_test_transients'] = [];

function get_transient(string $key)
{
    return $GLOBALS['beaconx_test_transients'][$key] ?? false;
}

function set_transient(string $key, $value, int $expiration = 0): bool
{
    $GLOBALS['beaconx_test_transients'][$key] = $value;

    return true;
}

// Loads the classes through the plugin's own autoloader, as on a real site
require __DIR__ . '/../beaconx-wordpress.php';
