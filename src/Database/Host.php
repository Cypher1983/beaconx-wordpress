<?php

namespace WatchTowerX\BeaconXWP\Database;

/**
 * Splits WordPress's DB_HOST, which may carry a port or a socket:
 * "localhost", "db.example:3307", "localhost:/run/mysqld.sock",
 * "127.0.0.1:3307:/run/mysqld.sock", "::1" or "[::1]:3307".
 */
class Host
{
    /**
     * @return array{host: string, port: ?int, socket: ?string}
     */
    public static function parse(string $value): array
    {
        $value = trim($value);
        $socket = null;

        $position = strpos($value, ':/');
        if ($position !== false) {
            $socket = substr($value, $position + 1);
            $value = substr($value, 0, $position);
        }

        // More than one colon is an IPv6 address, with a port only after brackets
        $pattern = substr_count($value, ':') > 1
            ? '/^\[?(?<host>[0-9a-fA-F:.]+)\]?(?:(?<=\]):(?<port>\d+))?$/'
            : '/^(?<host>[^:]*)(?::(?<port>\d+))?$/';

        if (preg_match($pattern, $value, $match) !== 1) {
            return ['host' => $value, 'port' => null, 'socket' => $socket];
        }

        return [
            'host' => $match['host'] === '' ? 'localhost' : $match['host'],
            'port' => isset($match['port']) ? (int) $match['port'] : null,
            'socket' => $socket,
        ];
    }
}
