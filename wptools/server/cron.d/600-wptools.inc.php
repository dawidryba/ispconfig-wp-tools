<?php

class cronjob_wptools extends cronjob {

	protected $_schedule = '20 */6 * * *';
	protected $_run_at_new = true;

	public function onRunJob() {
		global $app, $conf;

		$server = $app->db->queryOneRecord('SELECT web_server FROM server WHERE server_id = ?', $conf['server_id']);
		if(!$server || $server['web_server'] != 1) {
			parent::onRunJob();
			return;
		}
		$app->load('wptools');
		if(!is_file(wptools::PHAR)) {
			$app->log('WP Tools: ' . wptools::PHAR . ' is missing, reinstall the extension', LOGLEVEL_ERROR);
			parent::onRunJob();
			return;
		}

		$webs = $app->db->queryAllRecords("SELECT domain_id, domain, system_user, document_root, server_php_id, sys_userid, sys_groupid FROM web_domain WHERE server_id = ? AND type = 'vhost' AND active = 'y'", $conf['server_id']);
		$seen = array(0);
		foreach(is_array($webs) ? $webs : array() as $web) {
			if(!wptools::valid_user($web['system_user'])) continue;
			foreach(wptools::discover($web['document_root']) as $path) {
				$app->dbmaster->query('INSERT INTO wptools_install (sys_userid, sys_groupid, server_id, domain_id, domain, path) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE sys_userid = VALUES(sys_userid), sys_groupid = VALUES(sys_groupid), domain = VALUES(domain)',
					$web['sys_userid'], $web['sys_groupid'], $conf['server_id'], $web['domain_id'], $web['domain'], $path);
				$install = $app->dbmaster->queryOneRecord('SELECT * FROM wptools_install WHERE domain_id = ? AND path = ?', $web['domain_id'], $path);
				$seen[] = $install['install_id'];
				wptools::check($install, $web);
			}
		}

		$app->uses('message');
		$gone = $app->dbmaster->queryAllRecords('SELECT install_id FROM wptools_install WHERE server_id = ? AND install_id NOT IN ?', $conf['server_id'], $seen);
		foreach(is_array($gone) ? $gone : array() as $install) {
			$app->message->hide_by_message_relation('wptools:' . $install['install_id']);
			$app->dbmaster->query('DELETE FROM wptools_job WHERE install_id = ?', $install['install_id']);
			$app->dbmaster->query('DELETE FROM wptools_install WHERE install_id = ?', $install['install_id']);
		}
		$app->dbmaster->query('DELETE FROM wptools_job WHERE server_id = ? AND created < UNIX_TIMESTAMP() - 7776000', $conf['server_id']);

		parent::onRunJob();
	}
}
