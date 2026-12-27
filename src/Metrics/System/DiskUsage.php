<?php

namespace WatchTowerX\BeaconXWP\Metrics\System;

/**
 * Usage and size of the disk that holds a path.
 */
class DiskUsage
{
    /**
     * Percentage of the disk holding $path that is in use, or null if the
     * path does not exist or its disk cannot be read.
     */
    public static function percent(string $path): ?float
    {
        if (!@file_exists($path)) {
            return null;
        }

        $free = @disk_free_space($path);
        $total = @disk_total_space($path);
        return self::usedPercent(is_float($free) ? $free : null, is_float($total) ? $total : null);
    }

    /**
     * 0 bytes free is a full disk; only null means it cannot be read.
     */
    public static function usedPercent(?float $free, ?float $total): ?float
    {
        if ($free === null || $total === null || $total <= 0) {
            return null;
        }

        return round((1 - $free / $total) * 100, 2);
    }

    /**
     * Size of the disk holding $path in GiB (as `df -h` counts), or null if
     * the path does not exist or its disk cannot be read.
     */
    public static function totalGb(string $path): ?float
    {
        if (!@file_exists($path)) {
            return null;
        }

        $total = @disk_total_space($path);

        return $total ? round($total / 1024 ** 3, 1) : null;
    }
}
