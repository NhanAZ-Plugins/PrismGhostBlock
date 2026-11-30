<?php

declare(strict_types=1);

namespace PrismGhostBlock;

use InvalidArgumentException;
use WeakMap;

/** Tracks client overlays only for chunks that remain inside the player's view area. */
final class OverlayTracker{
	/**
	 * @var WeakMap<object, array{
	 *     world: object,
	 *     chunks: array<string, array{chunkX: int, chunkZ: int, positions: array<string, true>}>,
	 *     centerX: ?int,
	 *     centerZ: ?int,
	 *     radius: ?int
	 * }>
	 */
	private WeakMap $bySession;

	public function __construct(){
		$this->bySession = new WeakMap();
	}

	public function mark(object $session, object $world, string $position, int $chunkX, int $chunkZ) : void{
		$this->enterWorld($session, $world);
		$state = $this->bySession[$session] ?? self::emptyState($world);
		$chunkKey = self::chunkKey($chunkX, $chunkZ);
		$chunk = $state["chunks"][$chunkKey] ?? [
			"chunkX" => $chunkX,
			"chunkZ" => $chunkZ,
			"positions" => []
		];
		$chunk["positions"][$position] = true;
		$state["chunks"][$chunkKey] = $chunk;
		$this->bySession[$session] = $state;
	}

	public function enterWorld(object $session, object $world) : void{
		$state = $this->bySession[$session] ?? null;
		if($state !== null && $state["world"] !== $world){
			unset($this->bySession[$session]);
		}
	}

	public function updateViewArea(object $session, object $world, int $centerX, int $centerZ, int $radius) : void{
		if($radius < 0){
			throw new InvalidArgumentException("View distance cannot be negative");
		}

		$this->enterWorld($session, $world);
		$state = $this->bySession[$session] ?? null;
		if($state === null || (
			$state["centerX"] === $centerX &&
			$state["centerZ"] === $centerZ &&
			$state["radius"] === $radius
		)){
			return;
		}

		foreach($state["chunks"] as $key => $chunk){
			if(abs($chunk["chunkX"] - $centerX) > $radius || abs($chunk["chunkZ"] - $centerZ) > $radius){
				unset($state["chunks"][$key]);
			}
		}
		if($state["chunks"] === []){
			unset($this->bySession[$session]);
			return;
		}

		$state["centerX"] = $centerX;
		$state["centerZ"] = $centerZ;
		$state["radius"] = $radius;
		$this->bySession[$session] = $state;
	}

	public function forget(object $session, object $world, string $position, int $chunkX, int $chunkZ) : bool{
		$state = $this->bySession[$session] ?? null;
		if($state !== null && $state["world"] !== $world){
			unset($this->bySession[$session]);
			return false;
		}
		if($state === null){
			return false;
		}

		$chunkKey = self::chunkKey($chunkX, $chunkZ);
		$chunk = $state["chunks"][$chunkKey] ?? null;
		if($chunk === null || !isset($chunk["positions"][$position])){
			return false;
		}
		unset($chunk["positions"][$position]);
		if($chunk["positions"] === []){
			unset($state["chunks"][$chunkKey]);
		}else{
			$state["chunks"][$chunkKey] = $chunk;
		}
		if($state["chunks"] === []){
			unset($this->bySession[$session]);
		}else{
			$this->bySession[$session] = $state;
		}
		return true;
	}

	/**
	 * @return array{
	 *     world: object,
	 *     chunks: array<string, array{chunkX: int, chunkZ: int, positions: array<string, true>}>,
	 *     centerX: ?int,
	 *     centerZ: ?int,
	 *     radius: ?int
	 * }
	 */
	private static function emptyState(object $world) : array{
		return [
			"world" => $world,
			"chunks" => [],
			"centerX" => null,
			"centerZ" => null,
			"radius" => null
		];
	}

	private static function chunkKey(int $chunkX, int $chunkZ) : string{
		return $chunkX . ":" . $chunkZ;
	}
}
