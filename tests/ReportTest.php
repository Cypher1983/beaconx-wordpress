<?php

namespace WatchTowerX\BeaconXWP\Tests;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Config;
use WatchTowerX\BeaconXWP\Report;

/**
 * Pins what the WatchTowerX hub requires of a report (the rules in its
 * BeaconController). Add keys freely; never rename, remove or retype one.
 */
class ReportTest extends TestCase
{
    /** @var array */
    private static $report;

    public static function setUpBeforeClass(): void
    {
        // As the hub reads it: decoded from JSON
        self::$report = json_decode((string) json_encode((new Report(new Config([])))->collect()), true);
    }

    public function test_it_has_every_section(): void
    {
        $this->assertSame(
            ['identity', 'meta', 'system', 'database', 'cache', 'security', 'logs', 'runtime', 'wordpress'],
            array_keys(self::$report)
        );
        $this->assertSame("Tom & Jerry's", self::$report['identity']);
    }

    public function test_the_system_section_passes_the_hubs_validation(): void
    {
        $system = self::$report['system'];

        foreach (['ram', 'disk', 'cpu'] as $key) {
            if ($system[$key] !== null) {
                $this->assertIsNumeric($system[$key]);
                $this->assertGreaterThanOrEqual(0, $system[$key]);
                $this->assertLessThanOrEqual(100, $system[$key]);
            }
        }
        $this->assertIsInt($system['network']['rx']);
        $this->assertIsInt($system['network']['tx']);
        $this->assertIsNumeric($system['disk_io']['reads']);
        $this->assertIsNumeric($system['disk_io']['writes']);
    }

    public function test_the_other_sections_have_the_types_the_hub_accepts(): void
    {
        foreach (['database', 'cache', 'security', 'logs', 'runtime', 'wordpress'] as $section) {
            $this->assertIsArray(self::$report[$section]);
        }
        $this->assertContains(self::$report['database']['driver'], ['mysql', 'mariadb']);
        $this->assertIsBool(self::$report['security']['debug_mode']);
        $this->assertIsBool(self::$report['security']['maintenance_mode']);
        $this->assertSame(PHP_VERSION, self::$report['runtime']['php']);
    }

    public function test_an_unreachable_database_does_not_stop_the_report(): void
    {
        $this->assertSame('unhealthy', self::$report['database']['status']);
    }

    public function test_the_plugin_version_is_not_reported_as_beaconxs(): void
    {
        $this->assertNull(self::$report['meta']['beaconx_version']);
        $this->assertSame(BEACONX_WP_VERSION, self::$report['wordpress']['plugin_version']);
        $this->assertSame('6.8.1', self::$report['wordpress']['version']);
        $this->assertSame('staging', self::$report['meta']['environment']);
    }

    public function test_what_wordpress_lacks_is_left_out(): void
    {
        foreach (['workload', 'composer', 'sessions', 'performance'] as $section) {
            $this->assertArrayNotHasKey($section, self::$report);
        }
    }
}
