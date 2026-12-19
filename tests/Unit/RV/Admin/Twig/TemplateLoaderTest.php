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

namespace RV\Tests\Unit\RV\Admin\Twig;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use FilesystemIterator;
use RV\Admin\Twig\TemplateLoader;
use Twig\Environment;

/**
 * Templates replaced by a file of any date are compiled again, as when a plugin
 * package is extracted with the dates of its files.
 */
#[Group('admin')]
class TemplateLoaderTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = MAX_PATH . '/var/tmp/twig-loader-test-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/templates', 0o777, true);
        mkdir($this->dir . '/cache');
    }

    protected function tearDown(): void
    {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($it as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->dir);
    }

    /**
     * A fresh environment for each request, as in the admin UI.
     */
    private function render(): string
    {
        $twig = new Environment(new TemplateLoader($this->dir . '/templates'), [
            'cache' => $this->dir . '/cache',
            'auto_reload' => true,
        ]);

        return $twig->render('page.html.twig');
    }

    private function write(string $content, int $mtime): void
    {
        $path = $this->dir . '/templates/page.html.twig';
        file_put_contents($path, $content);
        touch($path, $mtime);
        clearstatcache(true, $path);
    }

    public function testReplacedByAnOlderFile(): void
    {
        $this->write('Version 1', time() - 60);
        $this->assertEquals('Version 1', $this->render());

        // Same size, an hour older than the compiled copy
        $this->write('Version 2', time() - 3600);
        $this->assertEquals('Version 2', $this->render());
    }

    public function testReplacedByANewerFile(): void
    {
        $this->write('Version 1', time() - 3600);
        $this->assertEquals('Version 1', $this->render());

        $this->write('Version 22', time());
        $this->assertEquals('Version 22', $this->render());
    }

    public function testUnchangedFileKeepsItsCacheKey(): void
    {
        $this->write('Version 1', time() - 60);
        $loader = new TemplateLoader($this->dir . '/templates');

        $this->assertEquals($loader->getCacheKey('page.html.twig'), $loader->getCacheKey('page.html.twig'));
        // Twig's key (the path of the template), its modification time and size
        $this->assertMatchesRegularExpression('#/page\.html\.twig:\d+:9$#', $loader->getCacheKey('page.html.twig'));
    }
}
