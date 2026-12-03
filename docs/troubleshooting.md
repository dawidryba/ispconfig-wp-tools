# Troubleshooting

**No sites listed** – wait for the first run (up to 6 hours, or at install) or check the job:
`mysql dbispconfig -e "SELECT * FROM sys_cron WHERE name = 'cronjob_wptools'"`. The server must be a web server in
ISPConfig, the website active, WordPress in `web/` or at most two folders below.

**"wp-cli.phar is missing"** in **Monitor → System log** – the installer could not download WP-CLI. Check access to
`raw.githubusercontent.com` and run `php /root/ispconfig-wp-tools/bin/install-local.php` again.

**Task stays "Waiting"** – tasks are run by `server.php` from root's crontab every minute. Check
`SELECT * FROM sys_remoteaction WHERE action_type = 'wptools_job' ORDER BY action_id DESC LIMIT 5`. A task that stays
"Running" longer than 15 minutes no longer blocks new tasks.

**Check error shown** – WordPress itself fails to load as that user (often a fatal error in a plugin after a PHP
upgrade). The message is WP-CLI's output.

**Wrong PHP version** – set the CLI binary for the PHP version in **System → Additional PHP Versions**.
