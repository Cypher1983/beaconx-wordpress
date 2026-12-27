<?php

namespace WatchTowerX\BeaconXWP\Support;

/**
 * Writes warnings to the PHP error log (wp-content/debug.log when
 * WP_DEBUG_LOG is on), each distinct message at most once an hour, so a
 * metric that fails every minute does not fill the log.
 */
class Log
{
    private const THROTTLE_SECONDS = 3600;

    /**
     * Keep $message fixed and leave details to $e: the message is what is
     * throttled.
     */
    public static function warn(string $message, \Throwable $e): void
    {
        $key = 'beaconx_warned_' . md5($message);

        if (get_transient($key) !== false) {
            return;
        }

        set_transient($key, 1, self::THROTTLE_SECONDS);
        error_log("BeaconX: {$message}: {$e->getMessage()}");
    }
}
