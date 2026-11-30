<?php

declare(strict_types=1);

$customiesRoot = getenv("CUSTOMIES_ROOT");
$serverRoot = getenv("AXOLOTL_POCKETMINE_ROOT");

if($customiesRoot === false || !is_file($customiesRoot . "/vendor/autoload.php")){
	throw new RuntimeException("CUSTOMIES_ROOT must point to a Customies checkout with Composer dependencies installed");
}
if($serverRoot === false || !is_file($serverRoot . "/vendor/autoload.php")){
	throw new RuntimeException("AXOLOTL_POCKETMINE_ROOT must point to an Axolotl-MP checkout with Composer dependencies installed");
}

require_once $customiesRoot . "/vendor/autoload.php";
require_once $customiesRoot . "/tools/axolotl-server-bootstrap.php";
