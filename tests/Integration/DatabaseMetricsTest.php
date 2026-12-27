<?php

namespace WatchTowerX\BeaconXWP\Tests\Integration;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Database\Connection;
use WatchTowerX\BeaconXWP\Metrics\DatabaseMetrics;

/**
 * Runs against a real MySQL or MariaDB server, as root.
 */
class DatabaseMetricsTest extends TestCase
{
    /** @var string */
    private static $host;

    /** @var string */
    private static $password;

    /** @var string */
    private $log;

    /** @var string */
    private $previousLog;

    public static function setUpBeforeClass(): void
    {
        self::$host = (string) getenv('DB_INTEGRATION_HOST');
        self::$password = (string) getenv('DB_INTEGRATION_PASSWORD');
        if (self::$host === '') {
            return;
        }

        $root = self::waitForServer();
        foreach ([
            'CREATE DATABASE IF NOT EXISTS beaconx',
            'CREATE TABLE IF NOT EXISTS beaconx.items (id INT PRIMARY KEY, name TEXT) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS beaconx.without_key (name TEXT) ENGINE=InnoDB',
            "CREATE USER IF NOT EXISTS 'site'@'%' IDENTIFIED BY 'site'",
            "GRANT ALL ON beaconx.* TO 'site'@'%'",
            "CREATE USER IF NOT EXISTS 'monitor'@'%' IDENTIFIED BY 'monitor'",
            // The grants the README gives
            "GRANT PROCESS, REPLICATION CLIENT ON *.* TO 'monitor'@'%'",
            "GRANT SELECT ON performance_schema.* TO 'monitor'@'%'",
            "GRANT SELECT, EXECUTE ON sys.* TO 'monitor'@'%'",
        ] as $sql) {
            $root->rows($sql);
        }
    }

    private static function waitForServer(): Connection
    {
        for ($attempt = 1; ; $attempt++) {
            $root = new Connection(self::$host, 'root', self::$password, '', 5);
            try {
                $root->connect();

                return $root;
            } catch (\RuntimeException $e) {
                if ($attempt >= 60) {
                    throw $e;
                }
                sleep(1);
            }
        }
    }

    protected function setUp(): void
    {
        if (self::$host === '') {
            $this->markTestSkipped('DB_INTEGRATION_HOST is not set');
        }

        $GLOBALS['beaconx_test_transients'] = [];
        $this->log = (string) tempnam(sys_get_temp_dir(), 'beaconx');
        $this->previousLog = (string) ini_set('error_log', $this->log);
    }

    protected function tearDown(): void
    {
        if ($this->log !== null) {
            ini_set('error_log', $this->previousLog);
            unlink($this->log);
        }
    }

    public function test_a_monitoring_login_reads_every_metric(): void
    {
        $metrics = $this->metrics('site', $this->connection('monitor'));
        // Counters need a previous reading
        $metrics->collect();
        $db = $metrics->collect();

        $this->assertSame('', $this->logged());
        $this->assertSame('healthy', $db['status']);
        $this->assertCount(40, $db);
        foreach ([
            'locks', 'connections_active', 'connections_max', 'connections_used_pct', 'long_running_queries',
            'waiting_queries', 'deadlocks', 'row_lock_waits', 'row_lock_avg_wait_ms', 'undo_history_length',
            'aborted_connections', 'thread_cache_hit_ratio', 'slow_queries', 'full_table_scans',
            'table_fragmentation_mb', 'buffer_pool_hit_ratio', 'size_mb', 'unused_indexes', 'server_version',
        ] as $key) {
            $this->assertNotNull($db[$key], "{$key} is null");
        }
        $this->assertSame(1, $db['tables_without_pk']);
        $this->assertContains('items', array_column($db['largest_tables'], 'table'));
        $this->assertSame(stripos($db['server_version'], 'mariadb') === false ? 'mysql' : 'mariadb', $db['driver']);
    }

    public function test_an_ordinary_login_reports_what_it_can_without_logging(): void
    {
        $db = $this->metrics('site')->collect();

        $this->assertSame('', $this->logged());
        $this->assertSame('healthy', $db['status']);
        $this->assertCount(40, $db);
        $this->assertNotNull($db['connections_active']);
        $this->assertNotNull($db['size_mb']);
        // Needs PROCESS
        $this->assertNull($db['undo_history_length']);
        $this->assertNull($db['locks']);
    }

    public function test_a_failed_monitoring_login_falls_back_to_the_site(): void
    {
        $db = $this->metrics('site', $this->connection('monitor', 'wrong'))->collect();

        $this->assertSame('healthy', $db['status']);
        $this->assertNotNull($db['connections_active']);
        $this->assertStringContainsString('monitoring login failed', $this->logged());
    }

    public function test_a_failed_login_is_unhealthy(): void
    {
        $db = (new DatabaseMetrics($this->connection('site', 'wrong'), null, 'beaconx'))->collect();

        $this->assertSame('unhealthy', $db['status']);
        $this->assertStringContainsString('Access denied', $db['error']);
        $this->assertCount(41, $db);
        $this->assertSame([], $db['largest_tables']);
    }

    public function test_a_slow_query_is_cut_off(): void
    {
        $connection = new Connection(self::$host, 'site', 'site', 'beaconx', 1);
        $connection->connect();

        $start = microtime(true);
        try {
            $connection->rows('SELECT SLEEP(10)');
        } catch (\RuntimeException $e) {
            // MariaDB reports the timeout as an error; MySQL ends the sleep
        }

        $this->assertLessThan(5, microtime(true) - $start);
    }

    private function metrics(string $user, ?Connection $monitor = null): DatabaseMetrics
    {
        return new DatabaseMetrics($this->connection($user, null, 'beaconx'), $monitor, 'beaconx');
    }

    private function connection(string $user, ?string $password = null, string $database = ''): Connection
    {
        return new Connection(self::$host, $user, $password ?? $user, $database, 5);
    }

    private function logged(): string
    {
        return (string) file_get_contents($this->log);
    }
}
