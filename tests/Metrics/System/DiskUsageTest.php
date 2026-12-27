<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\DiskUsage;

class DiskUsageTest extends TestCase
{
    public function test_it_measures_the_disk_holding_a_path(): void
    {
        $percent = DiskUsage::percent(sys_get_temp_dir());

        $this->assertGreaterThan(0, $percent);
        $this->assertLessThanOrEqual(100, $percent);
        $this->assertGreaterThan(0, DiskUsage::totalGb(sys_get_temp_dir()));
    }

    public function test_a_missing_path_gives_null(): void
    {
        $path = sys_get_temp_dir() . '/beaconx-missing-' . uniqid();

        $this->assertNull(DiskUsage::percent($path));
        $this->assertNull(DiskUsage::totalGb($path));
    }

    public function test_a_disk_without_free_space_is_full(): void
    {
        $this->assertSame(100.0, DiskUsage::usedPercent(0.0, 1000.0));
        $this->assertSame(25.0, DiskUsage::usedPercent(750.0, 1000.0));
    }

    public function test_a_disk_that_cannot_be_read_gives_null(): void
    {
        $this->assertNull(DiskUsage::usedPercent(null, 1000.0));
        $this->assertNull(DiskUsage::usedPercent(0.0, null));
        $this->assertNull(DiskUsage::usedPercent(0.0, 0.0));
    }
}
