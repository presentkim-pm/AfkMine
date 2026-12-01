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

use function copy;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_array;
use function json_decode;
use function json_encode;
use function rename;
use function unlink;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;
use const LOCK_EX;

/**
 * Reads and writes a JSON data file without losing it when the server stops mid-write.
 *
 * The data is written to "<path>.tmp" first and then renamed over the file, so the file always holds either the old
 * or the new contents. The previous contents are kept in "<path>.bak", which read() falls back to.
 */
final class JsonFile{
    private function __construct(){
    }

    /**
     * @param mixed[] $data
     *
     * @throws \JsonException if the data cannot be encoded
     * @throws \RuntimeException if the file cannot be written
     */
    public static function write(string $path, array $data) : void{
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $tmpPath = $path . ".tmp";
        if(@file_put_contents($tmpPath, $json, LOCK_EX) === false){
            throw new \RuntimeException("Failed to write $tmpPath");
        }

        if(file_exists($path) && self::decode($path) !== null && !@copy($path, $path . ".bak")){
            @unlink($tmpPath);
            throw new \RuntimeException("Failed to back up $path");
        }

        if(!@rename($tmpPath, $path)){
            @unlink($tmpPath);
            throw new \RuntimeException("Failed to replace $path");
        }
    }

    /**
     * Returns the data of the file, or of its backup when the file is missing or broken.
     *
     * @return mixed[]|null null if neither the file nor its backup holds a JSON array
     */
    public static function read(string $path) : ?array{
        return self::decode($path) ?? self::decode($path . ".bak");
    }

    /** @return mixed[]|null */
    private static function decode(string $path) : ?array{
        if(!file_exists($path)){
            return null;
        }
        $content = @file_get_contents($path);
        if($content === false){
            return null;
        }
        $data = json_decode($content, true);
        return is_array($data) ? $data : null;
    }
}
