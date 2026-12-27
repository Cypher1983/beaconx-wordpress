<?php

namespace WatchTowerX\BeaconXWP\Tests\Support;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Support\Transients;

class TransientsTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['beaconx_test_transients'] = [];
    }

    public function test_a_value_is_kept(): void
    {
        $calls = 0;
        $read = function () use (&$calls) {
            return ++$calls;
        };

        $this->assertSame(1, Transients::remember('metric', 60, $read));
        $this->assertSame(1, Transients::remember('metric', 60, $read));
    }

    public function test_a_failure_is_tried_again(): void
    {
        $this->assertNull(Transients::remember('metric', 60, function () {
            return null;
        }));
        $this->assertSame(0, Transients::remember('metric', 60, function () {
            return 0;
        }));
    }

    public function test_a_counter_gives_its_growth_since_the_last_reading(): void
    {
        $this->assertNull(Transients::sinceLast('deadlocks', 10));
        $this->assertSame(5, Transients::sinceLast('deadlocks', 15));
        $this->assertSame(0, Transients::sinceLast('deadlocks', 15));
        // The server restarted
        $this->assertSame(2, Transients::sinceLast('deadlocks', 2));
    }

    public function test_an_unreadable_counter_keeps_the_previous_reading(): void
    {
        Transients::sinceLast('deadlocks', 10);

        $this->assertNull(Transients::sinceLast('deadlocks', null));
        $this->assertSame(1, Transients::sinceLast('deadlocks', 11));
    }
}
