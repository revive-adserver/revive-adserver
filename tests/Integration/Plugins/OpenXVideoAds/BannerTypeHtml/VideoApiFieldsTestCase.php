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

namespace RV\Tests\Integration\Plugins\OpenXVideoAds\BannerTypeHtml;

use DataGenerator;
use FilesystemIterator;
use Language_Loader;
use OA_Dal;
use OA_Dll_Banner;
use OA_Dll_BannerInfo;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RV\Tests\TestCase;
use TestEnv;
use ZipArchive;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dll/Banner.php';

/**
 * A base class for testing video ads in the API, with packages built from the sources of the
 * plugins. The tests must run in separate processes, as other packages have the same classes.
 */
abstract class VideoApiFieldsTestCase extends TestCase
{
    /** In the order they are installed */
    protected const PACKAGES = ['openXVideoAds'];

    protected const VIDEO = [
        'vast_video_filename' => 'https://example.com/video.mp4',
        'vast_video_type' => 'video/x-mp4',
        'vast_video_duration' => '30',
    ];

    protected OA_Dll_Banner $dllBanner;

    protected int $campaignId;

    protected function setUp(): void
    {
        Language_Loader::load();

        $dir = MAX_PATH . '/var/cache/test_packages/';
        if (!is_dir($dir)) {
            mkdir($dir);
        }

        $this->uninstallPackages();
        $repo = $GLOBALS['_MAX']['CONF']['pluginPaths']['repo'];
        try {
            foreach (static::PACKAGES as $name) {
                $this->buildPackage($name, $dir . $name . '.zip');
                $GLOBALS['_MAX']['CONF']['pluginPaths']['repo'] = $dir;
                TestEnv::installPluginPackage($name, false);
            }
        } finally {
            $GLOBALS['_MAX']['CONF']['pluginPaths']['repo'] = $repo;
        }

        $this->campaignId = (int) DataGenerator::generateOne('campaigns', true);
        $this->dllBanner = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);
        $this->dllBanner->method('checkPermissions')->willReturn(true);
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
        $this->uninstallPackages();
        TestEnv::clearMenuCache();
    }

    private function uninstallPackages(): void
    {
        foreach (array_reverse(static::PACKAGES) as $name) {
            TestEnv::uninstallPluginPackage($name, false);
        }
    }

    protected function save(array $aFields): int
    {
        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->readDataFromArray($aFields);
        $this->assertTrue($this->dllBanner->modify($oBanner), (string) $this->dllBanner->getLastError());

        return (int) $oBanner->bannerId;
    }

    protected function assertRefused(string $error, array $aFields): void
    {
        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->readDataFromArray($aFields);
        $this->assertFalse($this->dllBanner->modify($oBanner));
        $this->assertStringStartsWith($error, $this->dllBanner->getLastError());
    }

    protected function read(int $id): array
    {
        $oBanner = null;
        $this->assertTrue($this->dllBanner->getBanner($id, $oBanner));

        return $oBanner->extFields;
    }

    protected function getElement(int $id): array
    {
        $doElement = OA_Dal::factoryDO('banner_vast_element');
        $doElement->banner_id = $id;
        $this->assertSame(1, $doElement->find(true));

        return $doElement->toArray();
    }

    private function buildPackage(string $name, string $file): void
    {
        $oZip = new ZipArchive();
        $this->assertTrue($oZip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $source = MAX_PATH . '/plugins_repo/' . $name . '/';
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $oFile) {
            $oZip->addFile($oFile->getPathname(), substr($oFile->getPathname(), strlen($source)));
        }
        $this->assertTrue($oZip->close());
    }
}
