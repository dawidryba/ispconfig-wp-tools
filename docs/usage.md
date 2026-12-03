# Usage

**Sites → WordPress → WP-CLI** lists all WordPress installations the user may see, sites with pending updates first.
Open a site for details.

## Site page

- Address, folder, WordPress version and the new version, number of plugin and theme updates, time of the last check.
- If WordPress failed to load during the check (fatal error in a plugin or theme, database error), the error is shown.
  Plugins and themes are then read with plugins and themes disabled; if even that fails, only the WordPress version is
  known (read from the files) and compared with the latest release.
- Plugins and themes with status, version and new version. Users who may change the website get an **Update** button
  for each item with an update.

## Actions

Available to users with update permission on the website (client, reseller, administrator):

| Action | WP-CLI |
| --- | --- |
| Check now | `option get siteurl`, `core version`, `core check-update`, `plugin list`, `theme list`; latest release from api.wordpress.org |
| Update WordPress | `core update`, then `core update-db` |
| Update all plugins / themes | `plugin update --all` / `theme update --all` |
| Update plugin / theme | `plugin update <name>` / `theme update <name>` |
| Update translations | `language core update`, `language plugin update --all`, `language theme update --all` |
| Verify checksums | `core verify-checksums`, `plugin verify-checksums --all` |
| Flush object cache | `cache flush` |
| Run due cron events | `cron event run --due-now` |
| Leave maintenance mode | `maintenance-mode deactivate` |

A task starts on the web server within a minute; the page reloads every 15 seconds while a task waits or runs. Only one
task per site runs at a time. After every task the site is checked again.

Updates are not reversible from the panel. Make a backup first (ISPConfig backups or a plugin).

## WP-CLI command

Administrators can run any command, written without `wp` and `--path`, for example `option get home`,
`user list --role=administrator`, `search-replace http://old https://new --dry-run`. Arguments are split like in a shell
(quotes work) but no shell is involved. Not allowed because they are interactive or would leave the site:
`shell`, `server`, `cli`, `package`, `db cli`, `--path`, `--ssh`, `--http`.

## Alerts

When a check finds updates that differ from the last alert, a warning appears on the dashboard of the site owner and
administrators, in the owner's panel language, with a link to the site. It is replaced when the set of updates changes
and hidden when everything is up to date.
