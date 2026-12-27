# BeaconX for WordPress

A WordPress plugin that reports the health of a site and its server to a
WatchTowerX hub. For Laravel applications, use
[BeaconX](https://github.com/Cypher1983/beaconx) instead.

> **In development.** The plugin can collect system metrics, but does not send
> anything yet.

## Requirements

- WordPress 5.9 or later
- PHP 7.4 or later

## Installation

1. Copy this repository to `wp-content/plugins/beaconx-wordpress`.
2. Add the settings below to `wp-config.php`.
3. Activate **BeaconX for WordPress** under Plugins.

Composer is only needed for development.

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
| `WATCHTOWER_DISK_PATH` | the WordPress directory | A path on the disk to report |

The settings are not stored in the database, so database backups never contain
the token.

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

## Development

```bash
composer install
composer test
```

The parsers in `src/Metrics/System` are adapted from
[BeaconX](https://github.com/Cypher1983/beaconx), so a fix to one may be needed
in both.

## License

[MIT](LICENSE)
