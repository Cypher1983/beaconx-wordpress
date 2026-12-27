<?php

namespace WatchTowerX\BeaconXWP\Metrics;

use WatchTowerX\BeaconXWP\Metrics\System\OsRelease;

/**
 * The report's `runtime` key: PHP and the operating system.
 */
class RuntimeMetrics
{
    public function collect(): array
    {
        return [
            'php' => PHP_VERSION,
            // Part of BeaconX's report; the WordPress version is under `wordpress`
            'laravel' => null,
            'os' => PHP_OS_FAMILY,
        ] + OsRelease::read();
    }
}
