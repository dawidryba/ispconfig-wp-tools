<?php

class wptools_plugin {

	var $plugin_name = 'wptools_plugin';
	var $class_name = 'wptools_plugin';

	function onInstall() {
		return false;
	}

	function onLoad() {
		global $app;

		$app->load('wptools');
		$app->plugins->registerAction('wptools_job', $this->plugin_name, 'run_job');
	}

	function run_job($action_name, $param) {
		global $app, $conf;

		$job = $app->dbmaster->queryOneRecord("SELECT * FROM wptools_job WHERE job_id = ? AND status = 'pending'", intval($param));
		if(!$job) return 'error';
		$install = $app->dbmaster->queryOneRecord('SELECT * FROM wptools_install WHERE install_id = ?', $job['install_id']);
		$web = $install ? $app->db->queryOneRecord("SELECT domain_id, domain, system_user, document_root, server_php_id, sys_userid, sys_groupid FROM web_domain WHERE domain_id = ? AND server_id = ? AND type = 'vhost'", $install['domain_id'], $conf['server_id']) : null;
		$commands = wptools::commands($job['action'], $job['argument']);
		if(!$web || !wptools::valid_user($web['system_user']) || !is_file(wptools::PHAR) || $commands === null) {
			$app->dbmaster->query("UPDATE wptools_job SET status = 'error', output = ?, finished = UNIX_TIMESTAMP() WHERE job_id = ?", $commands === null ? 'Command not allowed.' : 'Site or WP-CLI not available.', $job['job_id']);
			return 'error';
		}

		$app->dbmaster->query("UPDATE wptools_job SET status = 'running', started = UNIX_TIMESTAMP() WHERE job_id = ?", $job['job_id']);
		$output = '';
		$rc = 0;
		foreach($commands as $args) {
			list($rc, $text) = wptools::run($web, $install['path'], $args);
			$output .= '$ wp ' . implode(' ', array_map(array($this, 'quote'), $args)) . "\n" . $text . "\n";
			if($rc != 0) break;
		}
		$checked = wptools::check($install, $web);
		if($job['action'] === 'check') {
			$row = $app->dbmaster->queryOneRecord('SELECT error FROM wptools_install WHERE install_id = ?', $install['install_id']);
			$output = (string)$row['error'];
			$rc = $checked ? 0 : 1;
		}

		if(strlen($output) > wptools::OUTPUT_LIMIT) $output = '...' . substr($output, -wptools::OUTPUT_LIMIT);
		$app->dbmaster->query('UPDATE wptools_job SET status = ?, exit_code = ?, output = ?, finished = UNIX_TIMESTAMP() WHERE job_id = ?', $rc == 0 ? 'done' : 'error', $rc, $output, $job['job_id']);

		return 'ok';
	}

	private function quote($arg) {
		return preg_match('/^[A-Za-z0-9._\/=:,@%+-]+$/', $arg) ? $arg : escapeshellarg($arg);
	}
}
