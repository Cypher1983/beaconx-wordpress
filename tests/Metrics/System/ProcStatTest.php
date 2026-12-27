<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\ProcStat;

class ProcStatTest extends TestCase
{
    private const BEFORE = "cpu  100 0 50 800 50 0 0 0 0 0\ncpu0 50 0 25 400 25 0 0 0 0 0\n";

    public function test_it_measures_the_busy_share_between_two_snapshots(): void
    {
        // 200 ticks passed, 120 of them idle or waiting for I/O
        $this->assertSame(40.0, ProcStat::busyPercent(self::BEFORE, "cpu  160 0 70 900 70 0 0 0 0 0\n"));
    }

    public function test_guest_time_is_not_counted_twice(): void
    {
        $this->assertSame(40.0, ProcStat::busyPercent(self::BEFORE, "cpu  160 0 70 900 70 0 0 0 55 5\n"));
    }

    public function test_unusable_snapshots_give_null(): void
    {
        $this->assertNull(ProcStat::busyPercent(self::BEFORE, self::BEFORE));
        $this->assertNull(ProcStat::busyPercent('', self::BEFORE));
        $this->assertNull(ProcStat::busyPercent(self::BEFORE, "intr 1\n"));
    }
}
