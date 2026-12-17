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

use RV\Admin\Twig\TemplateLoader;
use Twig\Environment;

/**
 * Templates replaced by a file of any date are compiled again, as when a plugin
 * package is extracted with the dates of its files.
 */
class Test_RV_Admin_Twig_TemplateLoader extends UnitTestCase
{
    private string $dir;

    public function setUp()
    {
        $this->dir = MAX_PATH . '/var/tmp/twig-loader-test-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/templates', 0o777, true);
        mkdir($this->dir . '/cache');
    }

    public function tearDown()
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

    public function testReplacedByAnOlderFile()
    {
        $this->write('Version 1', time() - 60);
        $this->assertEqual($this->render(), 'Version 1');

        // Same size, an hour older than the compiled copy
        $this->write('Version 2', time() - 3600);
        $this->assertEqual($this->render(), 'Version 2');
    }

    public function testReplacedByANewerFile()
    {
        $this->write('Version 1', time() - 3600);
        $this->assertEqual($this->render(), 'Version 1');

        $this->write('Version 22', time());
        $this->assertEqual($this->render(), 'Version 22');
    }

    public function testUnchangedFileKeepsItsCacheKey()
    {
        $this->write('Version 1', time() - 60);
        $loader = new TemplateLoader($this->dir . '/templates');

        $this->assertEqual($loader->getCacheKey('page.html.twig'), $loader->getCacheKey('page.html.twig'));
        // Twig's key (the path of the template), its modification time and size
        $this->assertPattern('#/page\.html\.twig:\d+:9$#', $loader->getCacheKey('page.html.twig'));
    }
}
