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

namespace kim\present\afkmine\command;

use kim\present\afkmine\data\MineManager;
use kim\present\afkmine\Main;
use kim\present\lib\command\constraint\InGameConstraint;
use kim\present\lib\command\enum\EnumFactory;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\StringParameter;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use kim\present\utils\closureform\BaseConfirmForm;
use kim\present\utils\playsound\FeedbackSounds;
use pocketmine\command\CommandSender;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;

/** Builds and registers `/afkmineadmin` and `/afkmine` with libcommand. */
final class AfkMineCommands{
    /** Name of the dynamic enum of the mine names that the clients autocomplete */
    public const ENUM_MINE = "afkmine.mine";

    private function __construct(){}

    public static function register(Main $plugin) : void{
        $translator = new ClosureMessageTranslator(
            static function(string $id, array $params, ?CommandSender $sender) use ($plugin) : ?string{
                $translated = $plugin->translate($id, $params, $sender);
                // The translator returns the id itself when it does not know it
                return $translated === $id ? null : $translated;
            }
        );
        $config = $plugin->getCommandConfig();
        $server = $plugin->getServer();

        // /afkmineadmin <create|list|delete>
        $admin = new AfkMineCommand(
            "afkmineadmin",
            $plugin,
            $config->getData("afkmineadmin") ?? throw new \LogicException("afkmineadmin is not in command.yml"),
            $translator
        );
        $admin->setMainPermission("afkmine.command.admin");
        // PocketMine no longer reads `children` from plugin.yml: whoever has the admin permission can use every sub command
        $adminPermission = PermissionManager::getInstance()->getPermission("afkmine.command.admin");
        foreach(["create", "list", "delete", "help"] as $child){
            $adminPermission?->addChild("afkmine.command.admin." . $child, true);
        }

        $admin->addOverload((new NamedOverload($admin, "create"))
            ->addConstraint(new InGameConstraint())
            ->setHandler(static function(CommandSender $sender) use ($plugin) : bool{
                if(!$sender instanceof Player){
                    return false;
                }
                if($plugin->getCreatorSessionManager()->getSession($sender) !== null){
                    $sender->sendMessage($plugin->translate("afkmine.cmd.admin.create.already", [], $sender));
                    self::playFeedback($plugin, $sender, false);
                    return true;
                }
                $plugin->getCreatorSessionManager()->createSession($sender);
                return true;
            })
        );

        $admin->addOverload((new NamedOverload($admin, "list"))
            ->setHandler(static function(CommandSender $sender) use ($plugin) : bool{
                $mines = MineManager::getInstance()->getMines();
                if($mines === []){
                    $sender->sendMessage($plugin->translate("afkmine.cmd.admin.list.empty", [], $sender));
                    return true;
                }
                $sender->sendMessage($plugin->translate(
                    "afkmine.cmd.admin.list.header",
                    ["0" => implode(", ", array_keys($mines))],
                    $sender
                ));
                return true;
            })
        );

        $admin->addOverload((new NamedOverload($admin, "delete"))
            ->addParameter((new StringParameter("name"))
                ->setEnum(EnumFactory::getInstance()->get(self::ENUM_MINE))
                ->setDisplayName("afkmine.cmd.parameter.mine")
            )
            ->setHandler(static function(CommandSender $sender, array $args) use ($plugin) : bool{
                $name = $args["name"];
                if(!is_string($name)){
                    return false;
                }
                if(MineManager::getInstance()->getMine($name) === null){
                    $sender->sendMessage($plugin->translate("afkmine.cmd.admin.delete.notFound", ["0" => $name], $sender));
                    self::playFeedback($plugin, $sender, false);
                    return true;
                }
                if(!$sender instanceof Player){
                    self::delete($plugin, $sender, $name);
                    return true;
                }

                if($plugin->getPluginConfig()->feedbackSound){
                    FeedbackSounds::warn()->send($sender);
                }
                $sender->sendForm(BaseConfirmForm::create(
                    $plugin->translate("afkmine.cmd.admin.delete.confirm.title", [], $sender),
                    $plugin->translate("afkmine.cmd.admin.delete.confirm.content", ["0" => $name], $sender),
                    $plugin->translate("afkmine.cmd.admin.delete.confirm.yes", [], $sender),
                    $plugin->translate("afkmine.cmd.admin.delete.confirm.no", [], $sender),
                    onConfirm: static fn(Player $player) => self::delete($plugin, $player, $name),
                    dangerous: true
                ));
                return true;
            })
        );
        $admin->enableHelp();
        $server->getCommandMap()->register($plugin->getName(), $admin);

        // /afkmine
        $user = new AfkMineCommand(
            "afkmine",
            $plugin,
            $config->getData("afkmine") ?? throw new \LogicException("afkmine is not in command.yml"),
            $translator
        );
        $user->setMainPermission("afkmine.command.user");
        $user->addConstraint(new InGameConstraint());
        $user->addOverload((new Overload($user))
            ->setHandler(static function(CommandSender $sender) use ($plugin) : bool{
                if(!$sender instanceof Player){
                    return false;
                }
                $manager = $plugin->getAfkSessionManager();
                $session = $manager->getSession($sender);
                if($session !== null){
                    $manager->removeSession($session);
                }else{
                    $manager->createSession($sender);
                }
                return true;
            })
        );
        $server->getCommandMap()->register($plugin->getName(), $user);
    }

    /** Deletes the mine and tells the result to the sender. */
    private static function delete(Main $plugin, CommandSender $sender, string $name) : void{
        if(MineManager::getInstance()->deleteMine($name)){
            if(!$sender instanceof Player || !$plugin->sendToast(
                    $sender,
                    $plugin->translate("afkmine.cmd.admin.delete.toast.title", [], $sender),
                    $plugin->translate("afkmine.cmd.admin.delete.toast.body", ["0" => $name], $sender),
                    "textures/items/gunpowder"
                )){
                $sender->sendMessage($plugin->translate("afkmine.cmd.admin.delete.success", ["0" => $name], $sender));
            }
            if($sender instanceof Player && $plugin->getPluginConfig()->feedbackSound){
                FeedbackSounds::dispose()->send($sender);
            }
        }else{
            $sender->sendMessage($plugin->translate("afkmine.cmd.admin.delete.notFound", ["0" => $name], $sender));
            self::playFeedback($plugin, $sender, false);
        }
    }

    private static function playFeedback(Main $plugin, CommandSender $sender, bool $success) : void{
        if(!$sender instanceof Player || !$plugin->getPluginConfig()->feedbackSound){
            return;
        }
        ($success ? FeedbackSounds::confirm() : FeedbackSounds::error())->send($sender);
    }
}
