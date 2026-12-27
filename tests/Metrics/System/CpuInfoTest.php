<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\CpuInfo;

class CpuInfoTest extends TestCase
{
    public function test_it_counts_the_logical_cpus(): void
    {
        $this->assertSame(2, CpuInfo::cores("processor\t: 0\nvendor_id\t: GenuineIntel\n\nprocessor\t: 1\nvendor_id\t: GenuineIntel\n"));
    }

    public function test_contents_that_list_no_cpu_give_null(): void
    {
        $this->assertNull(CpuInfo::cores("model name\t: Some CPU\n"));
        $this->assertNull(CpuInfo::cores(''));
    }
}
