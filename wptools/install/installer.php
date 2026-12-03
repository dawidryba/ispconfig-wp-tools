<?php

class wptools_installer extends extension_installer_base {

	private $name = 'wptools';
	private $state_dir = '/var/lib/ispconfig-wptools';
	private $phar_url = 'https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar';

	public function install() {
		$this->setup();
		parent::install();
	}

	public function update() {
		$this->setup();
		parent::update();
	}

	public function uninstall() {
		$db = $this->run_sql_file('drop.sql');
		if($db) $db->close();
		exec('rm -rf ' . escapeshellarg($this->state_dir));
		parent::uninstall();
	}

	public function enable() {
		global $app;

		$app->uses('extension_installer');
		$app->extension_installer->enable_files($this->name);
		parent::enable();
	}

	public function disable() {
		global $app;

		$app->uses('extension_installer');
		$app->extension_installer->disable_files($this->name);
		parent::disable();
	}

	private function setup() {
		if(!is_dir($this->state_dir)) mkdir($this->state_dir, 0755, true);
		$db = $this->run_sql_file('schema.sql');
		if($db) $db->close();
		$this->download_wp_cli();
	}

	private function download_wp_cli() {
		global $app;

		$phar = $this->state_dir . '/wp-cli.phar';
		$tmp = $phar . '.new';
		$hash = trim((string)shell_exec('curl -fsSL --max-time 60 ' . escapeshellarg($this->phar_url . '.sha512')));
		exec('curl -fsSL --max-time 300 -o ' . escapeshellarg($tmp) . ' ' . escapeshellarg($this->phar_url), $output, $rc);
		if($rc != 0 || !preg_match('/^[0-9a-f]{128}$/', $hash) || hash_file('sha512', $tmp) !== $hash) {
			@unlink($tmp);
			$app->log('WP Tools extension: WP-CLI download or checksum failed' . (is_file($phar) ? ', keeping the installed version' : ''), LOGLEVEL_ERROR);
			return;
		}
		chmod($tmp, 0644);
		rename($tmp, $phar);
	}

	/**
	 * @return mysqli|null open connection to the ISPConfig database with DDL rights, null when it cannot connect
	 */
	private function run_sql_file($file) {
		global $app, $conf;

		$clientdb_host = 'localhost';
		$clientdb_user = 'root';
		$clientdb_password = '';
		if(is_file($this->ispconfig_dir . '/server/lib/mysql_clientdb.conf')) {
			include $this->ispconfig_dir . '/server/lib/mysql_clientdb.conf';
		}

		mysqli_report(MYSQLI_REPORT_OFF);
		$db = @new mysqli($clientdb_host, $clientdb_user, $clientdb_password, $conf['db_database']);
		if($db->connect_errno) {
			$app->log('WP Tools extension: cannot connect to the database: ' . $db->connect_error, LOGLEVEL_WARN);
			return null;
		}

		if(!$db->multi_query(file_get_contents($this->extension_basedir . '/' . $this->name . '/install/' . $file))) {
			$app->log('WP Tools extension: ' . $file . ' failed: ' . $db->error, LOGLEVEL_WARN);
		}
		while($db->more_results() && $db->next_result()) {
		}
		if($db->errno) {
			$app->log('WP Tools extension: ' . $file . ' failed: ' . $db->error, LOGLEVEL_WARN);
		}

		return $db;
	}
}
