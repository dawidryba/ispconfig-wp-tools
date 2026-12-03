<?php

require __DIR__ . '/../wptools/server/lib/wptools.inc.php';

$failures = 0;
function check($name, $condition) {
	global $failures;
	if(!$condition) {
		$failures++;
		echo "FAIL $name\n";
	}
}

check('tokenize plain', wptools::tokenize('plugin list --status=active') === array('plugin', 'list', '--status=active'));
check('tokenize quotes', wptools::tokenize("search-replace 'old site' \"new \\\"site\\\"\" --dry-run") === array('search-replace', 'old site', 'new "site"', '--dry-run'));
check('tokenize empty quoted argument', wptools::tokenize("option update blogdescription ''") === array('option', 'update', 'blogdescription', ''));
check('tokenize unbalanced quote', wptools::tokenize("option get 'home") === null);
check('tokenize escaped space', wptools::tokenize('a\\ b c') === array('a b', 'c'));

check('command strips wp', wptools::command_args('wp option get home') === array('option', 'get', 'home'));
check('command shell blocked', wptools::command_args('shell') === null);
check('command db cli blocked', wptools::command_args('db cli') === null);
check('command db query allowed', wptools::command_args('db query "SELECT 1"') === array('db', 'query', 'SELECT 1'));
check('command --path blocked', wptools::command_args('core version --path=/etc') === null);
check('command --ssh blocked', wptools::command_args('core version --ssh host') === null);
check('command --http blocked', wptools::command_args('core version --http=https://x') === null);
check('command empty', wptools::command_args('  ') === null && wptools::command_args('wp') === null);
check('shell characters stay arguments', wptools::command_args('option get home; rm -rf /') === array('option', 'get', 'home;', 'rm', '-rf', '/'));

check('predefined action', wptools::commands('update_core', '') === array(array('core', 'update'), array('core', 'update-db')));
check('check has no commands', wptools::commands('check', '') === array());
check('plugin update slug', wptools::commands('update_plugin', 'contact-form-7') === array(array('plugin', 'update', 'contact-form-7')));
check('plugin update bad slug', wptools::commands('update_plugin', '--all --exec=x') === null && wptools::commands('update_theme', '') === null);
check('slug cannot be an option', wptools::commands('update_plugin', '--all') === null && wptools::commands('update_theme', '-x') === null && wptools::commands('update_plugin', '.hidden') === null);
check('unknown action', wptools::commands('rm', '') === null);
check('command action', wptools::commands('command', 'cache flush') === array(array('cache', 'flush')));

$noisy = "PHP Deprecated:  Creation of dynamic property in /x.php on line 3\nDeprecated: something\n[{\"version\":\"6.9\",\"update_type\":\"major\"},{\"version\":\"6.8.3\",\"update_type\":\"minor\"}]\n";
check('json after warnings', count(wptools::parse_json($noisy)) === 2);
check('json missing', wptools::parse_json("Success: WordPress is at the latest version.") === null);
check('core update newest', wptools::core_update($noisy) === '6.9');
check('core up to date', wptools::core_update("Success: WordPress is at the latest version.") === '');

$plugins = wptools::items('[{"name":"akismet","title":"Akismet","status":"active","version":"5.3","update":"available","update_version":"5.4"},{"name":"hello","title":"Hello Dolly","status":"inactive","version":"1.7.2","update":"none","update_version":""},{"name":"object-cache.php","status":"dropin","version":"","update":"none"}]');
check('items parsed', count($plugins) === 3 && $plugins[0]['update_version'] === '5.4' && $plugins[2]['title'] === 'object-cache.php');
check('items no update version unless available', wptools::items('[{"name":"x","update":"none","update_version":"9"}]')[0]['update_version'] === '');
check('latest from offers', wptools::latest_from_offers('{"offers":[{"response":"upgrade","current":"7.1.5"},{"current":"6.9.12"}]}') === '7.1.5');
check('latest from bad response', wptools::latest_from_offers('<html>') === '' && wptools::latest_from_offers('{"offers":[{"current":"<x>"}]}') === '');
check('url last line', wptools::url("Deprecated: x\nhttps://example.com/wp\n") === 'https://example.com/wp');
check('url missing', wptools::url('') === '' && wptools::url('Error: db') === '');
check('count updates', wptools::count_updates($plugins) === 1);

$signature = wptools::signature('6.9', $plugins, array());
check('signature stable', $signature === wptools::signature('6.9', array_reverse($plugins), array()));
check('signature changes with version', $signature !== wptools::signature('6.9.1', $plugins, array()));
check('signature empty without updates', wptools::signature('', array($plugins[1]), array()) === '');

check('alert text pl', wptools::alert_text('pl', '<a>x</a>', '6.9', 2, 0) === 'WordPress <a>x</a>: dostępne aktualizacje (WordPress 6.9, wtyczki: 2).');
check('alert text fallback en', wptools::alert_text('fr', 'x', '', 0, 1) === 'WordPress x: updates available (themes: 1).');
check('alert text escapes version', strpos(wptools::alert_text('en', 'x', '<b>', 0, 0), '&lt;b&gt;') !== false);

check('php from cli binary', wptools::php_candidates(array('php_cli_binary' => '/opt/php83/bin/php', 'php_fpm_pool_dir' => '/etc/php/8.3/fpm/pool.d'))[0] === '/opt/php83/bin/php');
check('php from pool dir', wptools::php_candidates(array('php_cli_binary' => null, 'php_fpm_pool_dir' => '/etc/php/8.2/fpm/pool.d')) === array('/usr/bin/php8.2', '/usr/bin/php'));
check('php default', wptools::php_candidates(null) === array('/usr/bin/php'));

check('valid user', wptools::valid_user('web12') && !wptools::valid_user('root') && !wptools::valid_user('web1;id'));

$root = sys_get_temp_dir() . '/wptools-test-' . getmypid();
foreach(array('web', 'web/blog', 'web/web/wp', 'web/a/b/c') as $dir) mkdir($root . '/' . $dir . '/wp-includes', 0700, true);
foreach(array('web', 'web/blog', 'web/web/wp', 'web/a/b/c') as $dir) touch($root . '/' . $dir . '/wp-includes/version.php');
$found = wptools::discover($root . '/');
sort($found);
check('discover depth 0-2', $found === array('', 'blog', 'web/wp'));
check('discover nothing', wptools::discover($root . '/missing') === array());
exec('rm -rf ' . escapeshellarg($root));

echo $failures ? "$failures failed\n" : "OK\n";
exit($failures ? 1 : 0);
