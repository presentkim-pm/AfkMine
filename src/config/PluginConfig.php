<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\afkmine\config;

use kim\present\configreader\ConfigReader;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;

/**
 * Typed config values for AFKMine. Load once from Config and reuse.
 *
 * @see PluginBase::getConfig()
 */
final readonly class PluginConfig{

    public int $rewardIntervalTicks;
    public int $rewardMaxItemsPerTick;
    public float $movementGraceSeconds;
    public float $movementMinDistanceSquared;
    public float $cameraOffsetMax;
    public float $cameraHoldSeconds;
    public float $maxAfkSeconds;
    public bool $feedbackSound;
    public bool $progressBar;
    public bool $toast;

    private function __construct(
        int $rewardIntervalTicks,
        int $rewardMaxItemsPerTick,
        float $movementGraceSeconds,
        float $movementMinDistanceSquared,
        float $cameraOffsetMax,
        float $cameraHoldSeconds,
        float $maxAfkSeconds,
        bool $feedbackSound,
        bool $progressBar,
        bool $toast
    ){
        $this->rewardIntervalTicks = $rewardIntervalTicks;
        $this->rewardMaxItemsPerTick = $rewardMaxItemsPerTick;
        $this->movementGraceSeconds = max(0.0, $movementGraceSeconds);
        $this->movementMinDistanceSquared = max(0.0, $movementMinDistanceSquared);
        $this->cameraOffsetMax = max(0.0, min(1.0, $cameraOffsetMax));
        $this->cameraHoldSeconds = max(0.0, $cameraHoldSeconds);
        $this->maxAfkSeconds = max(0.0, $maxAfkSeconds);
        $this->feedbackSound = $feedbackSound;
        $this->progressBar = $progressBar;
        $this->toast = $toast;
    }

    /**
     * @param \Logger|null $logger where to log the warnings about invalid values
     */
    public static function fromConfig(Config $config, ?\Logger $logger = null) : self{
        $reader = ConfigReader::fromConfig($config);

        $rewardIntervalTicks = $reader->ticks("reward-interval", 10);
        $rewardMaxItems = $reader->int("reward-max-items-per-tick", 0, 0);

        $movementGrace = $reader->float("movement-grace-seconds", 3.0, 0.0);
        $movementMinDist = $reader->float("movement-min-distance", 0.1, 0.0);

        $cameraOffset = $reader->float("camera-offset-max", 0.6, 0.0, 1.0);
        $cameraHold = $reader->float("camera-hold-seconds", 5.0, 0.0);
        $maxAfk = $reader->float("max-afk-seconds", 0.0, 0.0);
        $feedbackSound = $reader->bool("feedback-sound", true);
        $progressBar = $reader->bool("progress-bar", true);
        $toast = $reader->bool("toast", true);

        if($logger !== null){
            $reader->logWarnings($logger);
        }

        return new self(
            $rewardIntervalTicks,
            $rewardMaxItems,
            $movementGrace,
            $movementMinDist ** 2,
            $cameraOffset,
            $cameraHold,
            $maxAfk,
            $feedbackSound,
            $progressBar,
            $toast
        );
    }
}
