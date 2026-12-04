<?php

declare(strict_types=1);

namespace PrismGhostBlock\block;

use AxolotlBucketLabs\Customies\Block\BlockDefinition;
use AxolotlBucketLabs\Customies\Block\BlockPalette;
use AxolotlBucketLabs\Customies\Item\CreativeInventoryInfo;
use AxolotlBucketLabs\Customies\Registry\BlockRegistry;
use pocketmine\block\Block;
use pocketmine\inventory\CreativeCategory;
use pocketmine\nbt\tag\CompoundTag;

final class BlockRegistrar{
	public const GHOST_BLOCK_ID = "prism:ghost_block";
	public const INVISIBLE_BLOCK_ID = "prism:invisible_block";

	public static function register(BlockRegistry $blocks) : void{
		$creativeInfo = new CreativeInventoryInfo(category: CreativeCategory::CONSTRUCTION);
		$blocks->register(new BlockDefinition(
			identifier: self::GHOST_BLOCK_ID,
			factory: static fn(int $typeId) : GhostBlock => new GhostBlock($typeId),
			palette: BlockPalette::fromNbt(self::blockPalette("tile.prism:ghost_block.name", self::GHOST_BLOCK_ID)),
			creativeInfo: $creativeInfo
		));
		$blocks->register(new BlockDefinition(
			identifier: self::INVISIBLE_BLOCK_ID,
			factory: static fn(int $typeId) : InvisibleBlock => new InvisibleBlock($typeId),
			palette: BlockPalette::fromNbt(self::blockPalette("tile.prism:invisible_block.name", self::INVISIBLE_BLOCK_ID)),
			creativeInfo: $creativeInfo
		));
	}

	private static function blockPalette(string $displayName, string $texture) : CompoundTag{
		return CompoundTag::create()->setTag("components", CompoundTag::create()
			->setString("minecraft:display_name", $displayName)
			->setString("minecraft:geometry", "minecraft:geometry.full_block")
			->setTag("minecraft:material_instances", CompoundTag::create()
				->setTag("*", CompoundTag::create()
					->setString("texture", $texture)
					->setString("render_method", "alpha_test"))));
	}
}
