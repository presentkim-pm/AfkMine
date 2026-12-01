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

namespace kim\present\afkmine\data;

use kim\present\afkmine\Main;
use kim\present\afkmine\utils\JsonFile;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\Server;

class MineManager{

    private static ?self $instance = null;
    private Main $plugin;

    /** @var Mine[] */
    private array $mines = [];

    /** Whether mines.json exists but could not be read, so it must not be overwritten */
    private bool $loadFailed = false;

    public function __construct(Main $plugin){
        self::$instance = $this;
        $this->plugin = $plugin;
        $this->loadMines();
    }

    public static function getInstance() : self{
        $instance = self::$instance;
        if($instance === null){
            throw new \LogicException('MineManager not initialized');
        }
        return $instance;
    }

    public function tick() : void{
        foreach($this->mines as $mine){
            $mine->tick();
        }
    }

    public function saveMine(MineData $data) : void{
        $mine = new Mine($data);
        $this->mines[$data->name] = $mine;
        $this->saveToDisk();
        $this->loadChunksForMine($data);
        $mine->fillAllOres();
    }

    /**
     * Returns all registered mines indexed by name.
     *
     * @return Mine[]
     */
    public function getMines() : array{
        return $this->mines;
    }

    /**
     * Deletes a mine by name and removes its miner entity if present.
     *
     * @param string $name
     *
     * @return bool True if a mine was removed.
     */
    public function deleteMine(string $name) : bool{
        if(!isset($this->mines[$name])){
            return false;
        }

        $mine = $this->mines[$name];

        // Restore original blocks for all ore spots before removing the mine.
        $data = $mine->data;
        if($data->originalBlockStates !== []){
            $world = Server::getInstance()->getWorldManager()->getWorldByName($data->worldName);
            if($world === null){
                Server::getInstance()->getWorldManager()->loadWorld($data->worldName);
                $world = Server::getInstance()->getWorldManager()->getWorldByName($data->worldName);
            }

            if($world !== null){
                $registry = RuntimeBlockStateRegistry::getInstance();
                foreach($data->oreSpots as $hash => $entry){
                    $stateId = $data->originalBlockStates[$hash] ?? null;
                    if($stateId === null || !$registry->hasStateId($stateId)){
                        continue;
                    }
                    $world->setBlock($entry->vec, $registry->fromStateId($stateId));
                }
            }
        }

        $miner = $mine->getMiner();
        if($miner !== null && !$miner->isClosed()){
            $miner->flagForDespawn();
        }

        unset($this->mines[$name]);
        $this->saveToDisk();

        return true;
    }

    private function getDataPath() : string{
        return $this->plugin->getDataFolder() . "mines.json";
    }

    private function loadMines() : void{
        $path = $this->getDataPath();
        $data = JsonFile::read($path);
        if($data === null){
            if(file_exists($path) || file_exists($path . ".bak")){
                //Keep the broken file as it is: saving now would replace every mine with an empty list
                $this->loadFailed = true;
                $this->plugin->getLogger()->error("Failed to read $path, mines will not be saved until the file is fixed");
            }
            return;
        }

        foreach($data as $mineArr){
            if(!is_array($mineArr)){
                continue;
            }
            $mineData = MineData::fromArray($mineArr);
            if(!$mineData->isValid()){
                continue;
            }
            $this->mines[$mineData->name] = new Mine($mineData);
            $this->loadChunksForMine($mineData);
        }
    }

    private function saveToDisk() : void{
        $path = $this->getDataPath();
        if($this->loadFailed){
            $this->plugin->getLogger()->error("Skipped saving $path because it could not be read");
            return;
        }

        $data = [];
        foreach($this->mines as $mine){
            $data[] = $mine->data->jsonSerialize();
        }
        try{
            JsonFile::write($path, $data);
        }catch(\JsonException | \RuntimeException $e){
            $this->plugin->getLogger()->error("Failed to save $path: " . $e->getMessage());
        }
    }

    private function loadChunksForMine(MineData $data) : void{
        $world = Server::getInstance()->getWorldManager()->getWorldByName($data->worldName);
        if($world === null){
            Server::getInstance()->getWorldManager()->loadWorld($data->worldName);
            $world = Server::getInstance()->getWorldManager()->getWorldByName($data->worldName);
        }

        if($world === null){
            return;
        }

        // Load chunks for all important spots
        $points = array_merge(
            $data->getOreSpotsFlat(),
            $data->cameraPoints,
            [$data->spawnPos, $data->hidePos]
        );

        foreach($points as $pos){
            if($pos === null){
                continue;
            }
            $cx = ((int) $pos->x) >> 4;
            $cz = ((int) $pos->z) >> 4;
            $world->loadChunk($cx, $cz);
            // In PMMP 5, keeping chunk loaded might require adding a chunk loader.
            // For now, we just ensure they are loaded at startup.
            // Ideally, we register a loader for the area.
        }
    }

    public function getMine(string $name) : ?Mine{
        return $this->mines[$name] ?? null;
    }

    public function getRandomMine() : ?Mine{
        if($this->mines === []){
            return null;
        }
        return $this->mines[array_rand($this->mines)];
    }

    public function getRandomAvailableMineFor(string $playerName) : ?Mine{
        if($this->mines === []){
            return null;
        }

        $candidates = [];
        foreach($this->mines as $mine){
            if(!$mine->data->isValid()){
                continue;
            }
            $owner = $mine->getCurrentPlayerName();
            if($owner === null || $owner === $playerName){
                $candidates[] = $mine;
            }
        }

        if($candidates === []){
            return null;
        }

        return $candidates[array_rand($candidates)];
    }
}
