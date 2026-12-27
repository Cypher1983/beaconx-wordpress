<?php

namespace WatchTowerX\BeaconXWP\Tests;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Config;

class ConfigTest extends TestCase
{
    public function test_defaults_are_secure_when_nothing_is_configured(): void
    {
        $config = new Config([]);

        $this->assertNull($config->hubUrl());
        $this->assertNull($config->token());
        $this->assertTrue($config->verifySsl());
        $this->assertFalse($config->allowInsecureHub());
    }

    public function test_text_settings_are_trimmed_and_blank_ones_are_null(): void
    {
        $config = new Config(['hub_url' => ' https://hub.test/v1/report ', 'token' => '  ']);

        $this->assertSame('https://hub.test/v1/report', $config->hubUrl());
        $this->assertNull($config->token());
    }

    public function test_the_disk_path_defaults_to_the_wordpress_directory(): void
    {
        $this->assertSame(ABSPATH, (new Config([]))->diskPath());
        $this->assertSame('/mnt/data', (new Config(['disk_path' => '/mnt/data']))->diskPath());
    }

    public function test_retries_default_to_two_and_stop_at_five(): void
    {
        $this->assertSame(2, (new Config([]))->retries());
        $this->assertSame(0, (new Config(['retries' => 0]))->retries());
        $this->assertSame(5, (new Config(['retries' => 100]))->retries());
        $this->assertSame(2, (new Config(['retries' => -1]))->retries());
    }

    public function test_the_database_settings(): void
    {
        $config = new Config(['db_user' => 'monitor', 'db_password' => ' with spaces ', 'db_timeout' => '10']);

        $this->assertSame('monitor', $config->dbUser());
        $this->assertSame(' with spaces ', $config->dbPassword());
        $this->assertSame(10, $config->dbTimeout());

        $this->assertNull((new Config([]))->dbUser());
        $this->assertSame('', (new Config([]))->dbPassword());
        $this->assertSame(5, (new Config([]))->dbTimeout());
        $this->assertSame(5, (new Config(['db_timeout' => 0]))->dbTimeout());
    }

    /**
     * @dataProvider flags
     * @param mixed $value
     */
    public function test_flags(bool $verifySsl, bool $allowInsecureHub, $value): void
    {
        $config = new Config(['verify_ssl' => $value, 'allow_insecure_hub' => $value]);

        $this->assertSame($verifySsl, $config->verifySsl());
        $this->assertSame($allowInsecureHub, $config->allowInsecureHub());
    }

    public static function flags(): array
    {
        return [
            'true' => [true, true, true],
            'false' => [false, false, false],
            'string true' => [true, true, 'true'],
            'string false' => [false, false, 'false'],
            'one' => [true, true, 1],
            'zero' => [false, false, 0],
            // Anything unclear keeps the secure default
            'empty string' => [true, false, ''],
            'typo' => [true, false, 'flase'],
            'array' => [true, false, []],
            'null' => [true, false, null],
        ];
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function test_settings_come_from_wp_config_constants(): void
    {
        define('WATCHTOWER_HUB_URL', 'https://hub.test/v1/report');
        define('WATCHTOWER_API_TOKEN', 'secret');
        define('WATCHTOWER_VERIFY_SSL', false);
        define('WATCHTOWER_ALLOW_INSECURE_HUB', true);

        $config = Config::fromConstants();

        $this->assertSame('https://hub.test/v1/report', $config->hubUrl());
        $this->assertSame('secret', $config->token());
        $this->assertFalse($config->verifySsl());
        $this->assertTrue($config->allowInsecureHub());
    }
}
