<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\WindowsCim;

class WindowsCimTest extends TestCase
{
    public function test_it_reads_the_powershell_output(): void
    {
        $this->assertSame(
            ['ram' => 75.0, 'cpu' => 12.5, 'uptime' => 224379, 'ram_total_mb' => 31250],
            WindowsCim::parse('{"total_kb":32000000,"free_kb":8000000,"cpu":12.5,"uptime":224379}' . "\r\n")
        );
    }

    public function test_a_missing_value_is_null(): void
    {
        $this->assertNull(WindowsCim::parse('{"total_kb":32000000,"free_kb":8000000,"cpu":null,"uptime":60}')['cpu']);
    }

    public function test_unusable_output_gives_null(): void
    {
        $this->assertNull(WindowsCim::parse(''));
        $this->assertNull(WindowsCim::parse("Get-CimInstance : Access denied\r\n"));
        $this->assertNull(WindowsCim::parse('{"total_kb":0,"free_kb":0,"cpu":null,"uptime":-1}'));
    }
}
