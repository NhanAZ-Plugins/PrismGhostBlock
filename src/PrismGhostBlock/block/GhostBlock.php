<?php

declare(strict_types=1);

namespace PrismGhostBlock\block;

use pocketmine\block\Air;
use pocketmine\block\Block;
use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\Transparent;
use pocketmine\item\ToolTier;
use PrismGhostBlock\tile\GhostBlockTile;

final class GhostBlock extends Transparent{
	public function __construct(int $typeId){
		parent::__construct(
			new BlockIdentifier($typeId, GhostBlockTile::class),
			"Ghost Block",
			new BlockTypeInfo(BlockBreakInfo::pickaxe(5.0, ToolTier::IRON, 5.0))
		);
	}

	public function getDisplayedBlock(int $depth = 0) : ?Block{
		if($depth > 3){
			return null;
		}

		$world = $this->getPosition()->getWorld();
		$position = $this->getPosition();
		$fallback = null;

		foreach($position->sidesArray() as $adjacentPosition){
			$adjacentBlock = $world->getBlock($adjacentPosition);
			if($adjacentBlock instanceof Air){
				continue;
			}
			if(!$adjacentBlock instanceof self){
				return $adjacentBlock;
			}
			$fallback ??= $adjacentBlock->getDisplayedBlock($depth + 1);
		}

		return $fallback;
	}
}
