<?php

// Stand-ins for the WordPress functions and constants the classes use

define('ABSPATH', __DIR__ . '/');
define('WP_CONTENT_DIR', __DIR__ . '/wp-content');
define('DB_HOST', '127.0.0.1:1');
define('DB_USER', 'nobody');
define('DB_PASSWORD', '');
define('DB_NAME', 'none');

$GLOBALS['beaconx_test_transients'] = [];
$GLOBALS['beaconx_test_options'] = ['blogname' => 'Tom &amp; Jerry&#039;s'];

function get_transient(string $key)
{
    return $GLOBALS['beaconx_test_transients'][$key] ?? false;
}

function set_transient(string $key, $value, int $expiration = 0): bool
{
    $GLOBALS['beaconx_test_transients'][$key] = $value;

    return true;
}

class WP_Error
{
    /** @var string */
    private $message;

    public function __construct(string $code, string $message)
    {
        $this->message = $message;
    }

    public function get_error_message(): string
    {
        return $this->message;
    }
}

function is_wp_error($value): bool
{
    return $value instanceof WP_Error;
}

// Answers with the next of $GLOBALS['beaconx_test_responses'] and records the request
function wp_remote_post(string $url, array $args)
{
    $GLOBALS['beaconx_test_requests'][] = ['url' => $url] + $args;

    return array_shift($GLOBALS['beaconx_test_responses']);
}

function wp_remote_retrieve_response_code(array $response): int
{
    return $response['code'];
}

function wp_remote_retrieve_body(array $response): string
{
    return $response['body'] ?? '';
}

$GLOBALS['wpdb'] = new class {
    /** @var string */
    public $base_prefix = 'wp_';

    /** @var string|null What GET_LOCK answers */
    public $lock = '1';

    /** @var list<string> */
    public $queries = [];

    public function prepare(string $sql, string $value): string
    {
        return str_replace('%s', "'{$value}'", $sql);
    }

    public function get_var(string $sql): ?string
    {
        $this->queries[] = $sql;

        return $this->lock;
    }
};

$GLOBALS['beaconx_test_events'] = [];

function add_filter(string $hook, callable $callback): void
{
}

function add_action(string $hook, callable $callback): void
{
}

function register_deactivation_hook(string $file, callable $callback): void
{
}

function is_main_site(): bool
{
    return true;
}

function wp_next_scheduled(string $hook)
{
    return $GLOBALS['beaconx_test_events'][$hook] ?? false;
}

function wp_schedule_event(int $time, string $interval, string $hook): void
{
    $GLOBALS['beaconx_test_events'][$hook] = $time;
}

function wp_clear_scheduled_hook(string $hook): void
{
    unset($GLOBALS['beaconx_test_events'][$hook]);
}

function get_option(string $name, $default = false)
{
    return $GLOBALS['beaconx_test_options'][$name] ?? $default;
}

function get_bloginfo(string $show = ''): string
{
    return $show === 'version' ? '6.8.1' : '';
}

function home_url(): string
{
    return 'http://site.test';
}

function wp_get_environment_type(): string
{
    return 'staging';
}

function wp_get_upload_dir(): array
{
    return ['basedir' => WP_CONTENT_DIR . '/uploads'];
}

function wp_using_ext_object_cache(): bool
{
    return false;
}

$GLOBALS['beaconx_test_site_transients'] = [];

function get_site_transient(string $key)
{
    return $GLOBALS['beaconx_test_site_transients'][$key] ?? false;
}

function is_multisite(): bool
{
    return false;
}

function get_plugins(): array
{
    return [
        'hello.php' => ['Name' => 'Hello Dolly', 'Version' => '1.7.2'],
        'akismet/akismet.php' => ['Name' => 'Akismet', 'Version' => '5.3'],
    ];
}

function is_plugin_active(string $file): bool
{
    return $file === 'akismet/akismet.php';
}

function wp_get_themes(): array
{
    $theme = function (string $name, string $version) {
        return new class(['Name' => $name, 'Version' => $version]) {
            /** @var array<string, string> */
            private $headers;

            public function __construct(array $headers)
            {
                $this->headers = $headers;
            }

            public function get(string $header): string
            {
                return $this->headers[$header];
            }
        };
    };

    return ['parent' => $theme('Parent', '2.0'), 'child' => $theme('Child', '1.0'), 'other' => $theme('Other', '3.0')];
}

function get_stylesheet(): string
{
    return 'child';
}

function get_template(): string
{
    return 'parent';
}

function _get_cron_array(): array
{
    return [];
}
