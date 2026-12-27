<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\SecurityMetrics;

class SecurityMetricsTest extends TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/beaconx-security-' . uniqid();
        mkdir("{$this->dir}/public", 0777, true);
    }

    protected function tearDown(): void
    {
        @unlink("{$this->dir}/file");
        @unlink("{$this->dir}/wp-config.php");
        @unlink("{$this->dir}/public/wp-config.php");
        rmdir("{$this->dir}/public");
        rmdir($this->dir);
    }

    public function test_debug_mode_counts_only_when_visitors_see_errors(): void
    {
        $this->assertTrue(SecurityMetrics::showsErrors(true, true, ''));
        $this->assertFalse(SecurityMetrics::showsErrors(true, false, '1'));
        $this->assertFalse(SecurityMetrics::showsErrors(false, true, '1'));
        // null leaves it to php.ini
        $this->assertTrue(SecurityMetrics::showsErrors(true, null, '1'));
        $this->assertFalse(SecurityMetrics::showsErrors(true, null, '0'));
    }

    public function test_maintenance_mode_ends_after_ten_minutes(): void
    {
        $file = "{$this->dir}/file";
        $this->assertFalse(SecurityMetrics::inMaintenance($file, 1000));

        file_put_contents($file, '<?php $upgrading = 1000; ?>');
        $this->assertTrue(SecurityMetrics::inMaintenance($file, 1599));
        $this->assertFalse(SecurityMetrics::inMaintenance($file, 1600));

        file_put_contents($file, '<?php $upgrading = time();');
        $this->assertTrue(SecurityMetrics::inMaintenance($file, 99999));
    }

    public function test_it_finds_wp_config_above_wordpress(): void
    {
        $root = "{$this->dir}/public/";
        $this->assertSame("{$root}wp-config.php", SecurityMetrics::configFile($root));

        touch("{$this->dir}/wp-config.php");
        $this->assertSame("{$this->dir}/wp-config.php", SecurityMetrics::configFile($root));

        touch("{$root}wp-config.php");
        $this->assertSame("{$root}wp-config.php", SecurityMetrics::configFile($root));
    }

    public function test_it_reports_permissions(): void
    {
        touch("{$this->dir}/file");

        $this->assertSame([
            'there' => ['exists' => true, 'writable' => true, 'readable' => true],
            'missing' => ['exists' => false],
        ], SecurityMetrics::permissions(['there' => "{$this->dir}/file", 'missing' => "{$this->dir}/none"]));
    }
}
