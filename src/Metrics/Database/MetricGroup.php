<?php

namespace WatchTowerX\BeaconXWP\Metrics\Database;

use WatchTowerX\BeaconXWP\Database\Connection;
use WatchTowerX\BeaconXWP\Support\Log;

/**
 * Database metrics that share a connection.
 */
abstract class MetricGroup
{
    /**
     * MySQL errors that mean this login or server does not offer a metric,
     * which is normal on shared hosting and so is not logged.
     */
    private const UNAVAILABLE = [
        1044, // no access to the database
        1064, // statement unknown to this version
        1109, // unknown table in information_schema
        1142, // no permission on the table
        1143, // no permission on the column
        1146, // no such table
        1227, // privilege required, e.g. PROCESS
        1356, // view needs permissions this login lacks
        1381, // binary logging is off
    ];

    /** @var Connection */
    protected $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * @return array<string, mixed> values by key of the report's `database`
     */
    abstract public function collect(): array;

    /**
     * What $metric returns, or null if it is unavailable or fails.
     *
     * @return mixed
     */
    protected function attempt(string $message, callable $metric)
    {
        try {
            return $metric();
        } catch (\Throwable $e) {
            if (!in_array($e->getCode(), self::UNAVAILABLE, true)) {
                Log::warn($message, $e);
            }

            return null;
        }
    }

    /**
     * The first of several queries this server supports and allows.
     *
     * @param list<string> $queries
     * @return list<array<string, ?string>>
     */
    protected function firstAvailable(array $queries): array
    {
        $last = array_pop($queries);

        foreach ($queries as $sql) {
            try {
                return $this->connection->rows($sql);
            } catch (\RuntimeException $e) {
                if (!in_array($e->getCode(), self::UNAVAILABLE, true)) {
                    throw $e;
                }
            }
        }

        return $this->connection->rows($last);
    }

    protected function count(string $sql): ?int
    {
        $value = $this->connection->value($sql);

        return $value === null ? null : (int) $value;
    }
}
