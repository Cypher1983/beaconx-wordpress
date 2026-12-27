<?php

namespace WatchTowerX\BeaconXWP\Metrics;

use WatchTowerX\BeaconXWP\Support\Log;

/**
 * The report's `security` key: certificate, file permissions, debug and
 * maintenance mode. File contents are never reported.
 */
class SecurityMetrics
{
    private const CERTIFICATE_TIMEOUT_SECONDS = 5;

    /** WordPress ignores a .maintenance file older than this */
    private const MAINTENANCE_SECONDS = 600;

    public function collect(): array
    {
        return [
            'ssl_expiry' => $this->certificateSecondsLeft(home_url()),
            'file_permissions' => self::permissions([
                'wp-config.php' => self::configFile(ABSPATH),
                'wp-content' => WP_CONTENT_DIR,
                'uploads' => (string) (wp_get_upload_dir()['basedir'] ?? WP_CONTENT_DIR . '/uploads'),
            ]),
            'debug_mode' => self::showsErrors(
                defined('WP_DEBUG') && WP_DEBUG,
                defined('WP_DEBUG_DISPLAY') ? WP_DEBUG_DISPLAY : true,
                (string) ini_get('display_errors')
            ),
            'maintenance_mode' => self::inMaintenance(ABSPATH . '.maintenance', time()),
        ];
    }

    /**
     * Whether visitors can see errors. WP_DEBUG that only writes to a log is
     * a normal way to run a site, so it does not count.
     *
     * @param mixed $display WP_DEBUG_DISPLAY; null leaves it to php.ini
     */
    public static function showsErrors(bool $debug, $display, string $displayErrors): bool
    {
        if (!$debug) {
            return false;
        }

        return $display === null ? filter_var($displayErrors, FILTER_VALIDATE_BOOLEAN) : (bool) $display;
    }

    public static function inMaintenance(string $file, int $now): bool
    {
        $contents = @is_file($file) ? @file_get_contents($file) : false;
        if ($contents === false) {
            return false;
        }

        // WordPress writes "$upgrading = <time>;". Without one, a person or a
        // plugin made the file and means it
        return preg_match('/\$upgrading\s*=\s*(\d+)/', $contents, $match) !== 1
            || $now - (int) $match[1] < self::MAINTENANCE_SECONDS;
    }

    /**
     * @param array<string, string> $paths
     * @return array<string, array<string, bool>>
     */
    public static function permissions(array $paths): array
    {
        return array_map(function (string $path) {
            return @file_exists($path)
                ? ['exists' => true, 'writable' => @is_writable($path), 'readable' => @is_readable($path)]
                : ['exists' => false];
        }, $paths);
    }

    /**
     * wp-config.php may also be one directory above WordPress.
     */
    public static function configFile(string $root): string
    {
        $above = dirname($root) . '/wp-config.php';

        return !@is_file($root . 'wp-config.php') && @is_file($above) ? $above : $root . 'wp-config.php';
    }

    /**
     * Seconds until the site's certificate expires, negative once it has;
     * null for a site without https or a certificate that cannot be read.
     */
    private function certificateSecondsLeft(string $url): ?int
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';
        if ($host === '' || strtolower($parts['scheme'] ?? '') !== 'https' || !function_exists('openssl_x509_parse')) {
            return null;
        }

        try {
            // Not verified, so that an expired certificate is still read
            $context = stream_context_create(['ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ]]);
            $socket = @stream_socket_client(
                "ssl://{$host}:" . ($parts['port'] ?? 443),
                $errorCode,
                $error,
                self::CERTIFICATE_TIMEOUT_SECONDS,
                STREAM_CLIENT_CONNECT,
                $context
            );
            if ($socket === false) {
                return null;
            }

            $certificate = stream_context_get_params($socket)['options']['ssl']['peer_certificate'] ?? null;
            fclose($socket);
            $details = $certificate === null ? false : openssl_x509_parse($certificate);

            return isset($details['validTo_time_t']) ? $details['validTo_time_t'] - time() : null;
        } catch (\Throwable $e) {
            Log::warn('Failed to check the SSL certificate', $e);

            return null;
        }
    }
}
