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

namespace kim\present\afkmine;

use kim\present\afkmine\command\AfkMineCommands;
use kim\present\afkmine\config\PluginConfig;
use kim\present\afkmine\data\MineManager;
use kim\present\afkmine\session\AFKSession;
use kim\present\afkmine\session\CreatorSession;
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\config\CommandConfigTrait;
use kim\present\libmultilingual\traits\MultilingualConfigTrait;
use kim\present\libmultilingual\traits\MultilingualPluginModifiableTrait;
use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\FirstUseHints;
use kim\present\utils\selectionvisualize\BlockPreview;
use kim\present\utils\session\SessionManager;
use kim\present\utils\toast\Toast;
use kim\present\utils\toast\ToastUtils;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\resourcepacks\ResourcePackException;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\SingletonTrait;

class Main extends PluginBase{
    use SingletonTrait;
    use MultilingualPluginModifiableTrait;
    use MultilingualConfigTrait;
    use CommandConfigTrait;

    private PluginConfig $pluginConfig;
    private BlockPreview $blockPreview;

    /**
     * @var SessionManager                          $afkSessionManager
     * @phpstan-var SessionManager<Main,AFKSession> $afkSessionManager
     */
    private SessionManager $afkSessionManager;

    /**
     * @var SessionManager                              $creatorSessionManager
     * @phpstan-var SessionManager<Main,CreatorSession> $creatorSessionManager
     */
    private SessionManager $creatorSessionManager;

    protected function onLoad() : void{
        self::setInstance($this);
    }

    protected function onEnable() : void{
        $this->reloadPluginConfig();
        $this->blockPreview = new BlockPreview($this);
        $this->afkSessionManager = new SessionManager($this, AFKSession::class);
        $this->creatorSessionManager = new SessionManager($this, CreatorSession::class);
        new MineManager($this);

        CompletionRegistry::getInstance()->activate($this);
        AfkMineCommands::register($this);
        FeedbackPreferences::registerCommand($this);

        $this->getScheduler()->scheduleRepeatingTask(new ClosureTask(function() : void{
            MineManager::getInstance()->tick();
            foreach($this->afkSessionManager->getAllSessions() as $session){
                $session->tick();
            }
        }), 1);
    }

    /**
     * @return SessionManager<Main,AFKSession>
     */
    public function getAfkSessionManager() : SessionManager{
        return $this->afkSessionManager;
    }

    /**
     * @return SessionManager<Main,CreatorSession>
     */
    public function getCreatorSessionManager() : SessionManager{
        return $this->creatorSessionManager;
    }

    public function getPluginConfig() : PluginConfig{
        return $this->pluginConfig;
    }

    /** Reloads config from disk and rebuilds PluginConfig. */
    public function reloadPluginConfig() : void{
        $this->saveDefaultConfig();
        $this->reloadConfig();
        $this->pluginConfig = PluginConfig::fromConfig($this->getConfig(), $this->getLogger());
        if($this->pluginConfig->toast){
            try{
                ToastUtils::register($this);
            }catch(ResourcePackException $e){
                // The phar was built without the pack of toast-utils: the toasts are shown on the action bar instead
                $this->getLogger()->warning("Could not register the toast resource pack, toasts fall back to the action bar: " . $e->getMessage());
            }
        }
    }

    /**
     * Shows a toast, or the action bar when the players may not have the toast pack. Does nothing when `toast` is off in
     * the config, so the caller keeps its former message in that case.
     *
     * @return bool whether the toast was sent
     */
    public function sendToast(Player $player, string $title, string $body, string $icon) : bool{
        if(!$this->pluginConfig->toast){
            return false;
        }
        Toast::send($player, $title, $body, $icon);
        return true;
    }

    /**
     * Shows the action bar hint to the player the first time only.
     *
     * @param string $id         unique id of the hint in this plugin
     * @param string $messageKey locale key of the message
     */
    public function showFirstUseHint(Player $player, string $id, string $messageKey) : void{
        try{
            if(!FirstUseHints::once($player, "afkmine." . $id)){
                return;
            }
        }catch(\RuntimeException $e){
            $this->getLogger()->warning("Could not record the hint '$id': " . $e->getMessage());
            return;
        }
        $player->sendActionBarMessage($this->translate($messageKey, [], $player));
    }

    public function getBlockPreview() : BlockPreview{
        return $this->blockPreview;
    }
}
