<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\LogMetrics;

class LogMetricsTest extends TestCase
{
    public function test_it_reports_the_size_of_existing_logs(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'beaconx');
        file_put_contents($file, 'twelve bytes');

        try {
            $this->assertSame([basename($file) => 12], (new LogMetrics([$file, "{$file}.missing"]))->collect());
        } finally {
            unlink($file);
        }
    }
}
