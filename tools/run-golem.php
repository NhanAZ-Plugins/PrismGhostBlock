<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$serverRoot = getenv('AXOLOTL_POCKETMINE_ROOT');
$serverRoots = $serverRoot === false || $serverRoot === '' ? [] : [$serverRoot];
$serverRoots[] = $projectRoot . DIRECTORY_SEPARATOR . '.dependencies' . DIRECTORY_SEPARATOR . 'Axolotl-MP';
$serverRoots[] = $projectRoot . DIRECTORY_SEPARATOR . '.axolotl';

$serverPhar = false;
foreach ($serverRoots as $root) {
	$resolved = realpath($root . DIRECTORY_SEPARATOR . 'PocketMine-MP.phar');
	if ($resolved !== false) {
		$serverPhar = $resolved;
		break;
	}
}

$golemPocketMine = getenv('GOLEM_POCKETMINE');
$golemPocketMine = $golemPocketMine === false ? '' : trim($golemPocketMine);
$serverArgument = $golemPocketMine !== ''
	? '--pocketmine=' . $golemPocketMine
	: ($serverPhar !== false ? '--phar=' . $serverPhar : null);
if ($serverArgument === null) {
	fwrite(STDERR, "Set GOLEM_POCKETMINE to an official Axolotl-MP release or build official Axolotl-MP and set AXOLOTL_POCKETMINE_ROOT.\n");
	exit(2);
}

$golem = $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'achedon12' . DIRECTORY_SEPARATOR . 'golem' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'golem';
if (!is_file($golem)) {
	fwrite(STDERR, "Golem is not installed. Run composer install first.\n");
	exit(2);
}

$command = [
	PHP_BINARY,
	$golem,
	'--path=' . $projectRoot,
	'--tests=' . $projectRoot . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'golem',
	$serverArgument,
	'--timeout=600'
];
$process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $projectRoot);
if (!is_resource($process)) {
	fwrite(STDERR, "Unable to start Golem.\n");
	exit(2);
}

exit(proc_close($process));
