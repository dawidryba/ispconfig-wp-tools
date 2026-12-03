# Security

- WP-CLI never runs as root: `runuser -u webN` as the website's user, so it can only change what the site's own PHP
  can change anyway.
- No shell: arguments are split in PHP and passed with `escapeshellarg`; `--path` is set by the extension and cannot be
  overridden.
- Free commands are for administrators only. Site owners get the fixed actions and updates of named plugins/themes
  (names must start with a letter or digit and contain only `A-Za-z0-9._-`, so they cannot be options).
- Every request needs read permission on the installation and update permission on the website, and a CSRF token.
- One task per site at a time; each WP-CLI call is killed after 10 minutes.
- Values from WordPress (names, versions, output) are HTML-escaped in the panel.
- `wp-cli.phar` is downloaded over HTTPS and checked against the published SHA-512 before it replaces the old one.
