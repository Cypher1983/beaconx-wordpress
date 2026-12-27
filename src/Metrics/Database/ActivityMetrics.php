<?php

namespace WatchTowerX\BeaconXWP\Metrics\Database;

use WatchTowerX\BeaconXWP\Database\Connection;
use WatchTowerX\BeaconXWP\Support\Transients;

/**
 * What the server is doing now: running queries, locks, transactions,
 * replication and binary logs. Most need privileges an ordinary login
 * lacks, and are then null.
 */
class ActivityMetrics extends MetricGroup
{
    private const UNUSED_INDEXES_SECONDS = 900;

    /** Server threads run indefinitely, so they would always count */
    private const CLIENT_QUERIES = "COMMAND NOT IN ('Sleep', 'Daemon', 'Binlog Dump', 'Binlog Dump GTID')
        AND USER NOT IN ('system user', 'event_scheduler')";

    /** @var string */
    private $database;

    public function __construct(Connection $connection, string $database)
    {
        parent::__construct($connection);
        $this->database = $database;
    }

    public function collect(): array
    {
        return [
            // Without the PROCESS privilege these two see only this login's queries
            'long_running_queries' => $this->attempt('Failed to count long-running queries', function () {
                return $this->count('SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE TIME > 10 AND ' . self::CLIENT_QUERIES);
            }),
            'waiting_queries' => $this->attempt('Failed to count waiting queries', function () {
                return $this->count("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE STATE LIKE '%wait%' AND " . self::CLIENT_QUERIES);
            }),
            'locks' => $this->attempt('Failed to count locks', function () {
                $rows = $this->firstAvailable([
                    // MySQL 8.0+
                    'SELECT COUNT(*) AS cnt FROM performance_schema.data_locks',
                    // MySQL 5.7 and MariaDB
                    'SELECT COUNT(*) AS cnt FROM information_schema.INNODB_LOCKS',
                ]);

                return (int) $rows[0]['cnt'];
            }),
            'oldest_open_txn_seconds' => $this->attempt('Failed to get the oldest open transaction', function () {
                return $this->count('SELECT TIMESTAMPDIFF(SECOND, MIN(trx_started), NOW()) FROM information_schema.INNODB_TRX');
            }),
            'undo_history_length' => $this->attempt('Failed to get the undo history length', function () {
                $rows = $this->connection->rows('SHOW ENGINE INNODB STATUS');

                return preg_match('/History list length\s+(\d+)/i', $rows[0]['Status'] ?? '', $match) === 1 ? (int) $match[1] : null;
            }),
            'replication_lag_seconds' => $this->attempt('Failed to get the replication lag', function () {
                $rows = $this->firstAvailable([
                    // MySQL 8.0.22+ and MariaDB 10.5+
                    'SHOW REPLICA STATUS',
                    'SHOW SLAVE STATUS',
                ]);
                $lag = $rows[0]['Seconds_Behind_Source'] ?? $rows[0]['Seconds_Behind_Master'] ?? null;

                return $lag === null ? null : (float) $lag;
            }),
            'binlog_disk_usage_mb' => $this->attempt('Failed to get the binary log size', function () {
                $sizes = array_column($this->connection->rows('SHOW BINARY LOGS'), 'File_size');

                return $sizes === [] ? null : round(array_sum($sizes) / 1024 / 1024, 2);
            }),
            'unused_indexes' => Transients::remember('unused_indexes', self::UNUSED_INDEXES_SECONDS, function () {
                return $this->attempt('Failed to count unused indexes', function () {
                    return $this->count(
                        'SELECT COUNT(*) FROM sys.schema_unused_indexes WHERE object_schema = ' . $this->connection->quote($this->database)
                    );
                });
            }),
        ];
    }
}
