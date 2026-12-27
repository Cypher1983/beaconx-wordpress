<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\ProcNetDev;

class ProcNetDevTest extends TestCase
{
    public function test_it_reads_real_interfaces_only(): void
    {
        $contents = "Inter-|   Receive            |  Transmit\n face |bytes    packets errs |bytes    packets\n"
            . "    lo: 500 1 0 0 0 0 0 0 500 1 0 0 0 0 0 0\n"
            . "  ens3: 1200 1 0 0 0 0 0 0 340 1 0 0 0 0 0 0\n"
            // A large counter runs into the colon
            . "  eno1:12345678901 1 0 0 0 0 0 0 2222 1 0 0 0 0 0 0\n"
            . "docker0: 70 1 0 0 0 0 0 0 80 1 0 0 0 0 0 0\n"
            . "veth1a2b: 60 1 0 0 0 0 0 0 50 1 0 0 0 0 0 0\n";

        $this->assertSame([
            'ens3' => ['rx' => 1200, 'tx' => 340],
            'eno1' => ['rx' => 12345678901, 'tx' => 2222],
        ], ProcNetDev::interfaces($contents));
    }

    public function test_stacked_interfaces_are_counted_once(): void
    {
        $contents = "eth0: 1000 1 0 0 0 0 0 0 100 1 0 0 0 0 0 0\n"
            . "bond0: 1000 1 0 0 0 0 0 0 100 1 0 0 0 0 0 0\n"
            . "bond0.100: 500 1 0 0 0 0 0 0 50 1 0 0 0 0 0 0\n";

        $this->assertSame(
            ['eth0' => ['rx' => 1000, 'tx' => 100]],
            ProcNetDev::interfaces($contents, ['bond0' => ['eth0'], 'bond0.100' => ['bond0']])
        );
    }

    public function test_it_finds_the_interfaces_each_one_sits_on(): void
    {
        $root = sys_get_temp_dir() . '/beaconx-net-' . uniqid();
        mkdir("{$root}/bond0/lower_eth0", 0777, true);

        try {
            $this->assertSame(['bond0' => ['eth0']], ProcNetDev::lowerDevices($root));
            $this->assertSame([], ProcNetDev::lowerDevices("{$root}/missing"));
        } finally {
            rmdir("{$root}/bond0/lower_eth0");
            rmdir("{$root}/bond0");
            rmdir($root);
        }
    }

    public function test_unusable_lines_are_ignored(): void
    {
        $this->assertSame([], ProcNetDev::interfaces(''));
        $this->assertSame([], ProcNetDev::interfaces("eth0: 1 2 3\n"));
    }
}
