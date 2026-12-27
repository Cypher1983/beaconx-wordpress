<?php

namespace WatchTowerX\BeaconXWP\Tests;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Scheduler;

class SchedulerTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['beaconx_test_events'] = [];
    }

    public function test_it_schedules_nothing_unless_enabled(): void
    {
        Scheduler::sync();

        $this->assertSame([], $GLOBALS['beaconx_test_events']);
    }

    public function test_it_unschedules_once_disabled(): void
    {
        $GLOBALS['beaconx_test_events'] = [Scheduler::HOOK => 1000];

        Scheduler::sync();

        $this->assertSame([], $GLOBALS['beaconx_test_events']);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function test_it_schedules_once_when_enabled(): void
    {
        define('WATCHTOWER_WP_CRON', true);

        Scheduler::sync();
        $first = $GLOBALS['beaconx_test_events'];
        Scheduler::sync();

        $this->assertArrayHasKey(Scheduler::HOOK, $first);
        $this->assertSame($first, $GLOBALS['beaconx_test_events']);
    }

    public function test_it_keeps_the_other_intervals(): void
    {
        $schedules = Scheduler::addInterval(['hourly' => ['interval' => 3600]]);

        $this->assertSame(3600, $schedules['hourly']['interval']);
        $this->assertCount(2, $schedules);
    }
}
