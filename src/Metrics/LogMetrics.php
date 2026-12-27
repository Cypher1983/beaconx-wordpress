<?php

namespace WatchTowerX\BeaconXWP\Metrics;

/**
 * The report's `logs` key: the size in bytes of each log file that exists.
 */
class LogMetrics
{
    /** @var list<string> */
    private $files;

    /**
     * @param list<string> $files
     */
    public function __construct(array $files)
    {
        $this->files = $files;
    }

    public static function forSite(): self
    {
        $debugLog = defined('WP_DEBUG_LOG') && is_string(WP_DEBUG_LOG) && !in_array(strtolower(WP_DEBUG_LOG), ['', '1', 'true'], true)
            ? WP_DEBUG_LOG
            : WP_CONTENT_DIR . '/debug.log';

        return new self([
            $debugLog,
            // Where many shared hosts write PHP errors
            ABSPATH . 'error_log',
            ABSPATH . 'wp-admin/error_log',
        ]);
    }

    /**
     * @return array<string, int>
     */
    public function collect(): array
    {
        $sizes = [];

        foreach ($this->files as $file) {
            $size = @is_file($file) ? @filesize($file) : false;
            if ($size !== false) {
                $name = basename($file);
                // Two logs of the same name count together
                $sizes[$name] = ($sizes[$name] ?? 0) + $size;
            }
        }

        return $sizes;
    }
}
