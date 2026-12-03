# Architecture

```
panel (master)                          web server
sites/wptools_install.php               server.php (every minute)
  INSERT wptools_job (pending)            processActions → wptools_plugin::run_job
  INSERT sys_remoteaction wptools_job ──>   runuser -u webN … php wp-cli.phar --path=… <args>
                                            wptools::check → wptools_install, sys_message
                                        cron.php: cron.d/600-wptools (every 6 hours)
                                            discover installations → wptools::check each
```

## Files

| Package path | Installed to |
| --- | --- |
| `server/lib/wptools.inc.php` | `server/lib/classes/` – argument parsing, WP-CLI output parsing, run and check |
| `server/cron.d/600-wptools.inc.php` | `server/lib/classes/cron.d/` – discovery, checks, cleanup |
| `server/plugins/wptools_plugin.inc.php` | `server/plugins-enabled/` – runs queued tasks |
| `interface/web/sites/…` | list, site page, templates, menu, languages |

## Tables

- `wptools_install` – one row per installation (website + folder): versions, update counts, plugins and themes as
  JSON, last check error, alert signature. `sys_groupid` is copied from the website, so `{AUTHSQL}` applies.
- `wptools_job` – queued and finished tasks with output (64 KB max), kept for 90 days.

Installations that disappear (site deleted, WordPress removed) are deleted with their tasks and alerts at the next
check.

## Running WP-CLI

```
runuser -u webN -- env -i HOME=<site>/tmp PATH=… WP_CLI_CACHE_DIR=<site>/tmp/.wp-cli-cache \
  timeout -k 10 600 <php> -d memory_limit=512M /var/lib/ispconfig-wptools/wp-cli.phar \
  --path=<site>/web/<folder> --no-color <args> </dev/null
```

PHP CLI: `server_php.php_cli_binary` of the site's PHP version, else `/usr/bin/phpX.Y` derived from its FPM pool
folder, else `/usr/bin/php`. Arguments are passed with `escapeshellarg`.

## Alerts

`sys_message` rows with relation `wptools:<install_id>`, owner and group of the website, state `warning`. A signature
(md5 of all pending `name@version` updates) prevents repeated alerts for the same updates.
