# BeaconX for WordPress

A WordPress plugin that reports the health of a site and its server to a
WatchTowerX hub. For Laravel applications, use
[BeaconX](https://github.com/Cypher1983/beaconx) instead.

> **In development.** The plugin installs and reads its settings, but does not
> collect or send anything yet.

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

The settings are not stored in the database, so database backups never contain
the token.

## Development

```bash
composer install
composer test
```

## License

[MIT](LICENSE)
