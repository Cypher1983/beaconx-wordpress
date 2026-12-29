<?php
/**
 * Plugin Name:       BeaconX for WordPress
 * Plugin URI:        https://github.com/Cypher1983/beaconx-wordpress
 * Description:       Reports the health of this site and its server to a WatchTowerX hub.
 * Version:           0.1.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Update URI:        https://github.com/Cypher1983/beaconx-wordpress
 * Author:            Jaco Ferreira
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 */

defined('ABSPATH') || exit;

// Keep in step with the Version header above
define('BEACONX_WP_VERSION', '0.1.0');

require_once __DIR__ . '/src/Autoloader.php';

WatchTowerX\BeaconXWP\Autoloader::register();
WatchTowerX\BeaconXWP\Scheduler::register(__FILE__);

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('beacon', WatchTowerX\BeaconXWP\Commands\BeaconCommand::class);
}
