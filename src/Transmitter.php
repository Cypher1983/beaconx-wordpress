<?php

namespace WatchTowerX\BeaconXWP;

use WatchTowerX\BeaconXWP\Support\Log;

/**
 * Sends a report to the hub.
 */
class Transmitter
{
    private const TIMEOUT_SECONDS = 10;

    private const MAX_RESPONSE_LENGTH = 500;

    /** @var Config */
    private $config;

    /** @var callable */
    private $sleep;

    /**
     * @param callable|null $sleep Waits a number of seconds; replaced in tests
     */
    public function __construct(Config $config, ?callable $sleep = null)
    {
        $this->config = $config;
        $this->sleep = $sleep ?? 'sleep';
    }

    /**
     * Collects and sends a report. Failures are also logged: nobody reads the
     * output of a scheduled run.
     *
     * @param callable $collect Gives the report; called only once the settings are in order
     * @throws \RuntimeException saying why the hub did not get the report
     */
    public function send(callable $collect): void
    {
        try {
            $url = $this->hubUrl();

            if (!Lock::acquire()) {
                throw new \RuntimeException('Another report is still being sent');
            }

            try {
                $this->post($url, $collect());
            } finally {
                Lock::release();
            }
        } catch (\Throwable $e) {
            Log::warn('Failed to send the report', $e);

            throw $e instanceof \RuntimeException ? $e : new \RuntimeException($e->getMessage(), 0, $e);
        }
    }

    private function hubUrl(): string
    {
        $url = $this->config->hubUrl();

        if ($url === null || $this->config->token() === null) {
            throw new \RuntimeException('WATCHTOWER_HUB_URL and WATCHTOWER_API_TOKEN must be set in wp-config.php');
        }

        // Never send the token unencrypted unless explicitly allowed
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if ($scheme !== 'https' && !$this->config->allowInsecureHub()) {
            throw new \RuntimeException('WATCHTOWER_HUB_URL must start with https:// (or set WATCHTOWER_ALLOW_INSECURE_HUB to true)');
        }

        return $url;
    }

    private function post(string $url, array $report): void
    {
        $body = json_encode($report, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($body === false) {
            throw new \RuntimeException('Cannot encode the report: ' . json_last_error_msg());
        }

        $request = [
            'timeout' => self::TIMEOUT_SECONDS,
            // A redirect would pass the token to whichever host it names
            'redirection' => 0,
            'sslverify' => $this->config->verifySsl(),
            'user-agent' => 'BeaconX-WordPress/' . BEACONX_WP_VERSION,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-Beacon-Token' => $this->config->token(),
            ],
            'body' => $body,
        ];

        for ($attempt = 1; ; $attempt++) {
            $response = wp_remote_post($url, $request);
            $status = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);

            if ($status >= 200 && $status < 300) {
                return;
            }

            // Other errors would only fail the same way again
            $temporary = $status === 0 || $status === 429 || $status >= 500;
            if (!$temporary || $attempt > $this->config->retries()) {
                break;
            }

            ($this->sleep)($attempt);
        }

        throw new \RuntimeException(is_wp_error($response)
            ? 'Cannot reach the hub: ' . $response->get_error_message()
            : rtrim("The hub answered HTTP {$status}: " . substr((string) wp_remote_retrieve_body($response), 0, self::MAX_RESPONSE_LENGTH), ': '));
    }
}
