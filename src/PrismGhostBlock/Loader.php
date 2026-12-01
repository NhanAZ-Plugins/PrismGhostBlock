<?php

declare(strict_types=1);

namespace PrismGhostBlock;

use AxolotlBucketLabs\Customies\Customies;
use AxolotlBucketLabs\Customies\registry\BlockRegistry;
use AxolotlBucketLabs\ResourcePackManager\ResourcePackManager;
use pocketmine\block\tile\TileFactory;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginBase;
use pocketmine\plugin\PluginException;
use PrismGhostBlock\block\BlockRegistrar;
use PrismGhostBlock\listener\EventListener;
use PrismGhostBlock\tile\GhostBlockTile;

final class Loader extends PluginBase{
	private BlockRegistry $blocks;

	protected function onEnable() : void{
		$customies = $this->getServer()->getPluginManager()->getPlugin("Customies");
		if(!$customies instanceof Customies){
			throw new PluginException("PrismGhostBlock requires the AxolotlBucketLabs Customies plugin");
		}
		$this->blocks = $customies->getBlocks();

		if(!ResourcePackManager::compileAndRegister($this, forceRequired: $this->getServer()->getResourcePackManager()->resourcePacksRequired())){
			throw new DisablePluginException();
		}
		TileFactory::getInstance()->register(GhostBlockTile::class, [BlockRegistrar::GHOST_BLOCK_ID]);
		BlockRegistrar::register($this->blocks);
		new EventListener($this);
	}

	protected function onDisable() : void{
		ResourcePackManager::unregister($this);
	}

	public function getBlockRegistry() : BlockRegistry{
		return $this->blocks;
	}
}
