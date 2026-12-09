<div align="center">

<a href="https://www.kr-design.pl"><img src=".github/kr-design.png" alt="KR Design" width="88"></a>

# WP Tools for ISPConfig

[![CI](https://github.com/dawidryba/ispconfig-wp-tools/actions/workflows/ci.yml/badge.svg)](https://github.com/dawidryba/ispconfig-wp-tools/actions/workflows/ci.yml)
[![License: BSD-3-Clause](https://img.shields.io/badge/license-BSD--3--Clause-blue)](LICENSE)
![ISPConfig](https://img.shields.io/badge/ISPConfig-3.3%2B-1e73be)
![PHP](https://img.shields.io/badge/PHP-7.4%20%E2%80%93%208.5-777bb4?logo=php&logoColor=white)
![WordPress](https://img.shields.io/badge/WordPress-WP--CLI-21759b?logo=wordpress&logoColor=white)
<br>
![Debian](https://img.shields.io/badge/Debian-12%20%7C%2013-a81d33?logo=debian&logoColor=white)
![Ubuntu](https://img.shields.io/badge/Ubuntu-22.04%20%7C%2024.04%20%7C%2026.04-e95420?logo=ubuntu&logoColor=white)
![Languages](https://img.shields.io/badge/panel-EN%20%7C%20PL%20%7C%20DE-555)

</div>

WordPress maintenance with WP-CLI from the ISPConfig panel, under **Sites → WordPress → WP-CLI**.

- **Discovery** – every 6 hours the web server finds WordPress installations in each website (`web/` and up to two
  folders below, e.g. `web/blog`, Bedrock `web/web/wp`).
- **Update check** – WordPress core, plugins and themes, with the new versions. The core version is also compared with
  api.wordpress.org, so a plugin hiding updates or a broken site does not hide an outdated WordPress. Sites that fail
  to load are checked again with plugins and themes disabled, and the error is shown.
- **Dashboard alerts** – a warning on the ISPConfig dashboard of the site owner (and administrators) when new updates
  appear, linked to the site. Uses ISPConfig's own `sys_message`, so users dismiss alerts the usual way.
- **Actions** – one click: check now, update WordPress (plus database upgrade), update all plugins or themes, update a
  single plugin or theme, update translations, verify checksums against wordpress.org, flush object cache, run due
  cron events, leave maintenance mode.
- **WP-CLI command** (administrators) – any `wp` command for a site, with output.
- **History** – every task with user, status and output, kept for 90 days.

## How it fits into ISPConfig

- ISPConfig 3.3 extension; pages use listform, ISPConfig permissions (`{AUTHSQL}`), CSRF tokens and language files
  (English, Polish, German).
- Tasks are queued in the panel and executed by the web server through ISPConfig's `sys_remoteaction` (within a
  minute), so multi-server setups work.
- WP-CLI runs as the website's Linux user (`runuser -u webN`) with the PHP CLI version of the site, a clean
  environment, `--path` fixed to the installation and a 10 minute time limit.

## Requirements

- ISPConfig 3.3 or newer on Debian/Ubuntu, `runuser`, `timeout` and `curl` (standard on these systems).
- Internet access to download WP-CLI (`raw.githubusercontent.com`) during installation.

## Installation

From **System → Extensions** or from git on each web server:

```sh
git clone https://github.com/dawidryba/ispconfig-wp-tools.git /root/ispconfig-wp-tools
php /root/ispconfig-wp-tools/bin/install-local.php
```

The installer downloads `wp-cli.phar` to `/var/lib/ispconfig-wptools/` and checks its SHA-512. Running it again
updates the extension and WP-CLI.

## Documentation

- [Usage](docs/usage.md)
- [Architecture](docs/architecture.md)
- [Security](docs/security.md)
- [Troubleshooting](docs/troubleshooting.md)
- [Development and packaging](docs/development.md)

## License

BSD 3-Clause, see [LICENSE](LICENSE).

---

<p align="center">
  <a href="https://www.kr-design.pl"><img src=".github/kr-design.png" alt="KR Design" width="40"></a><br>
  Made by <a href="https://www.kr-design.pl">KR Design</a><br>
  More ISPConfig extensions:
  <a href="https://github.com/dawidryba/ispconfig-redis">Redis</a> ·
  <a href="https://github.com/dawidryba/ispconfig-site-tools">Site Tools</a> ·
  <a href="https://github.com/dawidryba/ispconfig-mail-insights">Mail Insights</a>
</p>
