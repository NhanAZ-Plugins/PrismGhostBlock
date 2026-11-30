<?php

declare(strict_types=1);

$serverRoot = getenv("AXOLOTL_POCKETMINE_ROOT");
$artifact = getenv("PRISMGHOSTBLOCK_PHAR");
if($serverRoot === false || !is_file($serverRoot . "/vendor/autoload.php") || $artifact === false || !is_file($artifact)){
	throw new RuntimeException("Set AXOLOTL_POCKETMINE_ROOT and PRISMGHOSTBLOCK_PHAR to the built plugin and official Axolotl-MP checkout");
}

require_once $serverRoot . "/vendor/autoload.php";

$classLoader = new pocketmine\thread\ThreadSafeClassLoader();
if(!$classLoader->register(true)){
	throw new RuntimeException("Could not register Axolotl-MP's plugin class loader");
}
$loader = new pocketmine\plugin\PharPluginLoader($classLoader);
$description = $loader->getPluginDescription($artifact);
if($description === null || $description->getName() !== "PrismGhostBlock"){
	throw new RuntimeException("The artifact does not contain PrismGhostBlock plugin metadata");
}
$loader->loadPlugin($loader->getAccessProtocol() . $artifact);
$mainClass = $description->getMain();
if(!class_exists($mainClass) || !str_starts_with((string) (new ReflectionClass($mainClass))->getFileName(), "phar://")){
	throw new RuntimeException("Axolotl-MP did not load PrismGhostBlock's main class from the PHAR");
}

$phar = new Phar($artifact);
foreach(["plugin.yml", "resources/pack.zip", "src/PrismGhostBlock/block/BlockRegistrar.php", "META-INF/virions/ResourcePackManager/LICENSE"] as $entry){
	if(!$phar->offsetExists($entry)){
		throw new RuntimeException("PrismGhostBlock PHAR is missing $entry");
	}
}
$hasResourcePackManager = false;
foreach(new RecursiveIteratorIterator($phar) as $entry){
	if(!$entry instanceof PharFileInfo){
		continue;
	}
	if(str_contains($entry->getPathname(), "/_DevTools/ResourcePackManager_") && str_ends_with($entry->getPathname(), "/ResourcePackManager.php")){
		$hasResourcePackManager = true;
		break;
	}
}
if(!$hasResourcePackManager){
	throw new RuntimeException("PrismGhostBlock PHAR does not contain the shaded ResourcePackManager virion");
}
fwrite(STDOUT, "Axolotl-MP loaded PrismGhostBlock and its resource pack from the PHAR.\n");
