<?php

namespace WatchTowerX\BeaconXWP;

/**
 * The plugin's settings, from WATCHTOWER_* constants in wp-config.php. They
 * are not stored in the database, where other plugins and backups could
 * expose the token.
 */
class Config
{
    /** Setting name => wp-config.php constant */
    private const CONSTANTS = [
        'hub_url' => 'WATCHTOWER_HUB_URL',
        'token' => 'WATCHTOWER_API_TOKEN',
        'verify_ssl' => 'WATCHTOWER_VERIFY_SSL',
        'allow_insecure_hub' => 'WATCHTOWER_ALLOW_INSECURE_HUB',
        'retries' => 'WATCHTOWER_RETRIES',
        'wp_cron' => 'WATCHTOWER_WP_CRON',
        'disk_path' => 'WATCHTOWER_DISK_PATH',
        'db_user' => 'WATCHTOWER_DB_USER',
        'db_password' => 'WATCHTOWER_DB_PASSWORD',
        'db_timeout' => 'WATCHTOWER_DB_TIMEOUT',
    ];

    /** @var array<string, mixed> */
    private $values;

    /**
     * @param array<string, mixed> $values
     */
    public function __construct(array $values)
    {
        $this->values = $values;
    }

    public static function fromConstants(): self
    {
        $values = [];

        foreach (self::CONSTANTS as $name => $constant) {
            if (defined($constant)) {
                $values[$name] = constant($constant);
            }
        }

        return new self($values);
    }

    public function hubUrl(): ?string
    {
        return $this->text('hub_url');
    }

    public function token(): ?string
    {
        return $this->text('token');
    }

    /**
     * Whether to verify the hub's TLS certificate; off only for self-signed hubs.
     */
    public function verifySsl(): bool
    {
        return $this->flag('verify_ssl', true);
    }

    /**
     * Whether the token may be sent to a hub URL that is not https://.
     */
    public function allowInsecureHub(): bool
    {
        return $this->flag('allow_insecure_hub', false);
    }

    /**
     * How often to try again when the hub is unreachable or overloaded.
     */
    public function retries(): int
    {
        $retries = $this->values['retries'] ?? null;

        return is_numeric($retries) && $retries >= 0 ? min((int) $retries, 5) : 2;
    }

    /**
     * Whether to send reports through WP-Cron, for hosts without a crontab.
     */
    public function wpCron(): bool
    {
        return $this->flag('wp_cron', false);
    }

    /**
     * A path on the disk to report; WordPress's own directory by default,
     * so a container reports its mounted volume rather than its root.
     */
    public function diskPath(): string
    {
        return $this->text('disk_path') ?? ABSPATH;
    }

    /**
     * A database login with more privileges than the site's, for server-wide
     * metrics; null to use the site's own.
     */
    public function dbUser(): ?string
    {
        return $this->text('db_user');
    }

    public function dbPassword(): string
    {
        $password = $this->values['db_password'] ?? '';

        // Not trimmed: spaces may be part of it
        return is_string($password) ? $password : '';
    }

    /**
     * Seconds to wait for a database connection, and for each query.
     */
    public function dbTimeout(): int
    {
        $timeout = $this->values['db_timeout'] ?? null;

        return is_numeric($timeout) && $timeout >= 1 ? (int) $timeout : 5;
    }

    private function text(string $name): ?string
    {
        $value = $this->values[$name] ?? null;
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : $value;
    }

    /**
     * Accepts true/false and the strings 'true', 'false', '1', '0', 'on',
     * 'off', 'yes' and 'no'. Anything else, an empty string included, gives
     * the default, so a typo never weakens security.
     */
    private function flag(string $name, bool $default): bool
    {
        $value = $this->values[$name] ?? $default;

        if (is_bool($value)) {
            return $value;
        }

        if (!is_scalar($value) || trim((string) $value) === '') {
            return $default;
        }

        $flag = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $flag === null ? $default : $flag;
    }
}
