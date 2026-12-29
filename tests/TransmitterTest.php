<?php

namespace WatchTowerX\BeaconXWP\Tests;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Config;
use WatchTowerX\BeaconXWP\Transmitter;

class TransmitterTest extends TestCase
{
    private const SETTINGS = ['hub_url' => 'https://hub.test/v1/report', 'token' => 'secret'];

    /** @var list<int> */
    private $waits = [];

    /** @var string */
    private $previousLog;

    protected function setUp(): void
    {
        $GLOBALS['beaconx_test_transients'] = [];
        $GLOBALS['beaconx_test_requests'] = [];
        $GLOBALS['beaconx_test_responses'] = [];
        $GLOBALS['wpdb']->queries = [];
        $GLOBALS['wpdb']->lock = '1';
        // Failures are logged on purpose; keep them out of the test output
        $this->previousLog = (string) ini_set('error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null');
    }

    protected function tearDown(): void
    {
        ini_set('error_log', $this->previousLog);
    }

    public function test_it_sends_the_report_with_the_token(): void
    {
        $this->assertNull($this->send([], [['code' => 200]]));

        $request = $GLOBALS['beaconx_test_requests'][0];
        $this->assertSame('https://hub.test/v1/report', $request['url']);
        $this->assertSame('secret', $request['headers']['X-Beacon-Token']);
        $this->assertSame('{"identity":"Test"}', $request['body']);
        $this->assertSame(0, $request['redirection']);
        $this->assertTrue($request['sslverify']);
    }

    public function test_certificate_checks_can_be_turned_off(): void
    {
        $this->send(['verify_ssl' => false], [['code' => 200]]);

        $this->assertFalse($GLOBALS['beaconx_test_requests'][0]['sslverify']);
    }

    /**
     * @dataProvider refused
     */
    public function test_it_sends_nothing_with_unusable_settings(array $settings, string $message): void
    {
        $this->assertStringContainsString($message, (string) $this->send($settings, []));
        $this->assertSame([], $GLOBALS['beaconx_test_requests']);
    }

    public static function refused(): array
    {
        return [
            'no URL' => [['hub_url' => ''], 'must be set'],
            'no token' => [['token' => ''], 'must be set'],
            'http' => [['hub_url' => 'http://hub.test'], 'must start with https'],
            'no scheme' => [['hub_url' => 'hub.test'], 'must start with https'],
        ];
    }

    public function test_http_can_be_allowed(): void
    {
        $this->assertNull($this->send(['hub_url' => 'http://hub.test', 'allow_insecure_hub' => true], [['code' => 200]]));
    }

    public function test_it_tries_again_after_a_temporary_failure(): void
    {
        $this->assertNull($this->send([], [new \WP_Error('http', 'timed out'), ['code' => 503], ['code' => 200]]));
        $this->assertSame([1, 2], $this->waits);
    }

    public function test_it_gives_up_after_the_retries(): void
    {
        $error = $this->send([], [['code' => 429], ['code' => 500], new \WP_Error('http', 'timed out')]);

        $this->assertSame('Cannot reach the hub: timed out', $error);
        $this->assertCount(3, $GLOBALS['beaconx_test_requests']);
    }

    /**
     * @dataProvider permanent
     */
    public function test_it_does_not_repeat_a_permanent_failure(int $code): void
    {
        $this->assertSame("The hub answered HTTP {$code}: no", $this->send([], [['code' => $code, 'body' => 'no']]));
        $this->assertCount(1, $GLOBALS['beaconx_test_requests']);
    }

    public static function permanent(): array
    {
        return ['redirect' => [302], 'wrong token' => [401], 'invalid report' => [422]];
    }

    public function test_each_kind_of_failure_is_logged_apart(): void
    {
        $this->send(['token' => ''], []);
        $this->send(['hub_url' => 'http://hub.test'], []);
        $this->send(['retries' => 0], [new \WP_Error('http', 'timed out after 10001 ms')]);
        $this->send(['retries' => 0], [new \WP_Error('http', 'timed out after 10002 ms')]);
        $this->send([], [['code' => 401]]);
        $this->send([], [['code' => 422]]);

        $this->assertCount(5, $GLOBALS['beaconx_test_transients']);
    }

    public function test_it_does_not_run_while_another_report_does(): void
    {
        $GLOBALS['wpdb']->lock = '0';

        $this->assertSame('Another report is still being sent', $this->send([], []));
        $this->assertSame([], $GLOBALS['beaconx_test_requests']);
        // The lock is the other run's to release
        $this->assertCount(1, $GLOBALS['wpdb']->queries);
    }

    public function test_it_sends_without_a_lock_when_the_database_fails(): void
    {
        $GLOBALS['wpdb']->lock = null;

        $this->assertNull($this->send([], [['code' => 200]]));
    }

    public function test_it_releases_the_lock_after_a_failure(): void
    {
        $this->send([], [['code' => 401]]);

        $this->assertStringContainsString('RELEASE_LOCK', $GLOBALS['wpdb']->queries[1]);
    }

    /**
     * @return string|null the error, or null when the hub got the report
     */
    private function send(array $settings, array $responses): ?string
    {
        $GLOBALS['beaconx_test_responses'] = $responses;
        $transmitter = new Transmitter(new Config($settings + self::SETTINGS), function (int $seconds): void {
            $this->waits[] = $seconds;
        });

        try {
            $transmitter->send(function (): array {
                return ['identity' => 'Test'];
            });
        } catch (\RuntimeException $e) {
            return $e->getMessage();
        }

        return null;
    }
}
