<?php

declare(strict_types=1);

$customiesRoot = getenv("CUSTOMIES_ROOT");
if($customiesRoot === false || !is_dir($customiesRoot)){
	throw new RuntimeException("CUSTOMIES_ROOT must point to a Customies checkout");
}

require $customiesRoot . "/vendor/autoload.php";
require $customiesRoot . "/tools/axolotl-server-bootstrap.php";

$sourceRoot = dirname(__DIR__, 2) . "/src";
spl_autoload_register(static function(string $class) use ($sourceRoot) : void{
	$prefix = "PrismGhostBlock\\";
	if(!str_starts_with($class, $prefix)){
		return;
	}

	$relativePath = str_replace("\\", DIRECTORY_SEPARATOR, substr($class, strlen($prefix))) . ".php";
	$file = $sourceRoot . DIRECTORY_SEPARATOR . "PrismGhostBlock" . DIRECTORY_SEPARATOR . $relativePath;
	if(is_file($file)){
		require_once $file;
	}
});

$assert = static function(bool $condition, string $message) : void{
	if(!$condition){
		throw new RuntimeException($message);
	}
};

$creativeGroups = new AxolotlBucketLabs\Customies\registry\CreativeGroupRegistry();
$content = new AxolotlBucketLabs\Customies\integration\ContentRegistry();
$blocks = new AxolotlBucketLabs\Customies\registry\BlockRegistry($creativeGroups, $content);
PrismGhostBlock\block\BlockRegistrar::register($blocks);

$ghost = $blocks->get(PrismGhostBlock\block\BlockRegistrar::GHOST_BLOCK_ID);
$invisible = $blocks->get(PrismGhostBlock\block\BlockRegistrar::INVISIBLE_BLOCK_ID);
$assert($ghost instanceof PrismGhostBlock\block\GhostBlock, "The ghost block registry must return its block type");
$assert($invisible instanceof PrismGhostBlock\block\InvisibleBlock, "The invisible block registry must return its block type");
$assert($ghost->getIdInfo()->getTileClass() === PrismGhostBlock\tile\GhostBlockTile::class, "Ghost blocks must retain their tile marker for chunk resend handling");
$assert(count($ghost->getCollisionBoxes()) === 1 && $ghost->getCollisionBoxes()[0]->isCube(), "Ghost blocks must use the server's full-block collision box");
$assert(count($invisible->getCollisionBoxes()) === 1 && $invisible->getCollisionBoxes()[0]->isCube(), "Invisible blocks must use the server's full-block collision box");

$palettes = [];
foreach($content->appendBlockPalette([]) as $entry){
	$palettes[$entry->getName()] = $entry;
}
foreach([
	PrismGhostBlock\block\BlockRegistrar::GHOST_BLOCK_ID => "tile.prism:ghost_block.name",
	PrismGhostBlock\block\BlockRegistrar::INVISIBLE_BLOCK_ID => "tile.prism:invisible_block.name"
] as $identifier => $displayName){
	$entry = $palettes[$identifier] ?? throw new RuntimeException("Missing dynamic block palette entry $identifier");
	$components = $entry->getStates()->getRoot()->getCompoundTag("components");
	$materials = $components?->getCompoundTag("minecraft:material_instances")?->getCompoundTag("*");
	$assert($components?->getString("minecraft:display_name") === $displayName, "Block palette display name must match the resource pack language key");
	$assert($components?->getString("minecraft:geometry") === "minecraft:geometry.full_block", "Block palette must use the full-block geometry");
	$assert($materials?->getString("texture") === $identifier, "Block palette texture must match its resource pack atlas key");
	$assert($materials?->getString("render_method") === "alpha_test", "Block palette must preserve alpha-test rendering");
}

$content->closeRegistration();
$translator = pocketmine\network\mcpe\convert\TypeConverter::getInstance()->getBlockTranslator();
$ghostRuntimeId = $translator->internalIdToNetworkId($ghost->getStateId());
$invisibleRuntimeId = $translator->internalIdToNetworkId($invisible->getStateId());

foreach([
	pocketmine\network\mcpe\protocol\UpdateBlockPacket::DATA_LAYER_NORMAL => $invisibleRuntimeId,
	pocketmine\network\mcpe\protocol\UpdateBlockPacket::DATA_LAYER_LIQUID => $ghostRuntimeId
] as $layerId => $runtimeId){
	$packet = pocketmine\network\mcpe\protocol\UpdateBlockPacket::create(
		new pocketmine\network\mcpe\protocol\types\BlockPosition(12, 34, 56),
		$runtimeId,
		pocketmine\network\mcpe\protocol\UpdateBlockPacket::FLAG_NETWORK,
		$layerId
	);
	$writer = new pmmp\encoding\ByteBufferWriter();
	$packet->encode($writer);
	$decodedPacket = new pocketmine\network\mcpe\protocol\UpdateBlockPacket();
	$decodedPacket->decode(new pmmp\encoding\ByteBufferReader($writer->getData()));
	$assert(
		$decodedPacket->blockPosition->equals(new pocketmine\network\mcpe\protocol\types\BlockPosition(12, 34, 56)),
		"UpdateBlockPacket must preserve overlay coordinates"
	);
	$assert($decodedPacket->blockRuntimeId === $runtimeId, "UpdateBlockPacket must preserve the selected layer runtime ID");
	$assert($decodedPacket->flags === pocketmine\network\mcpe\protocol\UpdateBlockPacket::FLAG_NETWORK, "UpdateBlockPacket must preserve network flags");
	$assert($decodedPacket->dataLayerId === $layerId, "UpdateBlockPacket must preserve the selected data layer");
}

$pack = new pocketmine\resourcepacks\ZippedResourcePack(dirname(__DIR__, 2) . "/resources/pack.zip");
$assert($pack->getPackId() === "bab3086d-9e73-4f5a-b856-5c92ce201eb3", "The bundled resource pack must load through Axolotl-MP's pack loader");
$packArchive = new ZipArchive();
$assert($packArchive->open(dirname(__DIR__, 2) . "/resources/pack.zip") === true, "The bundled resource pack must be readable as ZIP");
$packLicense = $packArchive->getFromName("LICENSE");
$packArchive->close();
$assert(is_string($packLicense) && str_contains($packLicense, "GNU GENERAL PUBLIC LICENSE"), "The bundled pack must include its GPL license text");

echo "PASS: Customies block registration, server collision, Bedrock palette and layer packet round trips, and resource pack loading", PHP_EOL;
