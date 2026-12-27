<?php

namespace WatchTowerX\BeaconXWP;

/**
 * Keeps two reports of one site from running at once, e.g. when the hub is
 * slow and the next minute's run starts. A MySQL named lock: only one
 * connection can hold it, and a crashed run releases it by disconnecting.
 */
class Lock
{
    /**
     * False only if another run holds the lock. Without an answer from the
     * database the report goes ahead, as it is then most needed.
     */
    public static function acquire(): bool
    {
        global $wpdb;

        return (string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', self::name())) !== '0';
    }

    public static function release(): void
    {
        global $wpdb;

        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', self::name()));
    }

    /**
     * Lock names are shared by the whole server, so each site needs its own.
     */
    private static function name(): string
    {
        global $wpdb;

        return 'beaconx_' . md5(DB_NAME . '|' . $wpdb->base_prefix);
    }
}
