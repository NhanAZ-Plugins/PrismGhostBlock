<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
$files = [];
foreach($iterator as $file){
	if(!$file instanceof SplFileInfo || !$file->isFile() || !str_ends_with($file->getFilename(), ".php")){
		continue;
	}
	$path = $file->getPathname();
	if(str_contains($path, DIRECTORY_SEPARATOR . "vendor" . DIRECTORY_SEPARATOR) || str_contains($path, DIRECTORY_SEPARATOR . "build" . DIRECTORY_SEPARATOR) || str_contains($path, DIRECTORY_SEPARATOR . ".dependencies" . DIRECTORY_SEPARATOR) || str_contains($path, DIRECTORY_SEPARATOR . ".customies" . DIRECTORY_SEPARATOR) || str_contains($path, DIRECTORY_SEPARATOR . ".axolotl" . DIRECTORY_SEPARATOR)){
		continue;
	}
	$files[] = $path;
}
sort($files, SORT_STRING);
foreach($files as $file){
	$output = [];
	$status = 0;
	exec(escapeshellarg(PHP_BINARY) . " -l " . escapeshellarg($file), $output, $status);
	if($status !== 0){
		fwrite(STDERR, implode(PHP_EOL, $output) . PHP_EOL);
		exit($status);
	}
}
fwrite(STDOUT, "Linted " . count($files) . " PHP files.\n");
