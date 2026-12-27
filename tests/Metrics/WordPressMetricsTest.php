<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\WordPressMetrics;

class WordPressMetricsTest extends TestCase
{
    protected function tearDown(): void
    {
        $GLOBALS['beaconx_test_site_transients'] = [];
    }

    public function test_it_lists_plugins_and_themes_with_their_updates(): void
    {
        $GLOBALS['beaconx_test_site_transients'] = [
            'update_plugins' => (object) ['response' => [
                'akismet/akismet.php' => (object) ['new_version' => '5.4'],
                // Already installed: WordPress has not checked since
                'hello.php' => (object) ['new_version' => '1.7.2'],
            ]],
            'update_themes' => (object) ['response' => ['parent' => ['new_version' => '2.1']]],
        ];

        $wordpress = (new WordPressMetrics())->collect();

        $this->assertSame([
            ['slug' => 'akismet', 'name' => 'Akismet', 'version' => '5.3', 'active' => true, 'update' => '5.4'],
            ['slug' => 'hello', 'name' => 'Hello Dolly', 'version' => '1.7.2', 'active' => false, 'update' => null],
        ], $wordpress['plugins']);
        $this->assertSame([
            ['slug' => 'child', 'name' => 'Child', 'version' => '1.0', 'active' => true, 'update' => null],
            ['slug' => 'other', 'name' => 'Other', 'version' => '3.0', 'active' => false, 'update' => null],
            ['slug' => 'parent', 'name' => 'Parent', 'version' => '2.0', 'active' => true, 'update' => '2.1'],
        ], $wordpress['themes']);
    }

    public function test_a_site_that_never_checked_for_updates_has_none(): void
    {
        $wordpress = (new WordPressMetrics())->collect();

        $this->assertNull($wordpress['core_update']);
        $this->assertNull($wordpress['plugins'][0]['update']);
    }

    public function test_it_gives_the_newest_core_update(): void
    {
        $offers = (object) ['updates' => [
            (object) ['response' => 'upgrade', 'version' => '6.8.3'],
            (object) ['response' => 'autoupdate', 'version' => '6.8.2'],
        ]];

        $this->assertSame('6.8.3', WordPressMetrics::coreUpdate($offers, '6.8.1'));
        $this->assertNull(WordPressMetrics::coreUpdate($offers, '6.8.3'));
        $this->assertNull(WordPressMetrics::coreUpdate(false, '6.8.1'));
    }

    public function test_it_counts_events_well_past_their_time(): void
    {
        $event = ['schedule' => 'hourly', 'args' => []];

        $this->assertSame(3, WordPressMetrics::overdue([
            1000 => ['one' => ['a' => $event, 'b' => $event], 'two' => ['c' => $event]],
            // Within the ten minutes a quiet site may need
            9500 => ['three' => ['d' => $event]],
            20000 => ['four' => ['e' => $event]],
            'version' => 2,
        ], 10000));
    }
}
