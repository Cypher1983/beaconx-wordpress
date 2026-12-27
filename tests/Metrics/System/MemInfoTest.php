<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\MemInfo;

class MemInfoTest extends TestCase
{
    public function test_memory_that_is_not_available_is_in_use(): void
    {
        $this->assertSame(25.0, MemInfo::usedPercent("MemTotal: 16000000 kB\nMemFree: 1000000 kB\nMemAvailable: 12000000 kB\nActive(anon): 2000000 kB\n"));
    }

    public function test_buffers_and_page_cache_are_available_on_old_kernels(): void
    {
        $this->assertSame(50.0, MemInfo::usedPercent("MemTotal: 8000000 kB\nMemFree: 1000000 kB\nBuffers: 500000 kB\nCached: 2500000 kB\n"));
    }

    public function test_it_reads_the_total_in_mb(): void
    {
        $this->assertSame(15936, MemInfo::totalMb("MemTotal:       16318412 kB\n"));
        $this->assertNull(MemInfo::totalMb("MemFree: 1234567 kB\n"));
    }

    /**
     * @dataProvider unusable
     */
    public function test_unusable_contents_give_null(string $contents): void
    {
        $this->assertNull(MemInfo::usedPercent($contents));
    }

    public static function unusable(): array
    {
        return [
            'empty' => [''],
            'no total' => ["MemFree: 1000 kB\nMemAvailable: 2000 kB\n"],
            'zero total' => ["MemTotal: 0 kB\nMemAvailable: 0 kB\n"],
            'nothing available' => ["MemTotal: 8000000 kB\nMemFree: 1000000 kB\n"],
        ];
    }
}
