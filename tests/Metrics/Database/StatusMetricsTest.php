<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\Database;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\Database\StatusMetrics;

class StatusMetricsTest extends TestCase
{
    public function test_it_works_out_the_ratios(): void
    {
        $metrics = StatusMetrics::fromStatus([
            'Aborted_connects' => 3,
            'Connections' => 200,
            'Created_tmp_disk_tables' => 5,
            'Created_tmp_tables' => 20,
            'Innodb_buffer_pool_read_requests' => 1000,
            'Innodb_buffer_pool_reads' => 10,
            'Innodb_row_lock_time_avg' => 12,
            'Innodb_row_lock_waits' => 4,
            'Select_full_join' => 1,
            'Select_scan' => 6,
            'Threads_connected' => 30,
            'Threads_created' => 20,
        ], 150);

        $this->assertSame([
            'connections_active' => 30,
            'connections_max' => 150,
            'connections_used_pct' => 20.0,
            'aborted_connections' => 3,
            'thread_cache_hit_ratio' => 90.0,
            'full_table_scans' => 7,
            'tmp_tables_to_disk_pct' => 25.0,
            'buffer_pool_hit_ratio' => 99.0,
            'row_lock_waits' => 4,
            'row_lock_avg_wait_ms' => 12.0,
        ], $metrics);
    }

    public function test_missing_values_and_empty_totals_give_null(): void
    {
        $this->assertSame([null], array_values(array_unique(StatusMetrics::fromStatus([], null), SORT_REGULAR)));
        $this->assertNull(StatusMetrics::fromStatus(['Created_tmp_disk_tables' => 0, 'Created_tmp_tables' => 0], 0)['tmp_tables_to_disk_pct']);
    }
}
