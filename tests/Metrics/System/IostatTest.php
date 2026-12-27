<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\Iostat;

class IostatTest extends TestCase
{
    public function test_it_reads_whole_disks_only(): void
    {
        $output = "Linux 5.15.0 (web01)\n\nDevice r/s rkB/s w/s wkB/s\n"
            . "loop0 0.01 0.05 0.00 0.00\nsda 1.50 40.00 3.25 80.00\nsda1 1.50 40.00 3.25 80.00\n"
            . "nvme0n1 12.75 500.00 8.40 300.00\nnvme0n1p1 1.00 1.00 1.00 1.00\nmd0 1.00 1.00 1.00 1.00\ndm-0 1.50 40.00 4.25 80.00\n";

        $this->assertSame([
            'sda' => ['reads' => 1.5, 'writes' => 3.25],
            'nvme0n1' => ['reads' => 12.75, 'writes' => 8.4],
        ], Iostat::devices($output));
    }

    public function test_it_finds_the_columns_of_older_sysstat_versions(): void
    {
        $output = "Device:         rrqm/s   wrqm/s     r/s     w/s    rkB/s\nvda               0.01     0.52    0.60    2.10    20.00\n";

        $this->assertSame(['vda' => ['reads' => 0.6, 'writes' => 2.1]], Iostat::devices($output));
    }

    public function test_unusable_output_gives_no_devices(): void
    {
        $this->assertSame([], Iostat::devices(''));
        $this->assertSame([], Iostat::devices("sda 1.00 2.00\n"));
        $this->assertSame([], Iostat::devices("Device rkB/s wkB/s\nsda 1.00 2.00\n"));
        $this->assertSame([], Iostat::devices("Device r/s w/s\nsda 1.00\n"));
    }
}
