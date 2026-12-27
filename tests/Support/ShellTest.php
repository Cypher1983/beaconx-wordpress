<?php

namespace WatchTowerX\BeaconXWP\Tests\Support;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Support\Shell;

class ShellTest extends TestCase
{
    public function test_it_returns_the_output(): void
    {
        $this->assertSame('beaconx', trim((string) Shell::run('echo beaconx')));
    }

    public function test_no_output_gives_null(): void
    {
        $this->assertNull(Shell::run('exit 0'));
    }
}
