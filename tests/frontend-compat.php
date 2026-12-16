<?php
/** Exercise all installed module classes with the supplied Zabbix 7 or 8 frontend. */
$modules = realpath($argv[1] ?? dirname(__DIR__, 2));
$ui = $argv[2] ?? '/usr/share/zabbix';
if (!function_exists('_')) { function _($text) { return $text; } }
function _s($text, ...$args) { return sprintf($text, ...$args); }
function _x($text, $context) { return $text; }
function _n($one, $many, $count) { return $count === 1 ? $one : $many; }
class APP {
	public static CMenu $menu;
	public static function Component() { return new self(); }
	public function get($name) { return self::$menu; }
}
require $ui.'/include/defines.inc.php';
require $ui.'/include/classes/core/CAutoloader.php';
// Zabbix 7 reads the backend type when loading widget field schema metadata.
$DB = ['TYPE' => ZBX_DB_MYSQL];
$loader = new CAutoloader();
$paths = [$ui.'/app/controllers'];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ui.'/include/classes', FilesystemIterator::SKIP_DOTS),
		RecursiveIteratorIterator::SELF_FIRST) as $entry) {
	if ($entry->isDir()) { $paths[] = $entry->getPathname(); }
}
$loader->addNamespace('', $paths);
$loader->addNamespace('Zabbix\Core', [$ui.'/include/classes/core']);
$loader->addNamespace('Zabbix\Widgets', [$ui.'/include/classes/widgets']);
$loader->register();

APP::$menu = new CMenu();
APP::$menu->findOrAdd(_('Monitoring'))->getSubmenu()->add(new CMenuItem(_('Latest data')));
$manager = new CModuleManager(dirname($modules));
$dirs = ['zabbix-module-docker', 'zabbix-module-netapp-monitoring', 'zabbix-module-wmvare-monitoring', 'FortiGateOverview'];
foreach ($dirs as $i => $dir) {
	$manager->addModule('modules/'.$dir, (string) ($i + 1));
}
foreach ($manager->getNamespaces() as $namespace => $paths) {
	$loader->addNamespace($namespace, $paths);
}
$manager->initModules();
if ($manager->getErrors() || count($manager->getModules()) !== count($dirs)) {
	throw new RuntimeException('Module initialization failed '.json_encode($manager->getErrors()));
}
foreach ($manager->getActions() as $action => $options) {
	// ZBase resolves default widget actions to global frontend controllers.
	$class = $options['class'];
	if (!class_exists($class) && str_starts_with($action, 'widget.')) {
		$class = basename(str_replace('\\', '/', $class));
	}
	if (!is_subclass_of($class, CController::class)) {
		throw new RuntimeException('Invalid controller for '.$action);
	}
}
foreach ($manager->getWidgets() as $widget) {
	$widget->getForm([], null);
}
echo count($manager->getModules()).' modules and '.count($manager->getActions())." actions loaded.\n";
