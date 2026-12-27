<?php

namespace WatchTowerX\BeaconXWP\Metrics\Database;

use WatchTowerX\BeaconXWP\Support\Transients;

/**
 * Metrics from the server's status variables, which any login may read.
 */
class StatusMetrics extends MetricGroup
{
    private const VARIABLES = [
        'Aborted_connects', 'Connections', 'Created_tmp_disk_tables', 'Created_tmp_tables',
        'Innodb_buffer_pool_read_requests', 'Innodb_buffer_pool_reads', 'Innodb_deadlocks',
        'Innodb_row_lock_time_avg', 'Innodb_row_lock_waits', 'Select_full_join', 'Select_scan',
        'Slow_queries', 'Threads_connected', 'Threads_created',
    ];

    public function collect(): array
    {
        $status = $this->attempt('Failed to read the database status', function () {
            $rows = $this->connection->rows(
                "SHOW GLOBAL STATUS WHERE Variable_name IN ('" . implode("','", self::VARIABLES) . "')"
            );

            return array_map('intval', array_column($rows, 'Value', 'Variable_name'));
        }) ?? [];

        $max = $this->attempt('Failed to read the connection limit', function () {
            return $this->count('SELECT @@GLOBAL.max_connections');
        });

        $metrics = self::fromStatus($status, $max);

        // Counted since the server started; reported since the last report
        $metrics['slow_queries'] = Transients::sinceLast('slow_queries', $status['Slow_queries'] ?? null);
        $metrics['deadlocks'] = Transients::sinceLast('deadlocks', $status['Innodb_deadlocks'] ?? $this->deadlocks());

        return $metrics;
    }

    /**
     * @param array<string, int> $status
     */
    public static function fromStatus(array $status, ?int $maxConnections): array
    {
        $active = $status['Threads_connected'] ?? null;

        return [
            'connections_active' => $active,
            'connections_max' => $maxConnections,
            'connections_used_pct' => self::percent($active, $maxConnections),
            'aborted_connections' => $status['Aborted_connects'] ?? null,
            'thread_cache_hit_ratio' => self::hitRatio($status['Threads_created'] ?? null, $status['Connections'] ?? null),
            'full_table_scans' => isset($status['Select_scan'], $status['Select_full_join'])
                ? $status['Select_scan'] + $status['Select_full_join']
                : null,
            'tmp_tables_to_disk_pct' => self::percent($status['Created_tmp_disk_tables'] ?? null, $status['Created_tmp_tables'] ?? null),
            'buffer_pool_hit_ratio' => self::hitRatio(
                $status['Innodb_buffer_pool_reads'] ?? null,
                $status['Innodb_buffer_pool_read_requests'] ?? null
            ),
            'row_lock_waits' => $status['Innodb_row_lock_waits'] ?? null,
            'row_lock_avg_wait_ms' => isset($status['Innodb_row_lock_time_avg']) ? (float) $status['Innodb_row_lock_time_avg'] : null,
        ];
    }

    /**
     * MySQL has no status variable for deadlocks, unlike MariaDB. Needs the
     * PROCESS privilege.
     */
    private function deadlocks(): ?int
    {
        return $this->attempt('Failed to get the deadlock count', function () {
            return $this->count(
                "SELECT `COUNT` FROM information_schema.INNODB_METRICS WHERE NAME = 'lock_deadlocks' AND STATUS = 'enabled'"
            );
        });
    }

    private static function percent(?int $part, ?int $total): ?float
    {
        return $part === null || !$total ? null : round($part / $total * 100, 2);
    }

    private static function hitRatio(?int $misses, ?int $total): ?float
    {
        $missed = self::percent($misses, $total);

        return $missed === null ? null : round(100 - $missed, 2);
    }
}
