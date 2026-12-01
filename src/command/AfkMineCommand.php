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

use kim\present\lib\command\BaseCommand;

/**
 * A {@link BaseCommand} that keeps the permission name of the plugin (`afkmine.command.*`) instead of `<label>.cmd`.
 */
final class AfkMineCommand extends BaseCommand{

    /** @param string $permission the permission name of the command, declared in plugin.yml */
    public function setMainPermission(string $permission) : void{
        $this->mainPermission = $permission;
        $this->setPermission($permission);
        $this->recalculatePermission($permission, $this->getConfigData()->getPermission());
    }
}
