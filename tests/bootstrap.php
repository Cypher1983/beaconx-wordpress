<?php

require __DIR__ . '/../vendor/autoload.php';

// The plugin file refuses to run outside WordPress
define('ABSPATH', __DIR__ . '/');

// Loads the classes through the plugin's own autoloader, as on a real site
require __DIR__ . '/../beaconx-wordpress.php';
