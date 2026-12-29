# BeaconX for WordPress

A WordPress plugin that reports the health of a site and its server to a
WatchTowerX hub. For Laravel applications, use
[BeaconX](https://github.com/Cypher1983/beaconx) instead.

## Requirements

- WordPress 5.9 or later
- PHP 7.4 or later

## Installation

1. In WatchTowerX, add the site, switch on **BeaconX Monitoring** and copy its
   API token.
2. Add the settings below to `wp-config.php`.
3. Download
   [beaconx-wordpress.zip](https://github.com/Cypher1983/beaconx-wordpress/releases/latest/download/beaconx-wordpress.zip),
   upload it under Plugins > Add New > Upload Plugin, and activate it. With
   WP-CLI, run `wp plugin install <the zip's address> --activate`.
4. Check the report, then send one. This needs [WP-CLI](https://wp-cli.org/):

   ```bash
   wp beacon transmit --dry-run
   wp beacon transmit
   ```

5. Send one every minute from the server's crontab, as the user that owns the
   site's files:

   ```cron
   * * * * * cd /path/to/wordpress && wp beacon transmit --quiet
   ```

Use that zip, not GitHub's "Source code" download: its folder has another name,
so WordPress would see another plugin.

To update, upload the new version's zip the same way and choose to replace the
current one. WordPress does not offer updates by itself.

### Without a crontab

If the host offers no crontab, or no WP-CLI, let WP-Cron send the reports:

```php
define('WATCHTOWER_WP_CRON', true);
```

WP-Cron runs only when the site gets a visit, so a quiet site reports late, and
the hub may alert that it is silent. Raise the site's silence threshold in the
hub, or have an uptime monitor open the site every minute. Use either this or
the crontab, not both.

On a multisite network, the main site sends one report for the whole network.

## Configuration

Add these to `wp-config.php`, above the line `/* That's all, stop editing! */`:

```php
define('WATCHTOWER_HUB_URL', 'https://your-hub.example/v1/report');
define('WATCHTOWER_API_TOKEN', 'your-token');
```

| Constant | Default | Description |
|---|---|---|
| `WATCHTOWER_HUB_URL` | none | The hub's report URL |
| `WATCHTOWER_API_TOKEN` | none | The site's API token from the hub |
| `WATCHTOWER_VERIFY_SSL` | `true` | Verify the hub's TLS certificate. Set to `false` only for a self-signed hub |
| `WATCHTOWER_ALLOW_INSECURE_HUB` | `false` | Allow a hub URL that is not `https://`. The token is then sent unencrypted |
| `WATCHTOWER_RETRIES` | `2` | Times to try again, 0 to 5, when the hub is unreachable, overloaded or fails |
| `WATCHTOWER_WP_CRON` | `false` | Send a report every minute through WP-Cron, for hosts [without a crontab](#without-a-crontab) |
| `WATCHTOWER_DISK_PATH` | the WordPress directory | A path on the disk to report |
| `WATCHTOWER_DB_USER` | the site's own login | A database login with more privileges, for [server-wide metrics](#monitoring-login) |
| `WATCHTOWER_DB_PASSWORD` | none | Its password |
| `WATCHTOWER_DB_TIMEOUT` | `5` | Seconds to wait for a database connection, and for each query |

The settings are not stored in the database, so database backups never contain
the token.

The token goes only to the hub URL: redirects are not followed, and a URL that
is not `https://` is refused. Failures are written to the PHP error log, each
kind at most once an hour.

### Troubleshooting

| Error | Meaning |
|---|---|
| `HTTP 401` | The token is wrong, or **BeaconX Monitoring** is off for the site in WatchTowerX. The hub's log says which |
| `HTTP 301`, `302` or `308` | The hub URL redirects. Use the address it ends at |
| `Cannot reach the hub` | The host blocks outgoing requests, or the hub's certificate is not trusted |

## Metrics

### System

| Key | Description | Needs |
|---|---|---|
| `disk`, `disk_total_gb` | Percentage in use and size (GiB) of the disk holding WordPress | |
| `ram`, `ram_total_mb` | Percentage in use and size of the memory | `/proc/meminfo` |
| `cpu` | CPU usage in percent, measured over half a second | `/proc/stat` |
| `cpu_cores` | Logical CPUs of the host | `/proc/cpuinfo` |
| `load_avg` | 1, 5 and 15 minute load averages | Not on Windows |
| `uptime` | Seconds since the server started | `/proc/uptime` |
| `network` | Bytes received and sent since boot, in total and per interface | Linux |
| `disk_io` | Reads and writes per second, in total and per disk | Linux, `iostat` (package `sysstat`) and `shell_exec` |
| `updates` | Pending OS and security updates, and whether a reboot is required | Ubuntu; Debian for the reboot only |

On Windows, memory, CPU and uptime come from PowerShell, which needs
`shell_exec`.

Shared hosts often block some of these. `disk`, `ram`, `cpu`, `uptime` and the
sizes are then `null`, so a blocked value is never mistaken for a real zero;
`network` and `disk_io` are `0` with an empty list.

### Database

Tested on MySQL 5.7 and 8.4, and MariaDB 10.6 and 11. BeaconX opens its own
connection with the login in `wp-config.php`, so its timeouts never affect the
site's queries.

| Key | Description | Needs |
|---|---|---|
| `status`, `error`, `latency_ms` | Whether the server answers within 3 seconds, and how fast | |
| `driver`, `server_version` | `mysql` or `mariadb`, and its version | |
| `connections_active`, `connections_max`, `connections_used_pct` | Open connections against the limit | |
| `aborted_connections`, `thread_cache_hit_ratio` | Failed connection attempts since start-up, and how often a thread was reused | |
| `slow_queries` | Slow queries since the last report | |
| `full_table_scans`, `tmp_tables_to_disk_pct` | Joins and scans without an index, and temporary tables written to disk, since start-up | |
| `buffer_pool_hit_ratio` | InnoDB reads served from memory | |
| `row_lock_waits`, `row_lock_avg_wait_ms` | Waits for a row lock since start-up | |
| `size_mb`, `largest_tables`, `table_fragmentation_mb`, `tables_without_pk` | The site's tables, read every 15 minutes | |
| `long_running_queries`, `waiting_queries` | Queries running over 10 seconds, and waiting; without the login below, only the site's own | Monitoring login |
| `deadlocks` | Deadlocks since the last report | Monitoring login on MySQL |
| `locks`, `oldest_open_txn_seconds`, `undo_history_length` | Locks held and open transactions | Monitoring login |
| `replication_lag_seconds`, `binlog_disk_usage_mb` | Replication and binary logs, where used | Monitoring login |
| `unused_indexes` | Indexes not used since start-up, read every 15 minutes | Monitoring login |

A value the login may not read is `null`. The report also has the keys that
only PostgreSQL and SQL Server fill in BeaconX for Laravel; they are always
empty here.

#### Monitoring login

Optional, and only possible where you manage the database server. Run as an
administrator, with your own password and with the web server's host in place
of `localhost` if the database is on another machine:

```sql
CREATE USER 'beacon_monitor'@'localhost' IDENTIFIED BY 'a-strong-password';
GRANT PROCESS, REPLICATION CLIENT ON *.* TO 'beacon_monitor'@'localhost';
GRANT SELECT ON performance_schema.* TO 'beacon_monitor'@'localhost';
GRANT SELECT, EXECUTE ON sys.* TO 'beacon_monitor'@'localhost';
```

On MariaDB, reading the replication lag also needs
`GRANT REPLICA MONITOR ON *.* TO 'beacon_monitor'@'localhost';`.

Then add it to `wp-config.php`:

```php
define('WATCHTOWER_DB_USER', 'beacon_monitor');
define('WATCHTOWER_DB_PASSWORD', 'a-strong-password');
```

This login cannot read the site's tables, but it can see the text of queries
while they run. BeaconX reports only counts, never query text. If the login
fails, BeaconX uses the site's own and logs a warning.

### Security

| Key | Description |
|---|---|
| `ssl_expiry` | Seconds until the site's certificate expires; `null` without https |
| `file_permissions` | Whether `wp-config.php`, `wp-content` and the uploads directory exist and can be read and written. Their contents are never sent |
| `debug_mode` | Whether visitors see errors: `WP_DEBUG` with `WP_DEBUG_DISPLAY`. Debugging to a log only does not count |
| `maintenance_mode` | Whether WordPress is in maintenance mode |

### Other sections

| Key | Description |
|---|---|
| `identity`, `meta` | The site's title, the server's hostname, `WP_ENVIRONMENT_TYPE`, and when and how long the report was collected |
| `cache` | `database`, `redis` ([Redis Object Cache](https://wordpress.org/plugins/redis-cache/), with its size, hits, misses and version) or `external` for any other object cache |
| `logs` | Size in bytes of `debug.log` and `error_log` files |
| `runtime` | PHP, operating system and kernel versions |
| `wordpress` | See below |

### WordPress

| Key | Description |
|---|---|
| `version`, `plugin_version`, `multisite` | WordPress's and this plugin's versions, and whether the site is a network |
| `core_update` | The newer WordPress version available, or `null` |
| `plugins`, `themes` | Each one's name, version, whether it is active, and the newer version available, or `null` |
| `cron_overdue` | WP-Cron events more than 10 minutes past their time. A number that stays high means WP-Cron is not running |

Updates come from the check WordPress itself does twice a day; a report never
contacts wordpress.org.

## Development

```bash
composer install
composer test
```

The database tests are skipped unless `DB_INTEGRATION_HOST` names a server.
They log in as `root` and create a database and two users, so use a throwaway
one:

```bash
docker run -d --rm -p 3306:3306 -e MYSQL_ROOT_PASSWORD=root mysql:8.4
DB_INTEGRATION_HOST=127.0.0.1 DB_INTEGRATION_PASSWORD=root composer test:integration
```

The parsers in `src/Metrics/System` are adapted from
[BeaconX](https://github.com/Cypher1983/beaconx), so a fix to one may be needed
in both.

### Releasing

Set the version in the header and the constant of `beaconx-wordpress.php`, merge
that, then publish a GitHub release tagged `v` plus the version. A workflow
attaches the zip, and fails if the two differ.

## License

[MIT](LICENSE)
