<?php

$liste['name'] = 'wptools_install';
$liste['table'] = 'wptools_install';
$liste['table_idx'] = 'install_id';
$liste['search_prefix'] = 'search_';
$liste['records_per_page'] = '15';
$liste['file'] = 'wptools_list.php';
$liste['edit_file'] = 'wptools_install.php';
$liste['delete_file'] = '';
$liste['paging_tpl'] = 'templates/paging.tpl.htm';
$liste['auth'] = 'yes';

$liste['item'][] = array(
	'field' => 'domain',
	'datatype' => 'VARCHAR',
	'formtype' => 'TEXT',
	'op' => 'like',
	'prefix' => '%',
	'suffix' => '%',
	'width' => '',
	'value' => ''
);

$liste['item'][] = array(
	'field' => 'server_id',
	'datatype' => 'INTEGER',
	'formtype' => 'SELECT',
	'op' => '=',
	'prefix' => '',
	'suffix' => '',
	'datasource' => array(
		'type' => 'SQL',
		'querystring' => 'SELECT server_id, server_name FROM server WHERE web_server = 1 AND {AUTHSQL} ORDER BY server_name',
		'keyfield' => 'server_id',
		'valuefield' => 'server_name'
	),
	'width' => '',
	'value' => ''
);
