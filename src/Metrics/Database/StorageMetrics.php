<?php

namespace WatchTowerX\BeaconXWP\Metrics\Database;

use WatchTowerX\BeaconXWP\Support\Transients;

/**
 * Size and layout of the site's tables. Runs on the site's own login:
 * information_schema lists only the tables a login may use.
 *
 * Reading every table's size can be slow, so the values are kept for a while.
 */
class StorageMetrics extends MetricGroup
{
    private const KEEP_SECONDS = 900;

    public function collect(): array
    {
        $storage = Transients::remember('storage', self::KEEP_SECONDS, function () {
            return $this->attempt('Failed to get table sizes', function () {
                return $this->read();
            });
        });

        return is_array($storage) ? $storage : [];
    }

    private function read(): array
    {
        $totals = $this->connection->rows(
            'SELECT SUM(DATA_LENGTH + INDEX_LENGTH) AS size, SUM(DATA_FREE) AS free
             FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
        )[0];

        $largest = $this->connection->rows(
            'SELECT TABLE_NAME AS name, DATA_LENGTH + INDEX_LENGTH AS size
             FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
             ORDER BY size DESC LIMIT 5'
        );

        $withoutPrimaryKey = $this->count(
            "SELECT COUNT(*) FROM information_schema.TABLES t
             LEFT JOIN information_schema.TABLE_CONSTRAINTS c
                 ON c.TABLE_SCHEMA = t.TABLE_SCHEMA AND c.TABLE_NAME = t.TABLE_NAME
                 AND c.CONSTRAINT_TYPE = 'PRIMARY KEY'
             WHERE t.TABLE_SCHEMA = DATABASE() AND t.TABLE_TYPE = 'BASE TABLE' AND c.CONSTRAINT_NAME IS NULL"
        );

        return [
            'size_mb' => $totals['size'] === null ? null : self::mb($totals['size']),
            'table_fragmentation_mb' => self::mb($totals['free']),
            'largest_tables' => array_map(function (array $table) {
                return ['table' => $table['name'], 'size_mb' => self::mb($table['size'])];
            }, $largest),
            'tables_without_pk' => $withoutPrimaryKey,
        ];
    }

    private static function mb(?string $bytes): float
    {
        return round((float) $bytes / 1024 / 1024, 2);
    }
}
