<?php

declare(strict_types=1);

namespace PrismGhostBlock\listener;

use pocketmine\block\Air;
use pocketmine\block\Block;
use pocketmine\event\EventPriority;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerPostChunkSendEvent;
use pocketmine\event\player\PlayerViewDistanceChangeEvent;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use pocketmine\player\Player;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use PrismGhostBlock\block\BlockRegistrar;
use PrismGhostBlock\block\GhostBlock;
use PrismGhostBlock\Loader;
use PrismGhostBlock\OverlayTracker;
use PrismGhostBlock\tile\GhostBlockTile;

final class EventListener{
	private Block $ghostBlockPrototype;
	private Block $invisibleBlockPrototype;
	private OverlayTracker $overlayTracker;

	public function __construct(private Loader $loader){
		$this->ghostBlockPrototype = $loader->getBlockRegistry()->get(BlockRegistrar::GHOST_BLOCK_ID);
		$this->invisibleBlockPrototype = $loader->getBlockRegistry()->get(BlockRegistrar::INVISIBLE_BLOCK_ID);
		$this->overlayTracker = new OverlayTracker();

		$pluginManager = $loader->getServer()->getPluginManager();
		$pluginManager->registerEvent(DataPacketSendEvent::class, $this->onDataPacketSend(...), EventPriority::LOWEST, $loader);
		$pluginManager->registerEvent(PlayerMoveEvent::class, $this->onPlayerMove(...), EventPriority::LOWEST, $loader);
		$pluginManager->registerEvent(PlayerPostChunkSendEvent::class, $this->onPlayerPostChunkSend(...), EventPriority::LOWEST, $loader);
		$pluginManager->registerEvent(PlayerViewDistanceChangeEvent::class, $this->onPlayerViewDistanceChange(...), EventPriority::LOWEST, $loader);
	}

	public function onDataPacketSend(DataPacketSendEvent $event) : void{
		foreach($event->getPackets() as $packet){
			if(!$packet instanceof UpdateBlockPacket || $packet->dataLayerId === UpdateBlockPacket::DATA_LAYER_LIQUID){
				continue;
			}

			$targets = $event->getTargets();
			$broadcastWorld = null;
			foreach($targets as $target){
				$targetPlayer = $target->getPlayer();
				if($targetPlayer === null){
					continue;
				}
				if($broadcastWorld !== null && $broadcastWorld !== $targetPlayer->getWorld()){
					continue 2;
				}
				$broadcastWorld = $targetPlayer->getWorld();
			}

			foreach($targets as $session){
				if(!$session->isConnected()){
					continue;
				}
				$player = $session->getPlayer();
				if($player !== null){
					$this->processPacket($session, $player, $packet);
				}
			}
		}
	}

	private function processPacket(NetworkSession $session, Player $player, UpdateBlockPacket $packet) : void{
		$world = $player->getWorld();
		$this->overlayTracker->enterWorld($session, $world);
		$position = new Vector3(
			$packet->blockPosition->getX(),
			$packet->blockPosition->getY(),
			$packet->blockPosition->getZ()
		);
		$block = $world->getBlock($position);
		if(!$block instanceof GhostBlock){
			if($this->overlayTracker->forget(
				$session,
				$world,
				self::positionKey($position),
				$position->getFloorX() >> 4,
				$position->getFloorZ() >> 4
			)){
				$session->sendDataPacket(UpdateBlockPacket::create(
					$packet->blockPosition,
					$session->getTypeConverter()->getBlockTranslator()->internalIdToNetworkId(\pocketmine\block\VanillaBlocks::AIR()->getStateId()),
					UpdateBlockPacket::FLAG_NETWORK,
					UpdateBlockPacket::DATA_LAYER_LIQUID
				));
			}
			$this->refreshGhostNeighbors($session, $position, $world);
			return;
		}

		[$primary, $overlay] = $this->processBlock($session, $position, $world);
		$packet->blockRuntimeId = $primary->blockRuntimeId;
		$packet->dataLayerId = UpdateBlockPacket::DATA_LAYER_NORMAL;
		$session->sendDataPacket($overlay);
		$this->refreshGhostNeighbors($session, $position, $world);
	}

	public function onPlayerMove(PlayerMoveEvent $event) : void{
		$from = $event->getFrom();
		$to = $event->getTo();
		if(
			$from->getWorld() === $to->getWorld() &&
			($from->getFloorX() >> 4) === ($to->getFloorX() >> 4) &&
			($from->getFloorZ() >> 4) === ($to->getFloorZ() >> 4)
		){
			return;
		}

		$player = $event->getPlayer();
		$this->updateViewArea($player, $to->getWorld(), $to, $player->getViewDistance());
	}

	public function onPlayerPostChunkSend(PlayerPostChunkSendEvent $event) : void{
		$player = $event->getPlayer();
		$world = $player->getWorld();
		$this->updateViewArea($player, $world, $player->getPosition(), $player->getViewDistance());
		$chunk = $world->getChunk($event->getChunkX(), $event->getChunkZ());
		if(!$chunk instanceof Chunk){
			return;
		}

		foreach($chunk->getTiles() as $tile){
			if(!$player->isConnected()){
				break;
			}
			if($tile instanceof GhostBlockTile){
				$this->processSendingChunk($tile, $player);
			}
		}
	}

	public function onPlayerViewDistanceChange(PlayerViewDistanceChangeEvent $event) : void{
		$player = $event->getPlayer();
		$this->updateViewArea($player, $player->getWorld(), $player->getPosition(), $event->getNewDistance());
	}

	private function updateViewArea(Player $player, World $world, Vector3 $position, int $viewDistance) : void{
		if($viewDistance < 0){
			return;
		}
		$this->overlayTracker->updateViewArea(
			$player->getNetworkSession(),
			$world,
			$position->getFloorX() >> 4,
			$position->getFloorZ() >> 4,
			$viewDistance
		);
	}

	private function processSendingChunk(GhostBlockTile $tile, Player $player) : void{
		$position = $tile->getPosition();
		$world = $player->getWorld();
		$block = $world->getBlock($position);
		if(!$block instanceof GhostBlock){
			return;
		}

		$session = $player->getNetworkSession();
		$runtimeId = $session->getTypeConverter()->getBlockTranslator()->internalIdToNetworkId($block->getStateId());
		$session->sendDataPacket(UpdateBlockPacket::create(
			new BlockPosition($position->getFloorX(), $position->getFloorY(), $position->getFloorZ()),
			$runtimeId,
			UpdateBlockPacket::FLAG_NETWORK,
			UpdateBlockPacket::DATA_LAYER_NORMAL
		));
	}

	private function refreshGhostNeighbors(NetworkSession $session, Vector3 $position, World $world) : void{
		/** @var list<array{Vector3, int}> $queue */
		$queue = [];
		foreach($position->sidesArray() as $adjacentPosition){
			if($world->getBlock($adjacentPosition) instanceof GhostBlock){
				$queue[] = [$adjacentPosition, 1];
			}
		}

		/** @var array<string, true> $visited */
		$visited = [];
		for($index = 0; isset($queue[$index]); ++$index){
			[$ghostPosition, $distance] = $queue[$index];
			$key = self::positionKey($ghostPosition);
			if(isset($visited[$key])){
				continue;
			}
			$visited[$key] = true;

			[, $overlay] = $this->processBlock($session, $ghostPosition, $world);
			$session->sendDataPacket($overlay);
			if($distance >= 3){
				continue;
			}
			foreach($ghostPosition->sidesArray() as $neighborPosition){
				if($world->getBlock($neighborPosition) instanceof GhostBlock){
					$queue[] = [$neighborPosition, $distance + 1];
				}
			}
		}
	}

	/** @return array{UpdateBlockPacket, UpdateBlockPacket} */
	private function processBlock(NetworkSession $session, Vector3 $position, World $world) : array{
		$fallback = null;
		$found = null;
		foreach($position->sidesArray() as $adjacentPosition){
			$adjacentBlock = $world->getBlock($adjacentPosition);
			if($adjacentBlock instanceof Air){
				continue;
			}
			if(!$adjacentBlock instanceof GhostBlock){
				$fallback = $adjacentBlock;
				break;
			}
			$found ??= $adjacentBlock->getDisplayedBlock();
		}

		$displayedBlock = $fallback ?? $found ?? $this->ghostBlockPrototype;
		$blockPosition = new BlockPosition($position->getFloorX(), $position->getFloorY(), $position->getFloorZ());
		$translator = $session->getTypeConverter()->getBlockTranslator();
		$this->overlayTracker->mark(
			$session,
			$world,
			self::positionKey($position),
			$position->getFloorX() >> 4,
			$position->getFloorZ() >> 4
		);

		return [
			UpdateBlockPacket::create(
				$blockPosition,
				$translator->internalIdToNetworkId($this->invisibleBlockPrototype->getStateId()),
				UpdateBlockPacket::FLAG_NETWORK,
				UpdateBlockPacket::DATA_LAYER_NORMAL
			),
			UpdateBlockPacket::create(
				$blockPosition,
				$translator->internalIdToNetworkId($displayedBlock->getStateId()),
				UpdateBlockPacket::FLAG_NETWORK,
				UpdateBlockPacket::DATA_LAYER_LIQUID
			)
		];
	}

	private static function positionKey(Vector3 $position) : string{
		return $position->getFloorX() . ":" . $position->getFloorY() . ":" . $position->getFloorZ();
	}
}
