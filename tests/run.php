<?php

declare(strict_types=1);

require dirname(__DIR__) . "/src/PrismGhostBlock/OverlayTracker.php";

use PrismGhostBlock\OverlayTracker;

$assert = static function(bool $condition, string $message) : void{
	if(!$condition){
		throw new RuntimeException($message);
	}
};

$tracker = new OverlayTracker();
$session = new stdClass();
$world = new stdClass();
$otherWorld = new stdClass();
$tracker->mark($session, $world, "1:2:3", 0, 0);

$assert(!$tracker->forget($session, $world, "1:2:4", 0, 0), "An untracked block position must not clear a client overlay");
$assert(!$tracker->forget($session, $otherWorld, "1:2:3", 0, 0), "An overlay from another world must not clear this world's block");
$assert(!$tracker->forget($session, $world, "1:2:3", 0, 0), "Changing worlds must discard stale overlay positions");

$tracker->mark($session, $world, "0:1:0", 0, 0);
$tracker->mark($session, $world, "16:1:0", 1, 0);
$tracker->mark($session, $world, "32:1:0", 2, 0);
$tracker->updateViewArea($session, $world, 0, 0, 1);
$assert(!$tracker->forget($session, $world, "32:1:0", 2, 0), "Moving the view area must discard overlays outside its range");
$assert($tracker->forget($session, $world, "0:1:0", 0, 0), "An in-range overlay must be retained");
$assert(!$tracker->forget($session, $world, "0:1:0", 0, 0), "A cleared overlay must not be cleared twice");

$tracker->mark($session, $world, "17:1:0", 1, 0);
$tracker->updateViewArea($session, $world, 0, 0, 1);
$assert($tracker->forget($session, $world, "17:1:0", 1, 0), "Repeated view-area updates must preserve newly tracked in-range overlays");
$assert($tracker->forget($session, $world, "16:1:0", 1, 0), "Removing one overlay must preserve other positions in the same chunk");

$mapProperty = new ReflectionProperty(OverlayTracker::class, "bySession");
$map = $mapProperty->getValue($tracker);
if(!$map instanceof WeakMap){
    throw new RuntimeException("Overlay tracking must use weak session references");
}
$tracker->mark($session, $world, "1:2:3", 0, 0);
unset($session);
gc_collect_cycles();
$assert(count($map) === 0, "Disconnected sessions must not be retained by the overlay tracker");

echo "PASS: overlay ownership, world transitions, view-area pruning, one-time cleanup, and weak session references", PHP_EOL;
