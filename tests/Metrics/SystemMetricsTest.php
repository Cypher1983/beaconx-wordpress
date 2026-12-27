<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\SystemMetrics;

class SystemMetricsTest extends TestCase
{
    public function test_it_reports_the_keys_the_hub_expects(): void
    {
        $system = (new SystemMetrics(sys_get_temp_dir()))->collect();

        $this->assertSame(
            ['disk', 'ram', 'cpu', 'network', 'disk_io', 'uptime', 'load_avg', 'cpu_cores', 'ram_total_mb', 'disk_total_gb', 'updates'],
            array_keys($system)
        );
        $this->assertSame(['rx', 'tx', 'interfaces'], array_keys($system['network']));
        $this->assertSame(['reads', 'writes', 'devices'], array_keys($system['disk_io']));
        $this->assertSame(['1m', '5m', '15m'], array_keys($system['load_avg']));
        $this->assertSame(['reboot_required', 'pending', 'security', 'checked_at'], array_keys($system['updates']));
        $this->assertIsFloat($system['disk']);

        if (PHP_OS_FAMILY === 'Linux') {
            $this->assertIsFloat($system['ram']);
            $this->assertIsFloat($system['cpu']);
            $this->assertGreaterThan(0, $system['uptime']);
            $this->assertGreaterThan(0, $system['cpu_cores']);
            $this->assertGreaterThan(0, $system['ram_total_mb']);
        }
    }

    public function test_a_disk_that_cannot_be_read_is_null_not_zero(): void
    {
        $system = (new SystemMetrics(sys_get_temp_dir() . '/beaconx-missing-' . uniqid()))->collect();

        $this->assertNull($system['disk']);
        $this->assertNull($system['disk_total_gb']);
    }
}
