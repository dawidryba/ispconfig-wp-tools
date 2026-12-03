<?php
require_once '../../lib/config.inc.php';
require_once '../../lib/app.inc.php';

$list_def_file = 'list/wptools_install.list.php';

$app->auth->check_module_permissions('sites');

$app->uses('listform_actions');

class list_action extends listform_actions {

	function prepareDataRow($rec) {
		global $app;

		$rec = parent::prepareDataRow($rec);
		$rec['path'] = $rec['path'] === '' ? '' : '/' . $app->functions->htmlentities($rec['path']);
		$rec['core_version'] = $app->functions->htmlentities($rec['core_version']);
		$rec['core_update'] = $app->functions->htmlentities($rec['core_update']);
		$rec['last_check'] = $rec['last_check'] > 0 ? date('Y-m-d H:i', $rec['last_check']) : '-';
		$rec['has_error'] = $rec['error'] !== '' && $rec['error'] !== null ? 1 : 0;
		$rec['row_class'] = $rec['core_update'] !== '' || $rec['plugin_updates'] > 0 || $rec['theme_updates'] > 0 ? 'warning' : '';

		return $rec;
	}
}

$list = new list_action;
$list->SQLOrderBy = 'ORDER BY (core_update <> \'\') DESC, plugin_updates + theme_updates DESC, domain, path';
$list->onLoad();
