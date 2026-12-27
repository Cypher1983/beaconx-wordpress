<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics\System;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\System\OsUpdates;

class OsUpdatesTest extends TestCase
{
    /** @var string */
    private $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/beaconx-updates-' . uniqid();
        mkdir("{$this->root}/var/run", 0777, true);
        mkdir("{$this->root}/var/lib/update-notifier", 0777, true);
    }

    protected function tearDown(): void
    {
        @unlink("{$this->root}/var/run/reboot-required");
        @unlink("{$this->root}/var/lib/update-notifier/updates-available");
        foreach (['var/lib/dpkg', 'var/lib/update-notifier', 'var/lib', 'var/run', 'var', ''] as $dir) {
            @rmdir("{$this->root}/{$dir}");
        }
    }

    public function test_it_reports_a_pending_reboot_and_updates(): void
    {
        mkdir("{$this->root}/var/lib/dpkg");
        touch("{$this->root}/var/run/reboot-required");
        $file = "{$this->root}/var/lib/update-notifier/updates-available";
        file_put_contents($file, "12 updates can be applied immediately.\n5 of these updates are standard security updates.\n");
        touch($file, 1765432100);

        $this->assertSame([
            'reboot_required' => true,
            'pending' => 12,
            'security' => 5,
            'checked_at' => gmdate('Y-m-d\TH:i:s\Z', 1765432100),
        ], OsUpdates::readUnder($this->root));
    }

    public function test_debian_without_the_flag_needs_no_reboot(): void
    {
        mkdir("{$this->root}/var/lib/dpkg");

        $this->assertFalse(OsUpdates::readUnder($this->root)['reboot_required']);
    }

    public function test_other_systems_give_nulls(): void
    {
        $this->assertSame(
            ['reboot_required' => null, 'pending' => null, 'security' => null, 'checked_at' => null],
            OsUpdates::readUnder($this->root)
        );
    }

    /**
     * @dataProvider wordings
     */
    public function test_it_parses_each_ubuntu_wording(string $contents, ?int $pending, ?int $security): void
    {
        $this->assertSame(['pending' => $pending, 'security' => $security], OsUpdates::parseUpdatesAvailable($contents));
    }

    public static function wordings(): array
    {
        return [
            '22.04+, one each' => ["1 update can be applied immediately.\n1 of these updates is a standard security update.\n", 1, 1],
            '22.04+, none' => ["\n0 updates can be applied immediately.\n", 0, 0],
            'ESM offers left out' => ["3 updates can be applied immediately.\n\n7 additional security updates can be applied with ESM Apps.\n", 3, 0],
            '20.04' => ["8 updates can be installed immediately.\n2 of these updates are security updates.\n", 8, 2],
            '18.04' => ["14 packages can be updated.\n6 updates are security updates.\n", 14, 6],
            'another locale' => ["12 Aktualisierungen können sofort angewendet werden.\n", null, null],
            'empty' => ['', null, null],
        ];
    }
}
