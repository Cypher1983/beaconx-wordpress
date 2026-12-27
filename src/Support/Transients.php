<?php

namespace WatchTowerX\BeaconXWP\Support;

/**
 * Keeps values between reports in WordPress transients.
 */
class Transients
{
    private const PREFIX = 'beaconx_';

    /** How long a counter's reading serves as the next one's baseline */
    private const BASELINE_SECONDS = 86400;

    /**
     * The kept value, or a fresh one from $callback. null and [] (failed or
     * unsupported) are not kept, so they are tried again next time.
     *
     * @return mixed
     */
    public static function remember(string $name, int $seconds, callable $callback)
    {
        $kept = get_transient(self::PREFIX . $name);
        if ($kept !== false) {
            return $kept;
        }

        $value = $callback();
        if ($value !== null && $value !== []) {
            set_transient(self::PREFIX . $name, $value, $seconds);
        }

        return $value;
    }

    /**
     * How much a counter that only grows went up since the previous report;
     * null on the first. A lower count means the server restarted, so all of
     * it is new.
     */
    public static function sinceLast(string $counter, ?int $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $key = self::PREFIX . 'counter_' . $counter;
        $previous = get_transient($key);
        set_transient($key, $value, self::BASELINE_SECONDS);

        if (!is_numeric($previous)) {
            return null;
        }

        return $value >= (int) $previous ? $value - (int) $previous : $value;
    }
}
