<?php

declare(strict_types=1);

namespace PrismGhostBlock\Tests\Golem;

use AxolotlBucketLabs\Customies\Customies;
use Golem\Attribute\FreshWorld;
use Golem\Golem;
use Golem\TestCase;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ResourcePackStackPacket;
use pocketmine\network\mcpe\protocol\StartGamePacket;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use PrismGhostBlock\Loader;
use PrismGhostBlock\block\BlockRegistrar;

final class PrismGhostBlockTest extends TestCase{
	#[FreshWorld]
	public function testCustomBlocksAreIncludedInLoginPackets() : \Generator{
		$customies = $this->plugin("Customies");
		if(!$this->plugin("PrismGhostBlock") instanceof Loader || !$customies instanceof Customies){
			$this->fail("PrismGhostBlock and Customies must be enabled");
		}

		$player = yield $this->golem("PrismTester");
		if(!$player instanceof Golem){
			$this->fail("The simulated player must complete login");
		}

		$blockNames = [];
		foreach($player->packets(StartGamePacket::class) as $packet){
			foreach($packet->blockPalette as $entry){
				$blockNames[] = $entry->getName();
			}
		}
		$this->assertContains(BlockRegistrar::GHOST_BLOCK_ID, $blockNames);
		$this->assertContains(BlockRegistrar::INVISIBLE_BLOCK_ID, $blockNames);
		$this->assertNotEmpty($player->packets(ResourcePackStackPacket::class));

		$position = new Vector3($player->position()->getFloorX() + 2, $player->position()->getFloorY(), $player->position()->getFloorZ());
		$world = $player->player()->getWorld();
		$world->setBlock($position, clone $customies->getBlocks()->get(BlockRegistrar::GHOST_BLOCK_ID));
		$world->setBlock($position->add(1, 0, 0), VanillaBlocks::DIAMOND());
		$session = $player->player()->getNetworkSession();
		$translator = $session->getTypeConverter()->getBlockTranslator();
		$invisibleRuntimeId = $translator->internalIdToNetworkId($customies->getBlocks()->get(BlockRegistrar::INVISIBLE_BLOCK_ID)->getStateId());
		$displayedRuntimeId = $translator->internalIdToNetworkId(VanillaBlocks::DIAMOND()->getStateId());
		$normalLayer = false;
		$displayLayer = false;
		foreach($player->packets(UpdateBlockPacket::class) as $packet){
			if($packet->blockPosition->getX() !== $position->getFloorX() || $packet->blockPosition->getY() !== $position->getFloorY() || $packet->blockPosition->getZ() !== $position->getFloorZ()){
				continue;
			}
			$normalLayer = $normalLayer || ($packet->dataLayerId === UpdateBlockPacket::DATA_LAYER_NORMAL && $packet->blockRuntimeId === $invisibleRuntimeId);
			$displayLayer = $displayLayer || ($packet->dataLayerId === UpdateBlockPacket::DATA_LAYER_LIQUID && $packet->blockRuntimeId === $displayedRuntimeId);
		}
		$this->assertTrue($normalLayer, "The server must send the ghost block collision layer");
		$this->assertTrue($displayLayer, "The server must send the adjacent block as the visual overlay");
	}
}
