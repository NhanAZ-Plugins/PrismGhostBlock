<?php

declare(strict_types=1);

namespace PrismGhostBlock\block;

use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\Transparent;
use pocketmine\item\ToolTier;

final class InvisibleBlock extends Transparent{
	public function __construct(int $typeId){
		parent::__construct(
			new BlockIdentifier($typeId),
			"Invisible Block",
			new BlockTypeInfo(BlockBreakInfo::pickaxe(5.0, ToolTier::IRON, 5.0))
		);
	}
}
