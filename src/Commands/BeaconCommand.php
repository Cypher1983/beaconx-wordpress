<?php

namespace WatchTowerX\BeaconXWP\Commands;

use WatchTowerX\BeaconXWP\Config;
use WatchTowerX\BeaconXWP\Report;
use WatchTowerX\BeaconXWP\Transmitter;

/**
 * Reports the site's health to a WatchTowerX hub.
 */
class BeaconCommand
{
    /**
     * Collects a report and sends it to the hub.
     *
     * ## OPTIONS
     *
     * [--dry-run]
     * : Print the report as JSON instead of sending it.
     *
     * ## EXAMPLES
     *
     *     wp beacon transmit --dry-run
     *     wp beacon transmit
     *
     * @param list<string> $args
     * @param array<string, mixed> $options
     */
    public function transmit(array $args, array $options): void
    {
        $config = Config::fromConstants();
        $report = new Report($config);

        if (!empty($options['dry-run'])) {
            \WP_CLI::line((string) json_encode(
                $report->collect(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
            ));

            return;
        }

        try {
            (new Transmitter($config))->send([$report, 'collect']);
        } catch (\RuntimeException $e) {
            \WP_CLI::error($e->getMessage());
        }

        \WP_CLI::success('The hub received the report.');
    }
}
