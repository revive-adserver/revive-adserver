<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/


declare(strict_types=1);

namespace RV\Tests\Unit\RV\Manager;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use RV\Manager\PluginZipManager;
use RV\Tests\TestCase;
use ZipArchive;

#[Group('cor')]
class PluginZipManagerTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/' . uniqid('revive-plugin-zip-', true);
        mkdir($this->directory . '/out', 0777, true);
    }

    protected function tearDown(): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->directory);
    }

    public function testList(): void
    {
        $entries = (new PluginZipManager())->list($this->archive(['a/' => null, 'a/b.xml' => 'b']));

        $this->assertSame(['a/', 'a/b.xml'], array_column($entries, 'filename'));
        $this->assertSame([true, false], array_column($entries, 'folder'));
        $this->assertSame([0, 1], array_column($entries, 'index'));
    }

    public function testExtract(): void
    {
        $zip = $this->archive(['a/' => null, 'a/b.xml' => 'b', 'c/d/e.txt' => 'e', 'empty' => '']);
        $out = $this->directory . '/out';

        $umask = umask(0022);
        $result = (new PluginZipManager())->extract($zip, $out . '/');
        $this->assertSame(0022, umask($umask));

        $this->assertSame(['ok', 'ok', 'ok', 'ok'], array_column($result, 'status'));
        $this->assertSame(["{$out}/a/", "{$out}/a/b.xml", "{$out}/c/d/e.txt", "{$out}/empty"], array_column($result, 'filename'));
        $this->assertSame('b', file_get_contents($out . '/a/b.xml'));
        $this->assertSame('e', file_get_contents($out . '/c/d/e.txt'));
        $this->assertSame('', file_get_contents($out . '/empty'));
        $this->assertSame($result[1]['mtime'], filemtime($out . '/a/b.xml'));
        foreach (['/a', '/c/d', '/a/b.xml'] as $path) {
            $this->assertSame(0777, fileperms($out . $path) & 0777);
        }

        // Again: the files are replaced, the folder was there
        $result = (new PluginZipManager())->extract($zip, $out);
        $this->assertSame(['already_a_directory', 'ok', 'ok', 'ok'], array_column($result, 'status'));
    }

    public function testExtractSomeEntries(): void
    {
        $result = (new PluginZipManager())->extract($this->archive(['a' => '1', 'b' => '2']), $this->directory . '/out', false, [1]);

        $this->assertSame([$this->directory . '/out/b'], array_column($result, 'filename'));
        $this->assertFileDoesNotExist($this->directory . '/out/a');
    }

    public function testNewerFilesAreOnlyReplacedWhenOverwriting(): void
    {
        $zip = $this->archive(['a' => 'new', 'b' => 'new']);
        $file = $this->directory . '/out/a';
        file_put_contents($file, 'old');
        touch($file, time() + 86400 * 2);

        $result = (new PluginZipManager())->extract($zip, $this->directory . '/out');
        $this->assertSame(['newer_exist', 'ok'], array_column($result, 'status'));
        $this->assertSame('old', file_get_contents($file));

        $result = (new PluginZipManager())->extract($zip, $this->directory . '/out', true);
        $this->assertSame(['ok', 'ok'], array_column($result, 'status'));
        $this->assertSame('new', file_get_contents($file));
    }

    public function testExtractErrors(): void
    {
        // A file where the zip file has a folder, and the other way round
        file_put_contents($this->directory . '/out/a', '');
        mkdir($this->directory . '/out/b');

        $result = (new PluginZipManager())->extract($this->archive(['a/c' => '1', 'b' => '2']), $this->directory . '/out');

        $this->assertSame(['path_creation_fail', 'already_a_directory'], array_column($result, 'status'));
    }

    public function testDamagedEntriesAreNotExtracted(): void
    {
        $zip = $this->archive(['a' => 'some contents'], ZipArchive::CM_STORE);
        file_put_contents($zip, str_replace('some contents', 'evil contents', file_get_contents($zip)));

        $result = (new PluginZipManager())->extract($zip, $this->directory . '/out');

        $this->assertSame(['read_error'], array_column($result, 'status'));
        $this->assertFileDoesNotExist($this->directory . '/out/a');
    }

    #[DataProvider('illegalPaths')]
    public function testIllegalPathsAreNotExtracted(string $name): void
    {
        $this->assertFalse(PluginZipManager::isSafePath($name));

        $result = (new PluginZipManager())->extract($this->archive([$name => 'x']), $this->directory . '/out');

        $this->assertSame(['illegal_path'], array_column($result, 'status'));
        $this->assertFileDoesNotExist($this->directory . '/evil');
    }

    /** @return iterable<array{string}> */
    public static function illegalPaths(): iterable
    {
        yield ['../evil'];
        yield ['plugins/etc/changes/../../../../evil'];
        yield ['/evil'];
        yield ['..\\evil'];
        yield ['C:\\evil'];
    }

    public function testSafePaths(): void
    {
        foreach (['a', 'a/b..c', '..a/b', 'a/', './a', 'a/...'] as $name) {
            $this->assertTrue(PluginZipManager::isSafePath($name), $name);
        }
    }

    public function testUnreadableFiles(): void
    {
        $file = $this->directory . '/bad.zip';
        foreach ([null, '', 'not a zip file'] as $contents) {
            if (null !== $contents) {
                file_put_contents($file, $contents);
            }

            try {
                (new PluginZipManager())->list($file);
                $this->fail('No exception');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Unable to read', $e->getMessage());
            }
        }
    }

    public function testCreate(): void
    {
        $zip = $this->directory . '/new.zip';
        mkdir($this->directory . '/src/a', 0777, true);
        $files = [$this->directory . '/src/b', $this->directory . '/src/a/c'];
        array_map(fn (string $file) => file_put_contents($file, basename($file)), $files);

        (new PluginZipManager())->create($zip, $files, $this->directory . '/src');
        $this->assertSame(['b', 'a/c'], array_column((new PluginZipManager())->list($zip), 'filename'));

        // It replaces the existing file
        (new PluginZipManager())->create($zip, [$files[1]], $this->directory . '/src');
        $this->assertSame(['a/c'], array_column((new PluginZipManager())->list($zip), 'filename'));

        $this->expectException(RuntimeException::class);
        (new PluginZipManager())->create($zip, [$this->directory . '/missing'], $this->directory);
    }

    /**
     * @param array<string, string|null> $files Name => contents, or null for a folder
     */
    private function archive(array $files, int $compression = ZipArchive::CM_DEFLATE): string
    {
        $path = $this->directory . '/test.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $contents) {
            if (null === $contents) {
                $zip->addEmptyDir($name);
            } else {
                $zip->addFromString($name, $contents);
                $zip->setCompressionName($name, $compression);
            }
        }
        $zip->close();

        return $path;
    }
}
