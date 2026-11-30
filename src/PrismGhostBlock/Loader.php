<?php

declare(strict_types=1);

namespace PrismGhostBlock;

use AxolotlBucketLabs\Customies\Customies;
use AxolotlBucketLabs\Customies\registry\BlockRegistry;
use AxolotlBucketLabs\ResourcePackManager\ResourcePackManager;
use pocketmine\block\tile\TileFactory;
use pocketmine\plugin\PluginBase;
use pocketmine\plugin\PluginException;
use pocketmine\resourcepacks\ResourcePackException;
use pocketmine\resourcepacks\ZippedResourcePack;
use PrismGhostBlock\block\BlockRegistrar;
use PrismGhostBlock\listener\EventListener;
use PrismGhostBlock\tile\GhostBlockTile;
use Symfony\Component\Filesystem\Path;

final class Loader extends PluginBase{
	private BlockRegistry $blocks;
	private ?string $packPath = null;

	protected function onLoad() : void{
		$this->saveResource("pack.zip");
	}

	protected function onEnable() : void{
		$customies = $this->getServer()->getPluginManager()->getPlugin("Customies");
		if(!$customies instanceof Customies){
			throw new PluginException("PrismGhostBlock requires the AxolotlBucketLabs Customies plugin");
		}
		$this->blocks = $customies->getBlocks();

		$this->registerResourcePack();
		TileFactory::getInstance()->register(GhostBlockTile::class, [BlockRegistrar::GHOST_BLOCK_ID]);
		BlockRegistrar::register($this->blocks);
		new EventListener($this);
	}

	private function registerResourcePack() : void{
		$packPath = Path::join($this->getDataFolder(), "pack.zip");
		try{
			$pack = new ZippedResourcePack($packPath);
		}catch(ResourcePackException $e){
			throw new PluginException("Could not load PrismGhostBlock's resource pack", 0, $e);
		}

		$resourcePackManager = $this->getServer()->getResourcePackManager();
		ResourcePackManager::register($this, $packPath, $resourcePackManager->resourcePacksRequired());
		$this->packPath = $packPath;
	}

	protected function onDisable() : void{
		if($this->packPath !== null){
			ResourcePackManager::unregister($this, $this->packPath);
			$this->packPath = null;
		}
	}

	public function getBlockRegistry() : BlockRegistry{
		return $this->blocks;
	}
}
