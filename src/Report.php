<?php

namespace WatchTowerX\BeaconXWP;

use WatchTowerX\BeaconXWP\Metrics\CacheMetrics;
use WatchTowerX\BeaconXWP\Metrics\DatabaseMetrics;
use WatchTowerX\BeaconXWP\Metrics\LogMetrics;
use WatchTowerX\BeaconXWP\Metrics\RuntimeMetrics;
use WatchTowerX\BeaconXWP\Metrics\SecurityMetrics;
use WatchTowerX\BeaconXWP\Metrics\SystemMetrics;
use WatchTowerX\BeaconXWP\Metrics\WordPressMetrics;

/**
 * The report the hub receives. Its keys match BeaconX for Laravel, plus
 * `wordpress`. Left out is what WordPress has no equivalent of: the queue,
 * sessions, request times and Composer packages.
 */
class Report
{
    /** @var Config */
    private $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function collect(): array
    {
        $start = microtime(true);
        $collectedAt = gmdate('Y-m-d\TH:i:s\Z');

        $sections = [
            'system' => (new SystemMetrics($this->config->diskPath()))->collect(),
            'database' => DatabaseMetrics::forSite($this->config)->collect(),
            'cache' => CacheMetrics::forSite()->collect(),
            'security' => (new SecurityMetrics())->collect(),
            'logs' => LogMetrics::forSite()->collect(),
            'runtime' => (new RuntimeMetrics())->collect(),
            'wordpress' => (new WordPressMetrics())->collect(),
        ];

        return [
            // Stored with HTML entities, e.g. "Tom &amp; Jerry"
            'identity' => html_entity_decode((string) get_option('blogname'), ENT_QUOTES, 'UTF-8'),
            'meta' => [
                'collected_at' => $collectedAt,
                // The hub compares this with BeaconX's own releases; this
                // plugin's version is wordpress.plugin_version
                'beaconx_version' => null,
                'hostname' => gethostname() ?: null,
                'environment' => wp_get_environment_type(),
                'collection_ms' => (int) round((microtime(true) - $start) * 1000),
            ],
        ] + $sections;
    }
}
