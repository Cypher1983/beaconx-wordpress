<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\OsRelease;

class OsReleaseTest extends TestCase
{
    /**
     * @dataProvider releases
     */
    public function test_it_reads_the_name_and_version(string $contents, ?string $name, ?string $version): void
    {
        $this->assertSame(['name' => $name, 'version' => $version], OsRelease::parse($contents));
    }

    public static function releases(): array
    {
        return [
            'Ubuntu' => ["NAME=\"Ubuntu\"\nVERSION_ID=\"24.04\"\nVERSION=\"24.04.1 LTS (Noble Numbat)\"\n", 'Ubuntu', '24.04.1 LTS'],
            'AlmaLinux' => ["NAME=\"AlmaLinux\"\r\nVERSION=\"8.10 (Cerulean Leopard)\"\r\n", 'AlmaLinux', '8.10'],
            'Alpine' => ["NAME=\"Alpine Linux\"\nVERSION_ID=3.20.3\n", 'Alpine Linux', '3.20.3'],
            'Arch, no version' => ["NAME=\"Arch Linux\"\nBUILD_ID=rolling\n", 'Arch Linux', null],
            'empty' => ['', null, null],
        ];
    }

    public function test_it_reads_this_machine(): void
    {
        $os = OsRelease::read();

        $this->assertSame(['os_name', 'os_version', 'kernel'], array_keys($os));
        $this->assertSame(php_uname('r'), $os['kernel']);
    }
}
