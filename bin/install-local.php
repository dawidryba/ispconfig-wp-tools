<?php

$ispconfig = '/usr/local/ispconfig';
$source = realpath(__DIR__ . '/../wptools');
$target = $ispconfig . '/extensions/wptools';

if(function_exists('posix_getuid') && posix_getuid() !== 0) {
	fwrite(STDERR, "Run as root.\n");
	exit(1);
}
if(!is_file($ispconfig . '/server/lib/classes/extension_installer.inc.php')) {
	fwrite(STDERR, "ISPConfig 3.3 or newer with the extension framework is required.\n");
	exit(1);
}
if(!$source || !is_file($source . '/version')) {
	fwrite(STDERR, "Extension source not found next to this script.\n");
	exit(1);
}

$fresh = !is_file($target . '/version');
passthru('mkdir -p ' . escapeshellarg($target)
	. ' && find ' . escapeshellarg($target) . ' -mindepth 1 -maxdepth 1 ! -name active -exec rm -rf {} +'
	. ' && cp -rf ' . escapeshellarg($source . '/.') . ' ' . escapeshellarg($target . '/')
	. ' && chown -R root:ispconfig ' . escapeshellarg($target)
	. ' && chmod -R u=rwX,g=rX,o= ' . escapeshellarg($target), $rc);
if($rc !== 0) exit($rc);

chdir($ispconfig . '/server');
require 'lib/config.inc.php';
require 'lib/app.inc.php';

$app->uses('extension_installer');
$app->load('extension_installer_base');
require $target . '/install/installer.php';

$installer = new wptools_installer();
if($fresh) {
	$installer->install();
} else {
	$installer->update();
}
$installer->enable();
$app->extension_installer->scan_extensions();

$errors = $app->extension_installer->getErrors();
if(!empty($errors)) {
	fwrite(STDERR, implode("\n", $errors) . "\n");
	exit(1);
}
echo ($fresh ? 'Installed' : 'Updated') . ' wptools extension ' . trim(file_get_contents($target . '/version')) . "\n";
