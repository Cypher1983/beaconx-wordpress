<?php

namespace WatchTowerX\BeaconXWP\Metrics;

use WatchTowerX\BeaconXWP\Support\Log;

/**
 * The report's `cache` key: where WordPress keeps its object cache and, for
 * the Redis Object Cache plugin, the server's statistics.
 */
class CacheMetrics
{
    /** @var object|null */
    private $cache;

    /** @var bool */
    private $external;

    /**
     * @param object|null $cache WordPress's $wp_object_cache
     * @param bool $external Whether a drop-in keeps it outside the database
     */
    public function __construct($cache, bool $external)
    {
        $this->cache = $cache;
        $this->external = $external;
    }

    public static function forSite(): self
    {
        return new self($GLOBALS['wp_object_cache'] ?? null, (bool) wp_using_ext_object_cache());
    }

    public function collect(): array
    {
        $stats = ['driver' => 'database', 'size' => 0, 'hits' => 0, 'misses' => 0, 'server_version' => null];

        if (!$this->external) {
            return $stats;
        }

        $redis = $this->redis();
        if ($redis === null) {
            return ['driver' => 'external'] + $stats;
        }

        try {
            $info = $redis->info();
            $version = $info['redis_version'] ?? $info['Server']['redis_version'] ?? null;

            return [
                'driver' => 'redis',
                'size' => (int) $redis->dbsize(),
                // phpredis gives a flat array, Predis one per section
                'hits' => (int) ($info['keyspace_hits'] ?? $info['Stats']['keyspace_hits'] ?? 0),
                'misses' => (int) ($info['keyspace_misses'] ?? $info['Stats']['keyspace_misses'] ?? 0),
                'server_version' => is_string($version) && $version !== '' ? $version : null,
            ];
        } catch (\Throwable $e) {
            Log::warn('Failed to read the Redis statistics', $e);

            return ['driver' => 'redis'] + $stats;
        }
    }

    /**
     * The connection the Redis Object Cache plugin's drop-in offers.
     *
     * @return object|null
     */
    private function redis()
    {
        if ($this->cache === null || !method_exists($this->cache, 'redis_instance')) {
            return null;
        }

        $redis = $this->cache->redis_instance();

        return is_object($redis) ? $redis : null;
    }
}
