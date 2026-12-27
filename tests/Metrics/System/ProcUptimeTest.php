<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\ProcUptime;

class ProcUptimeTest extends TestCase
{
    public function test_it_reads_whole_seconds(): void
    {
        $this->assertSame(350735, ProcUptime::seconds("350735.47 1398765.12\n"));
        $this->assertSame(42, ProcUptime::seconds('42 160'));
    }

    public function test_unusable_contents_give_null(): void
    {
        $this->assertNull(ProcUptime::seconds(''));
        $this->assertNull(ProcUptime::seconds("up 3 days\n"));
        $this->assertNull(ProcUptime::seconds("-5.00 10.00\n"));
    }
}
