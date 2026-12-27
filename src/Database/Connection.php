<?php

namespace WatchTowerX\BeaconXWP\Database;

/**
 * BeaconX's own MySQL or MariaDB connection, apart from WordPress's $wpdb,
 * so its timeouts never apply to the site's queries. Connects on first use.
 * A failed connection is remembered: later queries fail at once instead of
 * each waiting for the timeout.
 */
class Connection
{
    /** @var string */
    private $host;

    /** @var string */
    private $user;

    /** @var string */
    private $password;

    /** @var string */
    private $database;

    /** @var int */
    private $timeout;

    /** @var \mysqli|null */
    private $link;

    /** @var \RuntimeException|null */
    private $failure;

    /**
     * @param string $database Selected on connecting; empty for none
     * @param int $timeout Seconds to wait for a connection, and for each query
     */
    public function __construct(string $host, string $user, string $password, string $database, int $timeout)
    {
        $this->host = $host;
        $this->user = $user;
        $this->password = $password;
        $this->database = $database;
        $this->timeout = max(1, $timeout);
    }

    /**
     * @throws \RuntimeException if the server cannot be reached or refuses the login
     */
    public function connect(): void
    {
        $this->link();
    }

    /**
     * @return list<array<string, ?string>>
     * @throws \RuntimeException with MySQL's error number as its code
     */
    public function rows(string $sql): array
    {
        $link = $this->link();

        try {
            $result = @$link->query($sql);
        } catch (\mysqli_sql_exception $e) {
            // PHP 8.1+ throws, unless WordPress turned that off
            throw new \RuntimeException($e->getMessage(), (int) $e->getCode());
        }

        if ($result === false) {
            throw new \RuntimeException($link->error, $link->errno);
        }

        if (!$result instanceof \mysqli_result) {
            return [];
        }

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $result->free();

        return $rows;
    }

    /**
     * The first column of the first row, or null if there is none.
     */
    public function value(string $sql): ?string
    {
        $rows = $this->rows($sql);

        return $rows === [] ? null : reset($rows[0]);
    }

    public function quote(string $value): string
    {
        return "'" . $this->link()->real_escape_string($value) . "'";
    }

    private function link(): \mysqli
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        if ($this->link === null) {
            try {
                $this->link = $this->open();
            } catch (\Throwable $e) {
                $this->failure = new \RuntimeException($e->getMessage(), (int) $e->getCode());
                throw $this->failure;
            }
            $this->limitQueryTime();
        }

        return $this->link;
    }

    private function open(): \mysqli
    {
        $link = mysqli_init();
        $link->options(MYSQLI_OPT_CONNECT_TIMEOUT, $this->timeout);
        // Ends the wait where the server cannot limit the query itself
        $link->options(MYSQLI_OPT_READ_TIMEOUT, $this->timeout * 2);

        $server = Host::parse($this->host);
        $connected = @$link->real_connect(
            $server['host'],
            $this->user,
            $this->password,
            $this->database,
            $server['port'] ?? 0,
            $server['socket'] ?? '',
            // As WordPress does, e.g. MYSQLI_CLIENT_SSL
            defined('MYSQL_CLIENT_FLAGS') ? (int) constant('MYSQL_CLIENT_FLAGS') : 0
        );

        if (!$connected) {
            throw new \RuntimeException((string) mysqli_connect_error(), mysqli_connect_errno());
        }

        $link->set_charset('utf8mb4');

        return $link;
    }

    private function limitQueryTime(): void
    {
        $statements = [
            // MySQL 5.7.8+, in milliseconds
            'SET SESSION max_execution_time = ' . $this->timeout * 1000,
            // MariaDB 10.1+, in seconds
            'SET SESSION max_statement_time = ' . $this->timeout,
        ];

        foreach ($statements as $sql) {
            try {
                $this->rows($sql);

                return;
            } catch (\RuntimeException $e) {
                // Not supported by this server: try the next
            }
        }
    }
}
