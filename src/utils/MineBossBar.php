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

namespace kim\present\afkmine\utils;

use pocketmine\entity\Entity;
use pocketmine\network\mcpe\protocol\BossEventPacket;
use pocketmine\network\mcpe\protocol\types\BossBarColor;
use pocketmine\player\Player;

/**
 * A boss bar of one player, sent with {@link BossEventPacket} (PocketMine has no boss bar API).
 *
 * Only the changed parts are sent again, so it is cheap to call {@link update()} every second.
 */
final class MineBossBar{

    private readonly int $id;
    private bool $shown = false;
    private string $title = "";
    private float $percent = 0.0;

    public function __construct(){
        $this->id = Entity::nextRuntimeId();
    }

    public function isShown() : bool{
        return $this->shown;
    }

    /**
     * Shows the bar, or updates the title and the filled ratio of the shown bar.
     *
     * @param float $percent filled ratio from 0.0 to 1.0
     */
    public function update(Player $player, string $title, float $percent, BossBarColor $color = BossBarColor::GREEN) : void{
        $percent = max(0.0, min(1.0, $percent));
        $session = $player->getNetworkSession();

        if(!$this->shown){
            $session->sendDataPacket(BossEventPacket::show($this->id, $title, $percent, $color));
            $this->shown = true;
        }else{
            if($title !== $this->title){
                $session->sendDataPacket(BossEventPacket::title($this->id, $title));
            }
            if($percent !== $this->percent){
                $session->sendDataPacket(BossEventPacket::healthPercent($this->id, $percent));
            }
        }
        $this->title = $title;
        $this->percent = $percent;
    }

    public function hide(Player $player) : void{
        if(!$this->shown){
            return;
        }
        $this->shown = false;
        if($player->isConnected()){
            $player->getNetworkSession()->sendDataPacket(BossEventPacket::hide($this->id));
        }
    }
}
