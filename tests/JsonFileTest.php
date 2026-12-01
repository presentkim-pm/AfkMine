<?php

declare(strict_types=1);

namespace kim\present\afkmine\tests;

use kim\present\afkmine\utils\JsonFile;
use PHPUnit\Framework\TestCase;

use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function is_dir;
use function json_decode;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

final class JsonFileTest extends TestCase{
    private string $dir;
    private string $path;

    protected function setUp() : void{
        $this->dir = sys_get_temp_dir() . "/afkmine-jsonfile-" . uniqid();
        mkdir($this->dir);
        $this->path = $this->dir . "/mines.json";
    }

    protected function tearDown() : void{
        foreach(glob($this->dir . "/*") ?: [] as $file){
            unlink($file);
        }
        if(is_dir($this->dir)){
            rmdir($this->dir);
        }
    }

    public function testWriteThenRead() : void{
        JsonFile::write($this->path, [["name" => "a"]]);
        self::assertSame([["name" => "a"]], JsonFile::read($this->path));
        self::assertFalse(file_exists($this->path . ".tmp"));
        self::assertFalse(file_exists($this->path . ".bak"));
    }

    public function testSecondWriteKeepsPreviousContentsAsBackup() : void{
        JsonFile::write($this->path, ["old"]);
        JsonFile::write($this->path, ["new"]);
        self::assertSame(["new"], JsonFile::read($this->path));
        self::assertSame(["old"], json_decode((string) file_get_contents($this->path . ".bak"), true));
    }

    public function testReadFallsBackToBackupWhenFileIsBroken() : void{
        JsonFile::write($this->path, ["old"]);
        JsonFile::write($this->path, ["new"]);
        file_put_contents($this->path, "{\"truncated"); //as if the server stopped mid-write
        self::assertSame(["old"], JsonFile::read($this->path));
    }

    public function testBrokenFileIsNotCopiedOverBackup() : void{
        JsonFile::write($this->path, ["old"]);
        JsonFile::write($this->path, ["new"]);
        file_put_contents($this->path, "broken");
        JsonFile::write($this->path, ["newer"]);
        self::assertSame(["old"], json_decode((string) file_get_contents($this->path . ".bak"), true));
    }

    public function testReadReturnsNullWithoutFile() : void{
        self::assertNull(JsonFile::read($this->path));
    }
}
