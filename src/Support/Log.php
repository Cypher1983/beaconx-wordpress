<?php

namespace WatchTowerX\BeaconXWP\Support;

/**
 * Writes warnings to the PHP error log (wp-content/debug.log when
 * WP_DEBUG_LOG is on), each distinct failure at most once an hour, so a
 * metric that fails every minute does not fill the log.
 */
class Log
{
    private const THROTTLE_SECONDS = 3600;

    /**
     * Keep $message fixed and leave details to $e: the message and $e's code
     * are what is throttled, so a new kind of failure is logged at once. The
     * details may differ every time, e.g. in how long a timeout took.
     */
    public static function warn(string $message, \Throwable $e): void
    {
        $key = 'beaconx_warned_' . md5($message . '|' . $e->getCode());

        if (get_transient($key) !== false) {
            return;
        }

        set_transient($key, 1, self::THROTTLE_SECONDS);
        error_log("BeaconX: {$message}: {$e->getMessage()}");
    }
}
