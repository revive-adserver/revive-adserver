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

namespace RV\Tests\Integration\Plugins\OpenXBannerTypes;

use DataGenerator;
use Language_Loader;
use OA_Dal;
use OA_Dll_Banner;
use OA_Dll_BannerInfo;
use OX_Component;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RV\Tests\TestCase;
use ZipArchive;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dll/Banner.php';
require_once MAX_PATH . '/plugins_repo/openXBannerTypes/plugins/openXBannerTypes/Html5Fields.php';

/**
 * Tests the HTML5 banners in the API, with the sources of the plugin
 */
#[Group('plg')]
#[RunTestsInSeparateProcesses]
class Html5ApiFieldsTest extends TestCase
{
    private const TYPE = 'bannerTypeHtml:oxHtml:html5';

    private array $aConf;

    private OA_Dll_Banner $dllBanner;

    protected function setUp(): void
    {
        Language_Loader::load();
        $this->aConf = $GLOBALS['_MAX']['CONF'];
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/plugins_repo/openXBannerTypes/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['oxHtml'] = 1;

        $this->dllBanner = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);
        $this->dllBanner->method('checkPermissions')->willReturn(true);
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['CONF'] = $this->aConf;
        DataGenerator::cleanUp();
    }

    public function testBanner(): void
    {
        $aNew = ['campaignId' => (int) DataGenerator::generateOne('campaigns', true), 'extBannerType' => self::TYPE];
        $zip = $this->createZip('<html><head><meta name="ad.size" content="width=300,height=250"></head></html>');
        $sizelessZip = $this->createZip('<html><head></head></html>');

        $this->assertRefused("Field 'html5zip' in 'extFields' is required", $aNew);
        $this->assertRefused("Field 'html5zip' in 'extFields' is not valid: " . $GLOBALS['strHtml5InvalidZip'], $aNew + $this->getFields('foo'));
        $this->assertRefused("Field 'html5zip' in 'extFields' is not valid: " . $GLOBALS['strHtml5SizeRequired'], $aNew + $this->getFields($sizelessZip));

        $id = $this->save($aNew + ['width' => 1, 'height' => 1] + $this->getFields($zip));
        $doBanners = OA_Dal::staticGetDO('banners', $id);
        $this->assertEquals([300, 250, 0, 'none'], [$doBanners->width, $doBanners->height, $doBanners->iframe_friendly, $doBanners->adserver]);
        $this->assertSame(['html5_name' => 'ad.zip', 'html5_size' => strlen($zip)], unserialize($doBanners->parameters));
        $this->assertStored($doBanners->filename);

        // What was read can be sent back
        $oBanner = null;
        $this->assertTrue($this->dllBanner->getBanner($id, $oBanner));
        $this->assertSame(['html5zip' => ['filename' => 'ad.zip']], $oBanner->extFields);
        $this->save(['bannerId' => $id, 'extFields' => $oBanner->extFields]);
        $doSameBanners = OA_Dal::staticGetDO('banners', $id);
        $this->assertSame([$doBanners->filename, $doBanners->parameters], [$doSameBanners->filename, $doSameBanners->parameters]);

        // Without a size in the package, it's the one of the banner
        $this->save(['bannerId' => $id] + $this->getFields($sizelessZip));
        $doOtherBanners = OA_Dal::staticGetDO('banners', $id);
        $this->assertEquals([300, 250], [$doOtherBanners->width, $doOtherBanners->height]);
        $this->assertNotSame($doBanners->filename, $doOtherBanners->filename);
        $this->assertStored($doOtherBanners->filename);

        // The file belongs to the type: it's not kept when changing to it
        $genericId = $this->save(['extBannerType' => 'bannerTypeHtml:oxHtml:genericHtml'] + $aNew);
        $this->assertRefused("Field 'html5zip' in 'extFields' is required", ['bannerId' => $genericId, 'extBannerType' => self::TYPE]);
    }

    public function testForm(): void
    {
        $zip = $this->createZip('<html><head><meta name="ad.size" content="width=300,height=250"></head></html>');
        $file = MAX_PATH . '/var/' . uniqid('html5', true);
        $aFields = ['rhtml5zip' => 't'];

        try {
            $_FILES['html5zip'] = ['name' => 'ad.zip', 'size' => strlen($zip), 'tmp_name' => $file];
            file_put_contents($file, 'foo');
            $this->assertSame(['html5zip_group' => $GLOBALS['strHtml5InvalidZip']], $this->createComponent()->checkNewUploadedFile($aFields));

            file_put_contents($file, $zip);
            $oComponent = $this->createComponent();
            $this->assertTrue($oComponent->checkNewUploadedFile($aFields));
            $aVariables = [];
            $this->assertTrue($oComponent->preprocessForm(true, null, $aFields, $aVariables));
        } finally {
            unset($_FILES['html5zip']);
            unlink($file);
        }

        $this->assertSame([300, 250, 'none', false], [$aVariables['width'], $aVariables['height'], $aVariables['adserver'], $aVariables['iframe_friendly']]);
        $this->assertSame(['html5_name' => 'ad.zip', 'html5_size' => strlen($zip)], unserialize($aVariables['parameters']));
        $this->assertStored($aVariables['filename']);

        // Without a new file only the defaults are set
        $aVariables = [];
        $this->assertTrue($this->createComponent()->preprocessForm(false, 1, $aFields, $aVariables));
        $this->assertSame(['content_type' => 'html', 'adserver' => 'none', 'iframe_friendly' => false], array_diff_key($aVariables, ['contenttype' => 0]));
    }

    private function createComponent(): OX_Component
    {
        return OX_Component::factoryByComponentIdentifier(self::TYPE);
    }

    private function getFields(string $content): array
    {
        return ['extFields' => ['html5zip' => ['filename' => 'ad.zip', 'content' => $content]]];
    }

    private function createZip(string $html): string
    {
        $file = tempnam(MAX_PATH . '/var', 'html5');
        $oZip = new ZipArchive();
        $oZip->open($file, ZipArchive::OVERWRITE);
        $oZip->addFromString('index.html', $html);
        $oZip->close();
        $content = file_get_contents($file);
        unlink($file);

        return $content;
    }

    private function assertStored(string $name): void
    {
        $dir = MAX_PATH . '/var/' . $name;
        $this->assertFileExists($dir . '/index.html');
        unlink($dir . '/index.html');
        rmdir($dir);
    }

    private function save(array $aFields): int
    {
        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->readDataFromArray($aFields);
        $this->assertTrue($this->dllBanner->modify($oBanner), (string) $this->dllBanner->getLastError());

        return (int) $oBanner->bannerId;
    }

    private function assertRefused(string $error, array $aFields): void
    {
        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->readDataFromArray($aFields);
        $this->assertFalse($this->dllBanner->modify($oBanner));
        $this->assertSame($error, $this->dllBanner->getLastError());
    }
}
