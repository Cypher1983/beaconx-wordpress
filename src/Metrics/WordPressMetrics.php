<?php

namespace WatchTowerX\BeaconXWP\Metrics;

/**
 * The report's `wordpress` key, which BeaconX for Laravel does not have.
 */
class WordPressMetrics
{
    public function collect(): array
    {
        return [
            'version' => (string) get_bloginfo('version'),
            'plugin_version' => BEACONX_WP_VERSION,
        ];
    }
}
