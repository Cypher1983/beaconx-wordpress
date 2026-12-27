<?php

namespace WatchTowerX\BeaconXWP\Tests\Database;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Database\Host;

class HostTest extends TestCase
{
    /**
     * @dataProvider hosts
     */
    public function test_it_splits_db_host(string $value, string $host, ?int $port, ?string $socket): void
    {
        $this->assertSame(['host' => $host, 'port' => $port, 'socket' => $socket], Host::parse($value));
    }

    public static function hosts(): array
    {
        return [
            'name' => ['localhost', 'localhost', null, null],
            'port' => ['db.example:3307', 'db.example', 3307, null],
            'socket' => ['localhost:/run/mysqld.sock', 'localhost', null, '/run/mysqld.sock'],
            'socket only' => [':/run/mysqld.sock', 'localhost', null, '/run/mysqld.sock'],
            'port and socket' => ['127.0.0.1:3307:/run/mysqld.sock', '127.0.0.1', 3307, '/run/mysqld.sock'],
            'IPv6' => ['::1', '::1', null, null],
            'IPv6 in brackets' => ['[::1]', '::1', null, null],
            'IPv6 and port' => ['[2001:db8::1]:3307', '2001:db8::1', 3307, null],
        ];
    }
}
