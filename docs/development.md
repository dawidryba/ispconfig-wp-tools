# Development and packaging

## Layout

```
wptools/            extension package (what the marketplace installs)
  install/            installer.php, file.list, schema.sql, drop.sql
  server/             WP-CLI helpers, cron job, plugin
  interface/          panel pages, list, templates, menu, languages
  tables.php          tables announced to the server through the datalog
  version
bin/build.sh          builds dist/wptools-<version>.pkg
bin/install-local.php installs or updates from a checkout
tests/run.php         unit checks for argument and output parsing, alerts, discovery
tests/render-page.php renders a panel page from the CLI with a fake session (CSRF=1 adds a test token)
```

## Tests

```sh
php tests/run.php
docker run --rm -v "$PWD":/app -w /app php:7.4-cli php tests/run.php
```

Render a page on a test server as admin or as a client group:

```sh
cd /usr/local/ispconfig/interface/web/sites
php /root/ispconfig-wp-tools/tests/render-page.php wptools_install.php admin 'id=1'
```

## Release

1. Bump `wptools/version` (no trailing newline) and `CHANGELOG.md`.
2. `./bin/build.sh` → `dist/wptools-<version>.pkg` and `dist/wptools.pkg`.
3. Attach both to a GitHub release.

The package is a zip with a top-level `wptools/` directory, as expected by ISPConfig's extension installer.
Marketplace listing is handled by ISPConfig UG; send them the package, the name **WP Tools**, the description from the
README, the license (BSD-3-Clause) and the repository URL.
