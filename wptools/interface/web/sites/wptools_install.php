<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$app->auth->check_module_permissions('sites');

$app->uses('tpl,tform');
$app->tpl->newTemplate('form.tpl.htm');
$app->tpl->setInclude('content_tpl', 'templates/wptools_install.htm');

$lng_file = 'lib/lang/' . $app->functions->check_language($_SESSION['s']['language']) . '_wptools.lng';
include file_exists($lng_file) ? $lng_file : 'lib/lang/en_wptools.lng';

$actions = array('check', 'update_core', 'update_plugins', 'update_themes', 'update_translations', 'verify_checksums', 'cache_flush', 'cron_run', 'maintenance_off');
$stale_after = 900;

$id = $app->functions->intval(isset($_REQUEST['id']) ? $_REQUEST['id'] : 0);
$install = $app->db->queryOneRecord('SELECT * FROM wptools_install WHERE install_id = ? AND ' . $app->tform->getAuthSQL('r', 'wptools_install'), $id);
if(!$install) $app->error($wb['no_permission_txt']);
$can_update = (bool)$app->db->queryOneRecord("SELECT domain_id FROM web_domain WHERE domain_id = ? AND type = 'vhost' AND " . $app->tform->getAuthSQL('u', 'web_domain'), $install['domain_id']);
$is_admin = $app->auth->is_admin();

$msg = '';
$error = '';
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_GET['do'])) {
	$app->auth->csrf_token_check();
	if(!$can_update) $app->error($wb['no_permission_txt']);

	$action = $_GET['do'];
	$argument = '';
	if($action == 'update_plugin' || $action == 'update_theme') {
		$argument = isset($_GET['slug']) ? (string)$_GET['slug'] : '';
		if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $argument)) $app->error($wb['invalid_request_txt']);
	} elseif($action == 'command') {
		if(!$is_admin) $app->error($wb['no_permission_txt']);
		$argument = isset($_POST['command']) ? trim((string)$_POST['command']) : '';
		if($argument === '' || mb_strlen($argument) > 255) $app->error($wb['invalid_request_txt']);
	} elseif(!in_array($action, $actions, true)) {
		$app->error($wb['invalid_request_txt']);
	}

	$busy = $app->db->queryOneRecord("SELECT job_id FROM wptools_job WHERE install_id = ? AND (status = 'pending' OR (status = 'running' AND started > UNIX_TIMESTAMP() - ?))", $id, $stale_after);
	if($busy) {
		$error = $wb['job_busy_txt'];
	} else {
		$app->db->query("INSERT INTO wptools_job (sys_userid, sys_groupid, server_id, install_id, action, argument, requested_by, status, output, created) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', '', UNIX_TIMESTAMP())",
			$install['sys_userid'], $install['sys_groupid'], $install['server_id'], $id, $action, $argument, $_SESSION['s']['user']['username']);
		$job_id = $app->db->insertID();
		$app->db->query("INSERT INTO sys_remoteaction (server_id, tstamp, action_type, action_param, action_state, response) VALUES (?, UNIX_TIMESTAMP(), 'wptools_job', ?, 'pending', '')", $install['server_id'], (string)$job_id);
		$msg = $wb['job_scheduled_txt'];
	}
}

$items = json_decode((string)$install['items'], true);
$lists = array();
foreach(array('plugins' => 'update_plugin', 'themes' => 'update_theme') as $type => $update_action) {
	$lists[$type] = array();
	foreach(isset($items[$type]) && is_array($items[$type]) ? $items[$type] : array() as $item) {
		$lists[$type][] = array(
			'name' => $app->functions->htmlentities($item['name']),
			'name_url' => urlencode($item['name']),
			'title' => $app->functions->htmlentities($item['title']),
			'status' => $app->functions->htmlentities($item['status']),
			'version' => $app->functions->htmlentities($item['version']),
			'update_version' => $app->functions->htmlentities($item['update_version']),
			'can_update' => $can_update && $item['update_version'] !== '' ? 1 : 0,
			'update_action' => $update_action,
			'id' => $id,
		);
	}
}

$jobs = $app->db->queryAllRecords('SELECT * FROM wptools_job WHERE install_id = ? ORDER BY job_id DESC LIMIT 15', $id);
$active = false;
foreach(is_array($jobs) ? $jobs : array() as $key => $job) {
	$label = isset($wb['action_' . $job['action'] . '_txt']) ? $wb['action_' . $job['action'] . '_txt'] : $job['action'];
	$jobs[$key] = array(
		'created' => date('Y-m-d H:i', $job['created']),
		'action' => $app->functions->htmlentities($label . ($job['argument'] !== '' ? ': ' . $job['argument'] : '')),
		'requested_by' => $app->functions->htmlentities($job['requested_by']),
		'status' => $wb['status_' . $job['status'] . '_txt'],
		'status_class' => $job['status'] == 'done' ? 'success' : ($job['status'] == 'error' ? 'danger' : 'info'),
		'output' => $app->functions->htmlentities((string)$job['output']),
		'has_output' => (string)$job['output'] !== '' ? 1 : 0,
	);
	if($job['status'] == 'pending' || $job['status'] == 'running') $active = true;
}

$action_buttons = array();
foreach($actions as $action) {
	$action_buttons[] = array('action' => $action, 'label' => $wb['action_' . $action . '_txt'], 'hint' => $wb['action_' . $action . '_hint_txt'], 'id' => $id);
}

$site = $install['domain'] . ($install['path'] === '' ? '' : '/' . $install['path']);
$app->tpl->setVar(array(
	'id' => $id,
	'site' => $app->functions->htmlentities($site),
	'siteurl' => $app->functions->htmlentities($install['siteurl']),
	'path' => $app->functions->htmlentities('web/' . $install['path']),
	'core_version' => $app->functions->htmlentities($install['core_version']),
	'core_update' => $app->functions->htmlentities($install['core_update']),
	'plugin_updates' => intval($install['plugin_updates']),
	'theme_updates' => intval($install['theme_updates']),
	'last_check' => $install['last_check'] > 0 ? date('Y-m-d H:i', $install['last_check']) : '-',
	'check_error' => $app->functions->htmlentities((string)$install['error']),
	'can_update' => $can_update ? 1 : 0,
	'is_admin' => $is_admin ? 1 : 0,
	'active_job' => $active ? 1 : 0,
	'msg' => $app->functions->htmlentities($msg),
	'error' => $app->functions->htmlentities($error),
));
$app->tpl->setLoop('plugins', $lists['plugins']);
$app->tpl->setLoop('themes', $lists['themes']);
$app->tpl->setLoop('actions', $action_buttons);
$app->tpl->setLoop('jobs', is_array($jobs) ? $jobs : array());

$csrf_token = $app->auth->csrf_token_get('wptools');
$app->tpl->setVar('_csrf_id', $csrf_token['csrf_id']);
$app->tpl->setVar('_csrf_key', $csrf_token['csrf_key']);
$app->tpl->setVar($wb);
$app->tpl_defaults();
$app->tpl->pparse();
