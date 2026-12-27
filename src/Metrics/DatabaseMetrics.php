<?php

namespace WatchTowerX\BeaconXWP\Metrics;

use WatchTowerX\BeaconXWP\Config;
use WatchTowerX\BeaconXWP\Database\Connection;
use WatchTowerX\BeaconXWP\Metrics\Database\ActivityMetrics;
use WatchTowerX\BeaconXWP\Metrics\Database\StatusMetrics;
use WatchTowerX\BeaconXWP\Metrics\Database\StorageMetrics;
use WatchTowerX\BeaconXWP\Support\Log;

/**
 * The report's `database` key, with the same keys as BeaconX for Laravel.
 * Those that only PostgreSQL or SQL Server have are always null.
 */
class DatabaseMetrics
{
    /** A slower answer to SELECT 1 counts as unhealthy */
    private const MAX_LATENCY_MS = 3000;

    private const KEYS = [
        'locks', 'connections_active', 'connections_max', 'connections_used_pct',
        'long_running_queries', 'waiting_queries', 'idle_in_transaction_connections',
        'oldest_open_txn_seconds', 'deadlocks', 'row_lock_waits', 'row_lock_avg_wait_ms',
        'undo_history_length', 'aborted_connections', 'thread_cache_hit_ratio',
        'slow_queries', 'tmp_tables_to_disk_pct', 'full_table_scans',
        'table_fragmentation_mb', 'tables_without_pk', 'buffer_pool_hit_ratio',
        'bgwriter_backend_writes', 'forced_checkpoint_ratio',
        'replication_slot_wal_retention_mb', 'page_life_expectancy',
        'mssql_buffer_cache_hit_ratio', 'mssql_batch_requests_per_sec',
        'mssql_sql_compilations_per_sec', 'mssql_tempdb_used_mb',
        'mssql_fragmented_indexes', 'replication_lag_seconds', 'binlog_disk_usage_mb',
        'size_mb', 'dead_tuples', 'unused_indexes', 'autovacuum_max_staleness_seconds',
        'largest_tables', 'server_version',
    ];

    /** @var Connection */
    private $site;

    /** @var Connection|null */
    private $monitor;

    /** @var string */
    private $database;

    /**
     * @param Connection $site The site's own login
     * @param Connection|null $monitor A login with more privileges, for server-wide metrics
     */
    public function __construct(Connection $site, ?Connection $monitor, string $database)
    {
        $this->site = $site;
        $this->monitor = $monitor;
        $this->database = $database;
    }

    /**
     * With the database settings from wp-config.php.
     */
    public static function forSite(Config $config): self
    {
        $timeout = $config->dbTimeout();
        $user = $config->dbUser();

        return new self(
            new Connection(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, $timeout),
            // No database selected: a monitoring login need not have access to the site's
            $user === null ? null : new Connection(DB_HOST, $user, $config->dbPassword(), '', $timeout),
            DB_NAME
        );
    }

    public function collect(): array
    {
        $empty = array_merge(array_fill_keys(self::KEYS, null), ['mssql_fragmented_indexes' => [], 'largest_tables' => []]);

        try {
            $this->site->connect();
            $start = microtime(true);
            $this->site->rows('SELECT 1');
            $latency = round((microtime(true) - $start) * 1000, 2);
            $version = (string) $this->site->value('SELECT VERSION()');
        } catch (\Throwable $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage(), 'driver' => 'mysql', 'latency_ms' => 0.0] + $empty;
        }

        $driver = stripos($version, 'mariadb') === false ? 'mysql' : 'mariadb';

        if ($latency > self::MAX_LATENCY_MS) {
            return [
                'status' => 'unhealthy',
                'error' => 'Database query timeout (>' . self::MAX_LATENCY_MS / 1000 . 's)',
                'driver' => $driver,
                'latency_ms' => $latency,
            ] + $empty;
        }

        $server = $this->serverConnection();

        return ['status' => 'healthy', 'driver' => $driver, 'latency_ms' => $latency] + array_merge(
            $empty,
            (new StatusMetrics($server))->collect(),
            (new ActivityMetrics($server, $this->database))->collect(),
            (new StorageMetrics($this->site))->collect(),
            ['server_version' => $version === '' ? null : substr($version, 0, 100)]
        );
    }

    /**
     * The monitoring login, or the site's own if there is none or it fails.
     */
    private function serverConnection(): Connection
    {
        if ($this->monitor === null) {
            return $this->site;
        }

        try {
            $this->monitor->connect();

            return $this->monitor;
        } catch (\Throwable $e) {
            Log::warn('The monitoring login failed, using the site\'s own', $e);

            return $this->site;
        }
    }
}
