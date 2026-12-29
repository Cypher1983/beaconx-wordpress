<?php

namespace WatchTowerX\BeaconXWP\Tests\Support;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Support\Log;

class LogTest extends TestCase
{
    /** @var string */
    private $file;

    /** @var string */
    private $previous;

    protected function setUp(): void
    {
        $GLOBALS['beaconx_test_transients'] = [];
        $this->file = (string) tempnam(sys_get_temp_dir(), 'beaconx');
        $this->previous = (string) ini_set('error_log', $this->file);
    }

    protected function tearDown(): void
    {
        ini_set('error_log', $this->previous);
        unlink($this->file);
    }

    public function test_the_same_message_is_logged_once(): void
    {
        Log::warn('Failed to read', new \RuntimeException('first'));
        Log::warn('Failed to read', new \RuntimeException('second'));
        Log::warn('Failed to write', new \RuntimeException('third'));

        $log = (string) file_get_contents($this->file);

        $this->assertStringContainsString('BeaconX: Failed to read: first', $log);
        $this->assertStringNotContainsString('second', $log);
        $this->assertStringContainsString('BeaconX: Failed to write: third', $log);
    }

    public function test_a_different_failure_is_logged_at_once(): void
    {
        Log::warn('Failed to send', new \RuntimeException('refused', 401));
        Log::warn('Failed to send', new \RuntimeException('timed out', 4));

        $log = (string) file_get_contents($this->file);

        $this->assertStringContainsString('refused', $log);
        $this->assertStringContainsString('timed out', $log);
    }
}
