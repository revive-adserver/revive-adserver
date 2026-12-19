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

namespace RV\Tests\Unit\RV;

use Language_Loader;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use ZipArchive;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use RV\Config\AdminServiceConfigurator;
use RuntimeException;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\Visibility;
use RV\Manager\Html5ZipManager;
use RV\Parser\Html5\AdobeAnimateParser;
use RV\Parser\Html5\MetaParser;

require_once MAX_PATH . '/lib/max/language/Loader.php';
#[Group('cor')]
class Html5ZipManagerTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    private string $directory;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->directory = tempnam(sys_get_temp_dir(), 'revive-html5-');
        unlink($this->directory);
        $this->filesystem = new Filesystem(new LocalFilesystemAdapter($this->directory), [
            'visibility' => Visibility::PUBLIC,
            'directory_visibility' => Visibility::PUBLIC,
        ]);
    }

    protected function tearDown(): void
    {
        $this->filesystem->deleteDirectory('');
    }

    private function archive(array $files): string
    {
        $path = $this->directory . '/banner.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();
        return $path;
    }

    private function html(): string
    {
        return '<html><head><meta name="ad.size" content="width=300,height=250">'
            . '<script>var clickTag = "https://example.test/";</script></head><body></body></html>';
    }

    public function testImportsRootAndNestedArchivesAndOverwritesFiles(): void
    {
        foreach (['', 'creative/'] as $prefix) {
            $manager = new Html5ZipManager($this->filesystem);
            $manager->addParser(new MetaParser(), 0);
            $manager->open($this->archive([
                $prefix . 'index.html' => $this->html(),
                $prefix . 'assets/banner.png' => "binary\0data\xff",
                $prefix . '.DS_Store' => 'ignored',
            ]));
            $this->assertEquals(300, $manager->getWidth());
            $this->assertEquals(250, $manager->getHeight());
            $hash = $manager->copyToWebdir();
            $this->assertEquals("binary\0data\xff", $this->filesystem->read($hash . '/assets/banner.png'));
            $this->assertFalse($this->filesystem->fileExists($hash . '/.DS_Store'));
            $html = $this->filesystem->read($hash . '/index.html');
            $this->assertTrue(str_contains($html, 'REVIVE.getParameter'));
            $this->assertEquals(Visibility::PUBLIC, $this->filesystem->visibility($hash . '/index.html'));
            $this->filesystem->write($hash . '/assets/banner.png', 'old contents');
            $this->assertEquals($manager->copyToWebdir(), $hash);
            $this->assertEquals("binary\0data\xff", $this->filesystem->read($hash . '/assets/banner.png'));
        }
    }

    public function testReadsAdobeAnimateStageDimensions(): void
    {
        $head = '<meta name="authoring-tool" content="Adobe_Animate_CC">';
        $stage = '<canvas id="canvas" height="600" width="300"></canvas>';
        $manager = new Html5ZipManager($this->filesystem);
        $manager->addParser(new AdobeAnimateParser(), 10);
        $manager->open($this->archive(['index.html' => "<html><head>{$head}</head><body>{$stage}</body></html>"]));
        $this->assertSame(300, $manager->getWidth());
        $this->assertSame(600, $manager->getHeight());
    }

    public function testRenamesSingleHtmlAndStripsImplicitMacOsDirectory(): void
    {
        $manager = new Html5ZipManager($this->filesystem);
        $manager->addParser(new MetaParser(), 0);
        $manager->open($this->archive([
            '__MACOSX/._banner.php' => 'ignored metadata',
            'creative/banner.html' => $this->html(),
        ]));
        $hash = $manager->copyToWebdir();
        $this->assertTrue($this->filesystem->fileExists($hash . '/index.html'));
        $this->assertFalse($this->filesystem->directoryExists($hash . '/__MACOSX'));
    }

    public function testConfiguredLocalAndFtpFilesystems(): void
    {
        foreach ([[false, null], [true, null], [false, '0'], [false, '1']] as [$ftp, $maxFilesize]) {
            $container = new ContainerBuilder();
            foreach ($GLOBALS['_MAX']['CONF'] as $section => $values) {
                foreach ($values as $key => $value) {
                    $container->setParameter("{$section}.{$key}", $value);
                }
            }
            $container->setParameter('store.mode', $ftp);
            $container->setParameter('store.webDir', $this->directory);
            $container->setParameter('store.ftpHost', 'example.test');
            $container->setParameter('store.ftpUsername', 'test');
            $container->setParameter('store.ftpPassword', 'test');
            $container->setParameter('store.ftpPath', '/images');
            $container->setParameter('store.ftpPassive', '1');
            if ($maxFilesize === null) {
                $container->getParameterBag()->remove('store.maxFilesize');
            } else {
                $container->setParameter('store.maxFilesize', $maxFilesize);
            }
            AdminServiceConfigurator::configure($container);
            $container->compile();
            $filesystem = $container->get('filesystem');
            $this->assertInstanceOf(Filesystem::class, $filesystem);
            if (!$ftp) {
                $filesystem->write('public/banner.png', 'image');
                $this->assertEquals(Visibility::PUBLIC, $filesystem->visibility('public/banner.png'));
                $this->assertEquals(0755, fileperms($this->directory . '/public') & 0777);
                $filesystem->deleteDirectory('public');
            }
            $rejected = false;
            $originalMessage = $GLOBALS['strHtml5ZipTooLarge'] ?? null;
            $GLOBALS['strHtml5ZipTooLarge'] = 'Archive exceeds configured limit';
            try {
                $container->get('html5.zip.manager')->open($this->archive(['index.html' => $this->html()]));
            } catch (RuntimeException $e) {
                $rejected = true;
                $this->assertEquals($e->getMessage(), $GLOBALS['strHtml5ZipTooLarge']);
            } finally {
                if ($originalMessage === null) {
                    unset($GLOBALS['strHtml5ZipTooLarge']);
                } else {
                    $GLOBALS['strHtml5ZipTooLarge'] = $originalMessage;
                }
            }
            $this->assertEquals($rejected, $maxFilesize === '1');
        }
    }

    public function testRejectsExecutableFiles(): void
    {
        $manager = new Html5ZipManager($this->filesystem);
        $this->expectException(RuntimeException::class);
        $manager->open($this->archive(['index.html' => $this->html(), 'code.php' => '<?php echo 1;']));
    }

    public function testRejectsFilesWithScriptExtensions(): void
    {
        foreach (['code.php.png', 'nested/code.PHP5.js', 'code.phtml.txt', 'code.phtm.png', 'code.phar.json', 'code.fcgi.png', 'page.shtml.html', 'page.shtm.html'] as $name) {
            $manager = new Html5ZipManager($this->filesystem);
            try {
                $manager->open($this->archive(['index.html' => $this->html(), $name => '<?php echo 1;']));
                $this->fail("{$name} was accepted");
            } catch (RuntimeException $e) {
                $this->assertMatchesRegularExpression('/' . preg_quote(basename($name), '/') . '/', $e->getMessage());
            }
        }
    }

    public function testAcceptsFilesWithMultipleSafeExtensions(): void
    {
        $manager = new Html5ZipManager($this->filesystem);
        $manager->open($this->archive(['index.html' => $this->html(), 'createjs-2015.11.26.min.js' => '', 'photo.png' => '']));
        $dir = $manager->copyToWebdir();
        $this->assertTrue($this->filesystem->fileExists("{$dir}/createjs-2015.11.26.min.js"));
    }

    public function testRejectsMultipleIndexFiles(): void
    {
        $manager = new Html5ZipManager($this->filesystem);
        $this->expectException(RuntimeException::class);
        $manager->open($this->archive(['a/index.html' => $this->html(), 'b/index.html' => $this->html()]));
    }

    public function testRejectsArchiveAboveConfiguredUploadLimit(): void
    {
        $manager = new Html5ZipManager($this->filesystem, 1);
        $this->expectException(RuntimeException::class);
        $manager->open($this->archive(['index.html' => $this->html()]));
    }

    public function testRejectsArchiveWithTooManyEntries(): void
    {
        $files = ['index.html' => $this->html()];
        for ($index = 0; $index < 1000; $index++) {
            $files["asset{$index}.txt"] = 'x';
        }

        $manager = new Html5ZipManager($this->filesystem);
        $this->expectException(RuntimeException::class);
        $manager->open($this->archive($files));
    }

    public function testRejectsArchiveWithExcessiveUncompressedSize(): void
    {
        $source = $this->directory . '/asset.txt';
        file_put_contents($source, str_repeat('x', 1024 * 1024));
        $archive = $this->directory . '/banner.zip';
        $zip = new ZipArchive();
        $zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('index.html', $this->html());
        for ($index = 0; $index < 101; $index++) {
            $zip->addFile($source, "asset{$index}.txt");
        }
        $zip->close();

        $manager = new Html5ZipManager($this->filesystem);
        $this->expectException(RuntimeException::class);
        $manager->open($archive);
    }
}
