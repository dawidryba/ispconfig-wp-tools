<?php

class wptools {

	const STATE_DIR = '/var/lib/ispconfig-wptools';
	const PHAR = '/var/lib/ispconfig-wptools/wp-cli.phar';
	const TIMEOUT = 600;
	const OUTPUT_LIMIT = 65536;

	public static $actions = array(
		'check' => array(),
		'update_core' => array(array('core', 'update'), array('core', 'update-db')),
		'update_plugins' => array(array('plugin', 'update', '--all')),
		'update_themes' => array(array('theme', 'update', '--all')),
		'update_translations' => array(array('language', 'core', 'update'), array('language', 'plugin', 'update', '--all'), array('language', 'theme', 'update', '--all')),
		'verify_checksums' => array(array('core', 'verify-checksums'), array('plugin', 'verify-checksums', '--all')),
		'cache_flush' => array(array('cache', 'flush')),
		'cron_run' => array(array('cron', 'event', 'run', '--due-now')),
		'maintenance_off' => array(array('maintenance-mode', 'deactivate')),
	);

	public static $blocked_commands = array('shell', 'server', 'cli', 'package');
	public static $blocked_options = array('--path', '--ssh', '--http');

	private static $alert_texts = array(
		'en' => array('WordPress %s: updates available (%s).', 'plugins: %d', 'themes: %d'),
		'pl' => array('WordPress %s: dostępne aktualizacje (%s).', 'wtyczki: %d', 'motywy: %d'),
		'de' => array('WordPress %s: Aktualisierungen verfügbar (%s).', 'Plugins: %d', 'Themes: %d'),
	);

	/**
	 * @return array|null shell-like split of a command line, null when a quote is not closed
	 */
	public static function tokenize($line) {
		$tokens = array();
		$token = null;
		$quote = '';
		$length = strlen($line);
		for($i = 0; $i < $length; $i++) {
			$char = $line[$i];
			if($quote !== '') {
				if($char === $quote) {
					$quote = '';
				} elseif($char === '\\' && $quote === '"' && $i + 1 < $length) {
					$token .= $line[++$i];
				} else {
					$token .= $char;
				}
			} elseif($char === '"' || $char === "'") {
				$quote = $char;
				$token .= '';
			} elseif($char === '\\' && $i + 1 < $length) {
				$token .= $line[++$i];
			} elseif(ctype_space($char)) {
				if($token !== null) $tokens[] = $token;
				$token = null;
			} else {
				$token .= $char;
			}
		}
		if($quote !== '') return null;
		if($token !== null) $tokens[] = $token;

		return $tokens;
	}

	/**
	 * @return array|null WP-CLI argument list for a free command, null when it is empty, unbalanced or not allowed
	 */
	public static function command_args($line) {
		$args = self::tokenize(trim($line));
		if($args === null) return null;
		if(isset($args[0]) && $args[0] === 'wp') array_shift($args);
		if(empty($args) || in_array($args[0], self::$blocked_commands, true)) return null;
		if($args[0] === 'db' && isset($args[1]) && $args[1] === 'cli') return null;
		foreach($args as $arg) {
			foreach(self::$blocked_options as $option) {
				if($arg === $option || strpos($arg, $option . '=') === 0) return null;
			}
		}

		return $args;
	}

	/**
	 * @return array|null list of WP-CLI argument lists for a job, null when the action or its argument is invalid
	 */
	public static function commands($action, $argument) {
		if(isset(self::$actions[$action])) return self::$actions[$action];
		if($action === 'update_plugin' || $action === 'update_theme') {
			if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $argument)) return null;
			return array(array($action === 'update_plugin' ? 'plugin' : 'theme', 'update', $argument));
		}
		if($action === 'command') {
			$args = self::command_args($argument);
			return $args === null ? null : array($args);
		}

		return null;
	}

	/**
	 * @return array|null decoded JSON array or object from the last JSON line of WP-CLI output, null when there is none
	 */
	public static function parse_json($output) {
		$lines = preg_split('/\r?\n/', trim($output));
		for($i = count($lines) - 1; $i >= 0; $i--) {
			$line = trim($lines[$i]);
			if($line === '' || ($line[0] !== '[' && $line[0] !== '{')) continue;
			$data = json_decode($line, true);
			if(is_array($data)) return $data;
		}

		return null;
	}

	/**
	 * @return string newest version from `wp core check-update --format=json` output, '' when up to date
	 */
	public static function core_update($output) {
		$newest = '';
		foreach((array)self::parse_json($output) as $update) {
			if(isset($update['version']) && version_compare($update['version'], $newest === '' ? '0' : $newest, '>')) $newest = $update['version'];
		}

		return $newest;
	}

	/**
	 * @return array plugins or themes from `wp plugin|theme list --format=json`, reduced to name, title, status, version, update_version
	 */
	public static function items($output) {
		$items = array();
		foreach((array)self::parse_json($output) as $item) {
			if(!isset($item['name'])) continue;
			$available = isset($item['update']) && $item['update'] === 'available';
			$items[] = array(
				'name' => (string)$item['name'],
				'title' => isset($item['title']) ? (string)$item['title'] : (string)$item['name'],
				'status' => isset($item['status']) ? (string)$item['status'] : '',
				'version' => isset($item['version']) ? (string)$item['version'] : '',
				'update_version' => $available && isset($item['update_version']) ? (string)$item['update_version'] : '',
			);
		}

		return $items;
	}

	/**
	 * @return string latest WordPress version from the api.wordpress.org version-check response, '' when it cannot be read
	 */
	public static function latest_from_offers($json) {
		$data = json_decode((string)$json, true);

		return isset($data['offers'][0]['current']) && preg_match('/^[0-9][0-9.]*$/', $data['offers'][0]['current']) ? $data['offers'][0]['current'] : '';
	}

	public static function latest_core() {
		static $latest = null;
		if($latest === null) $latest = self::latest_from_offers(shell_exec('curl -fsS --max-time 20 https://api.wordpress.org/core/version-check/1.7/ 2>/dev/null'));

		return $latest;
	}

	/**
	 * @return string last line of WP-CLI output when it is an http(s) URL, '' otherwise
	 */
	public static function url($output) {
		$lines = explode("\n", trim($output));
		$line = trim(end($lines));

		return preg_match('#^https?://\S+$#', $line) ? $line : '';
	}

	public static function count_updates($items) {
		$count = 0;
		foreach($items as $item) {
			if($item['update_version'] !== '') $count++;
		}

		return $count;
	}

	/**
	 * @return string md5 of all pending updates, '' when there are none
	 */
	public static function signature($core_update, $plugins, $themes) {
		$parts = $core_update === '' ? array() : array('core@' . $core_update);
		foreach(array('plugin' => $plugins, 'theme' => $themes) as $type => $items) {
			foreach($items as $item) {
				if($item['update_version'] !== '') $parts[] = $type . ':' . $item['name'] . '@' . $item['update_version'];
			}
		}
		sort($parts);

		return empty($parts) ? '' : md5(implode(',', $parts));
	}

	/**
	 * @return string dashboard message in the given language; $site_html is inserted as HTML
	 */
	public static function alert_text($language, $site_html, $core_update, $plugin_updates, $theme_updates) {
		$texts = isset(self::$alert_texts[$language]) ? self::$alert_texts[$language] : self::$alert_texts['en'];
		$details = array();
		if($core_update !== '') $details[] = 'WordPress ' . htmlspecialchars($core_update, ENT_QUOTES);
		if($plugin_updates > 0) $details[] = sprintf($texts[1], $plugin_updates);
		if($theme_updates > 0) $details[] = sprintf($texts[2], $theme_updates);

		return sprintf($texts[0], $site_html, implode(', ', $details));
	}

	/**
	 * @return array PHP CLI binaries to try, best first, for an ISPConfig server_php row (or null for the default PHP)
	 */
	public static function php_candidates($server_php) {
		$candidates = array();
		if($server_php && !empty($server_php['php_cli_binary'])) $candidates[] = $server_php['php_cli_binary'];
		if($server_php && preg_match('#^/etc/php/([0-9]+\.[0-9]+)/fpm/pool\.d/?$#', (string)$server_php['php_fpm_pool_dir'], $m)) {
			$candidates[] = '/usr/bin/php' . $m[1];
		}
		$candidates[] = '/usr/bin/php';

		return $candidates;
	}

	/**
	 * @return array paths relative to the web folder of a site that contain a WordPress core, '' for the web folder itself
	 */
	public static function discover($document_root) {
		$web = rtrim($document_root, '/') . '/web';
		$paths = array();
		foreach(array('', '*/', '*/*/') as $depth) {
			foreach(glob($web . '/' . $depth . 'wp-includes/version.php') ?: array() as $file) {
				$paths[] = trim(substr(dirname(dirname($file)), strlen($web)), '/');
			}
		}

		return $paths;
	}

	public static function valid_user($user) {
		return is_string($user) && preg_match('/^web[0-9]+$/', $user) === 1;
	}

	/**
	 * @return array array(exit code, output) of one WP-CLI call run as the site user
	 */
	public static function run($web, $path, $args) {
		global $app;

		$php = '/usr/bin/php';
		$server_php = $web['server_php_id'] > 0 ? $app->db->queryOneRecord('SELECT php_cli_binary, php_fpm_pool_dir FROM server_php WHERE server_php_id = ?', $web['server_php_id']) : null;
		foreach(self::php_candidates($server_php) as $candidate) {
			if(is_executable($candidate)) {
				$php = $candidate;
				break;
			}
		}

		$root = rtrim($web['document_root'], '/');
		$tmp = $root . '/tmp';
		$argv = array_merge(
			array('runuser', '-u', $web['system_user'], '--', 'env', '-i', 'HOME=' . $tmp, 'PATH=/usr/local/bin:/usr/bin:/bin', 'WP_CLI_CACHE_DIR=' . $tmp . '/.wp-cli-cache', 'WP_CLI_DISABLE_AUTO_CHECK_UPDATE=1',
				'timeout', '-k', '10', (string)self::TIMEOUT, $php, '-d', 'memory_limit=512M', self::PHAR,
				'--path=' . $root . '/web' . ($path === '' ? '' : '/' . $path), '--no-color'),
			$args
		);
		exec(implode(' ', array_map('escapeshellarg', $argv)) . ' 2>&1 </dev/null', $output, $rc);

		return array($rc, implode("\n", $output));
	}

	/**
	 * @return bool false when WordPress could not be loaded even with plugins and themes skipped
	 */
	public static function check($install, $web) {
		global $app;

		$path = $install['path'];
		$error = '';
		$flags = array();
		list($rc, $output) = self::run($web, $path, array('option', 'get', 'siteurl'));
		$siteurl = self::url($output);
		if($rc != 0 || $siteurl === '') {
			$error = $output === '' ? 'WP-CLI ended without output with plugins and themes loaded.' : $output;
			$flags = array('--skip-plugins', '--skip-themes');
			list($rc, $output) = self::run($web, $path, array_merge(array('option', 'get', 'siteurl'), $flags));
			$siteurl = self::url($output);
			if($rc != 0) $error = $output;
		}
		$loaded = $rc == 0 && $siteurl !== '';

		list($rc, $output) = self::run($web, $path, array('core', 'version'));
		if($rc != 0) {
			$app->dbmaster->query('UPDATE wptools_install SET error = ?, last_check = UNIX_TIMESTAMP() WHERE install_id = ?', mb_substr($error . "\n" . $output, -4000), $install['install_id']);
			return false;
		}
		$lines = explode("\n", trim($output));
		$core_version = trim(end($lines));

		$core_update = '';
		$plugins = array();
		$themes = array();
		if($loaded) {
			list(, $core) = self::run($web, $path, array('core', 'check-update', '--format=json', '--skip-plugins', '--skip-themes'));
			list(, $plugin_list) = self::run($web, $path, array_merge(array('plugin', 'list', '--format=json', '--fields=name,title,status,version,update,update_version'), $flags));
			list(, $theme_list) = self::run($web, $path, array_merge(array('theme', 'list', '--format=json', '--fields=name,title,status,version,update,update_version'), $flags));
			$core_update = self::core_update($core);
			$plugins = self::items($plugin_list);
			$themes = self::items($theme_list);
		}
		$latest = self::latest_core();
		if($core_update === '' && $latest !== '' && version_compare($core_version, $latest, '<')) $core_update = $latest;

		$app->dbmaster->query('UPDATE wptools_install SET siteurl = ?, core_version = ?, core_update = ?, plugin_updates = ?, theme_updates = ?, items = ?, error = ?, last_check = UNIX_TIMESTAMP() WHERE install_id = ?',
			mb_substr($siteurl, 0, 255),
			mb_substr($core_version, 0, 32),
			mb_substr($core_update, 0, 32),
			self::count_updates($plugins),
			self::count_updates($themes),
			json_encode(array('plugins' => $plugins, 'themes' => $themes)),
			mb_substr($error, -4000),
			$install['install_id']);

		self::alert($install, $web, $core_update, $plugins, $themes);

		return true;
	}

	private static function alert($install, $web, $core_update, $plugins, $themes) {
		global $app;

		$signature = self::signature($core_update, $plugins, $themes);
		if($signature === $install['alert_signature']) return;

		$app->uses('message');
		$relation = 'wptools:' . $install['install_id'];
		$app->message->hide_by_message_relation($relation);
		if($signature !== '') {
			$user = $app->dbmaster->queryOneRecord('SELECT language FROM sys_user WHERE default_group = ? ORDER BY userid LIMIT 1', $web['sys_groupid']);
			$site = $web['domain'] . ($install['path'] === '' ? '' : '/' . $install['path']);
			$link = '<a href="#" data-load-content="sites/wptools_install.php?id=' . intval($install['install_id']) . '">' . htmlspecialchars($site, ENT_QUOTES) . '</a>';
			$text = self::alert_text($user ? $user['language'] : 'en', $link, $core_update, self::count_updates($plugins), self::count_updates($themes));
			$app->message->add($text, 'warning', $web['sys_userid'], $web['sys_groupid'], $relation);
		}
		$app->dbmaster->query('UPDATE wptools_install SET alert_signature = ? WHERE install_id = ?', $signature, $install['install_id']);
	}
}
