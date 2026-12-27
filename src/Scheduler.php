<?php

namespace WatchTowerX\BeaconXWP;

/**
 * Sends reports through WP-Cron, for hosts without a crontab. Opt-in: WP-Cron
 * runs only when the site gets a visit, so a quiet site looks like a silent
 * one.
 */
class Scheduler
{
    public const HOOK = 'beaconx_transmit';

    private const INTERVAL = 'beaconx_minute';

    public static function register(string $pluginFile): void
    {
        add_filter('cron_schedules', [self::class, 'addInterval']);
        add_action('init', [self::class, 'sync']);
        add_action(self::HOOK, [self::class, 'run']);
        register_deactivation_hook($pluginFile, [self::class, 'unschedule']);
    }

    /**
     * @param array<string, array> $schedules
     */
    public static function addInterval(array $schedules): array
    {
        return $schedules + [self::INTERVAL => ['interval' => 60, 'display' => 'Every minute (BeaconX)']];
    }

    /**
     * Follows WATCHTOWER_WP_CRON, whenever it is changed in wp-config.php.
     */
    public static function sync(): void
    {
        $enabled = Config::fromConstants()->wpCron() && is_main_site();
        $scheduled = wp_next_scheduled(self::HOOK) !== false;

        if ($enabled && !$scheduled) {
            wp_schedule_event(time(), self::INTERVAL, self::HOOK);
        } elseif (!$enabled && $scheduled) {
            self::unschedule();
        }
    }

    public static function unschedule(): void
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    public static function run(): void
    {
        $config = Config::fromConstants();

        try {
            (new Transmitter($config))->send([new Report($config), 'collect']);
        } catch (\RuntimeException $e) {
            // Already logged; other WP-Cron events must still run
        }
    }
}
