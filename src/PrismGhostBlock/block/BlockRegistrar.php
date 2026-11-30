<?php

declare(strict_types=1);

namespace PrismGhostBlock\block;

use AxolotlBucketLabs\Customies\CreativeInventoryInfo;
use AxolotlBucketLabs\Customies\registry\BlockRegistry;
use pocketmine\block\Block;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\convert\BlockStateReader;
use pocketmine\inventory\CreativeCategory;
use pocketmine\nbt\tag\CompoundTag;

final class BlockRegistrar{
	public const GHOST_BLOCK_ID = "prism:ghost_block";
	public const INVISIBLE_BLOCK_ID = "prism:invisible_block";

	public static function register(BlockRegistry $blocks) : void{
		$creativeInfo = new CreativeInventoryInfo(CreativeCategory::CONSTRUCTION);
		$blocks->register(
			self::GHOST_BLOCK_ID,
			static fn(int $typeId) : Block => new GhostBlock($typeId),
			static fn(Block $block) : BlockStateData => BlockStateData::current(self::GHOST_BLOCK_ID, []),
			static fn(int $typeId, BlockStateReader $state) : Block => new GhostBlock($typeId),
			self::blockPalette("tile.prism:ghost_block.name", self::GHOST_BLOCK_ID),
			creativeInfo: $creativeInfo
		);
		$blocks->register(
			self::INVISIBLE_BLOCK_ID,
			static fn(int $typeId) : Block => new InvisibleBlock($typeId),
			static fn(Block $block) : BlockStateData => BlockStateData::current(self::INVISIBLE_BLOCK_ID, []),
			static fn(int $typeId, BlockStateReader $state) : Block => new InvisibleBlock($typeId),
			self::blockPalette("tile.prism:invisible_block.name", self::INVISIBLE_BLOCK_ID),
			creativeInfo: $creativeInfo
		);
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
