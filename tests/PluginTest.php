<?php

namespace WatchTowerX\BeaconXWP\Tests;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Config;

class PluginTest extends TestCase
{
    public function test_the_version_constant_matches_the_plugin_header(): void
    {
        $plugin = file_get_contents(__DIR__ . '/../beaconx-wordpress.php');

        $this->assertSame(1, preg_match('/^ \* Version:\s+(\S+)$/m', $plugin, $match));
        $this->assertSame($match[1], BEACONX_WP_VERSION);
    }

    /**
     * Without it, WordPress would offer a wordpress.org plugin of the same
     * name as an update to this one.
     */
    public function test_updates_never_come_from_wordpress_org(): void
    {
        $plugin = file_get_contents(__DIR__ . '/../beaconx-wordpress.php');

        $this->assertMatchesRegularExpression('/^ \* Update URI:\s+https:\/\/github\.com\//m', $plugin);
    }

    public function test_the_autoloader_loads_plugin_classes(): void
    {
        $this->assertTrue(class_exists(Config::class));
    }

    public function test_the_autoloader_ignores_missing_and_foreign_classes(): void
    {
        $this->assertFalse(class_exists('WatchTowerX\BeaconXWP\Missing'));
        // The Laravel package's namespace starts the same way
        $this->assertFalse(class_exists('WatchTowerX\BeaconX\Config'));
    }
}
