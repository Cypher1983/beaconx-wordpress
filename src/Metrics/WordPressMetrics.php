<?php

namespace WatchTowerX\BeaconXWP\Metrics;

use WatchTowerX\BeaconXWP\Support\Log;

/**
 * The report's `wordpress` key, which BeaconX for Laravel does not have:
 * versions, available updates and overdue WP-Cron events.
 *
 * Updates come from the results WordPress itself keeps and refreshes twice a
 * day. Collecting a report never asks wordpress.org.
 */
class WordPressMetrics
{
    /**
     * WP-Cron runs when the site gets a visit, so an event a little past its
     * time is normal.
     */
    private const OVERDUE_AFTER_SECONDS = 600;

    public function collect(): array
    {
        $version = (string) get_bloginfo('version');

        return [
            'version' => $version,
            'plugin_version' => BEACONX_WP_VERSION,
            'multisite' => is_multisite(),
            'core_update' => $this->attempt('Failed to read the WordPress update', function () use ($version) {
                return self::coreUpdate(get_site_transient('update_core'), $version);
            }, null),
            'plugins' => $this->attempt('Failed to list the plugins', function () {
                return $this->plugins();
            }, []),
            'themes' => $this->attempt('Failed to list the themes', function () {
                return $this->themes();
            }, []),
            'cron_overdue' => $this->attempt('Failed to count overdue WP-Cron events', function () {
                return self::overdue(_get_cron_array() ?: [], time());
            }, null),
        ];
    }

    private function plugins(): array
    {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $updates = get_site_transient('update_plugins');
        $plugins = [];

        foreach (get_plugins() as $file => $plugin) {
            $version = (string) ($plugin['Version'] ?? '');
            $plugins[] = [
                'slug' => self::pluginSlug($file),
                'name' => (string) ($plugin['Name'] ?? ''),
                'version' => $version === '' ? null : $version,
                // Counts plugins active for a whole network too
                'active' => is_plugin_active($file),
                'update' => self::newer($updates->response[$file]->new_version ?? null, $version),
            ];
        }

        return self::sorted($plugins);
    }

    private function themes(): array
    {
        $updates = get_site_transient('update_themes');
        // A child theme uses its parent's files, so both are active
        $active = [get_stylesheet(), get_template()];
        $themes = [];

        foreach (wp_get_themes() as $slug => $theme) {
            $version = (string) $theme->get('Version');
            $themes[] = [
                'slug' => (string) $slug,
                'name' => (string) $theme->get('Name'),
                'version' => $version === '' ? null : $version,
                'active' => in_array((string) $slug, $active, true),
                'update' => self::newer($updates->response[$slug]['new_version'] ?? null, $version),
            ];
        }

        return self::sorted($themes);
    }

    /**
     * "akismet/akismet.php" is akismet; "hello.php" is hello.
     */
    public static function pluginSlug(string $file): string
    {
        $directory = dirname($file);

        return $directory === '.' ? basename($file, '.php') : $directory;
    }

    /**
     * The newest WordPress version offered, or null if there is none.
     *
     * @param mixed $updates The update_core transient
     */
    public static function coreUpdate($updates, string $installed): ?string
    {
        $newest = null;

        foreach (is_object($updates) && is_array($updates->updates ?? null) ? $updates->updates : [] as $offer) {
            $newest = self::newer($offer->version ?? $offer->current ?? null, $newest ?? $installed) ?? $newest;
        }

        return $newest;
    }

    /**
     * How many scheduled events are past their time.
     *
     * @param array $events By time, then hook, then arguments
     */
    public static function overdue(array $events, int $now): int
    {
        $overdue = 0;

        foreach ($events as $time => $hooks) {
            if (is_int($time) && is_array($hooks) && $time < $now - self::OVERDUE_AFTER_SECONDS) {
                $overdue += array_sum(array_map('count', array_filter($hooks, 'is_array')));
            }
        }

        return $overdue;
    }

    /**
     * $offered if it is newer: just after an update, WordPress still keeps
     * the old offer.
     *
     * @param mixed $offered
     */
    private static function newer($offered, string $installed): ?string
    {
        return is_string($offered) && version_compare($offered, $installed, '>') ? $offered : null;
    }

    /**
     * In a fixed order, so an unchanged site sends an unchanged list.
     */
    private static function sorted(array $extensions): array
    {
        usort($extensions, function (array $a, array $b) {
            return strcmp($a['slug'], $b['slug']);
        });

        return $extensions;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    private function attempt(string $message, callable $metric, $default)
    {
        try {
            return $metric();
        } catch (\Throwable $e) {
            Log::warn($message, $e);

            return $default;
        }
    }
}
