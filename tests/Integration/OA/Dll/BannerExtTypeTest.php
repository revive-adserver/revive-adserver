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

namespace RV\Tests\Integration\OA\Dll;

use DataGenerator;
use OA_Dal;
use OA_Dll_Banner;
use OA_Dll_BannerInfo;
use PHPUnit\Framework\Attributes\Group;

require_once MAX_PATH . '/lib/OA/Dll/Banner.php';
require_once MAX_PATH . '/lib/OA/Dll/BannerInfo.php';

/**
 * Tests the types of banners added by plugins, with those of tests/data/plugins
 */
#[Group('dll')]
class BannerExtTypeTest extends DllTestCase
{
    private const GENERIC_HTML = 'bannerTypeHtml:oxHtml:genericHtml';
    private const GENERIC_TEXT = 'bannerTypeText:oxText:genericText';
    private const HTML = 'bannerTypeHtml:testBannerTypes:customHtml';
    private const TEXT = 'bannerTypeText:testBannerTypes:customText';

    private array $aConf;

    private int $campaignId;

    private OA_Dll_Banner $dllBanner;

    protected function setUp(): void
    {
        $this->aConf = $GLOBALS['_MAX']['CONF'];
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testBannerTypes'] = 1;

        $this->campaignId = (int) DataGenerator::generateOne('campaigns', true);
        $this->dllBanner = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);
        $this->dllBanner->method('checkPermissions')->willReturn(true);
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['CONF'] = $this->aConf;
        DataGenerator::cleanUp();
    }

    public function testCurrentTypeIsKept(): void
    {
        $bannerId = $this->createBanner('html', self::HTML);

        $this->assertModified(['bannerId' => $bannerId, 'bannerName' => 'Renamed']);
        $this->assertBannerType(self::HTML, $bannerId);
        $this->assertSame('Renamed', OA_Dal::staticGetDO('banners', $bannerId)->description);
    }

    public function testRead(): void
    {
        $bannerId = $this->createBanner('html', self::HTML);
        $webId = $this->createBanner('web', null);

        $oBanner = null;
        $this->assertTrue($this->dllBanner->getBanner($bannerId, $oBanner));
        $this->assertSame(self::HTML, $oBanner->extBannerType);

        $aTypes = [];
        $aBanners = null;
        $this->assertTrue($this->dllBanner->getBannerListByCampaignId($this->campaignId, $aBanners));
        foreach ($aBanners as $oBanner) {
            $aTypes[(int) $oBanner->bannerId] = $oBanner->extBannerType;
        }
        $this->assertCount(2, $aTypes);
        $this->assertSame(self::HTML, $aTypes[$bannerId]);
        $this->assertNull($aTypes[$webId]);
    }

    public function testAdd(): void
    {
        $aFields = ['campaignId' => $this->campaignId];

        // The generic types are the default ones, also when their plugin is not there
        $this->assertBannerType(self::GENERIC_HTML, $this->assertModified($aFields));
        $this->assertBannerType(self::GENERIC_HTML, $this->assertModified($aFields + ['extBannerType' => '']));
        $this->assertBannerType(self::GENERIC_TEXT, $this->assertModified($aFields + ['storageType' => 'txt']));

        $this->assertBannerType(self::HTML, $this->assertModified($aFields + ['extBannerType' => self::HTML]));
        $this->assertBannerType(self::TEXT, $this->assertModified($aFields + ['storageType' => 'txt', 'extBannerType' => self::TEXT]));
    }

    public function testInvalid(): void
    {
        $aFields = ['campaignId' => $this->campaignId];
        $notHtml = "Field 'extBannerType' is not an available type of html banners: ";

        $this->assertRefused($notHtml . self::TEXT, $aFields + ['extBannerType' => self::TEXT]);
        $this->assertRefused($notHtml . 'foo', $aFields + ['extBannerType' => 'foo']);
        $this->assertRefused($notHtml . '../../foo', $aFields + ['extBannerType' => '../../foo']);
        $this->assertRefused("Field 'extBannerType' is not an available type of txt banners: " . self::HTML, $aFields + ['storageType' => 'txt', 'extBannerType' => self::HTML]);
        $this->assertRefused("Field 'extBannerType' can't be used when 'storageType' is url", $aFields + ['storageType' => 'url', 'extBannerType' => self::HTML]);
        $this->assertRefused("Field 'extBannerType' is not string", $aFields + ['extBannerType' => 1]);
        $this->assertRefused("Exceed Maximum length of field 'extBannerType'", $aFields + ['extBannerType' => str_repeat('a', 256)]);

        // The storage type of a banner can't change, so the one it has is what counts
        $bannerId = $this->createBanner('html', self::HTML);
        $this->assertRefused($notHtml . self::TEXT, ['bannerId' => $bannerId, 'storageType' => 'txt', 'extBannerType' => self::TEXT]);
        $this->assertBannerType(self::HTML, $bannerId);

        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testBannerTypes'] = 0;
        $this->assertRefused($notHtml . self::HTML, $aFields + ['extBannerType' => self::HTML]);
    }

    public function testModify(): void
    {
        $bannerId = $this->createBanner('html', self::GENERIC_HTML, ['parameters' => serialize(['foo' => 'bar'])]);

        // The parameters stay with the type they belong to
        $this->assertModified(['bannerId' => $bannerId, 'extBannerType' => self::GENERIC_HTML]);
        $this->assertSame(serialize(['foo' => 'bar']), OA_Dal::staticGetDO('banners', $bannerId)->parameters);

        $this->assertModified(['bannerId' => $bannerId, 'extBannerType' => self::HTML]);
        $this->assertBannerType(self::HTML, $bannerId);
        $this->assertSame(serialize(null), OA_Dal::staticGetDO('banners', $bannerId)->parameters);

        // Banners without a type get the generic one
        $bannerId = $this->createBanner('txt', null);
        $this->assertModified(['bannerId' => $bannerId, 'bannerText' => 'foo']);
        $this->assertBannerType(self::GENERIC_TEXT, $bannerId);
    }

    public function testMissingPlugin(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testBannerTypes'] = 0;

        // The current type can be sent back, whatever it is
        $this->assertCurrentTypeAccepted('html', self::HTML);
        $this->assertCurrentTypeAccepted('web', 'foo');
    }

    private function assertCurrentTypeAccepted(string $storageType, string $extBannerType): void
    {
        $bannerId = $this->createBanner($storageType, $extBannerType);
        $this->assertModified(['bannerId' => $bannerId, 'extBannerType' => $extBannerType]);
        $this->assertModified(['bannerId' => $bannerId, 'bannerName' => 'Renamed']);
        $this->assertBannerType($extBannerType, $bannerId);
    }

    public function testExtFields(): void
    {
        $type = 'bannerTypeHtml:testBannerTypes:fieldsHtml';
        $aNew = ['campaignId' => $this->campaignId, 'width' => 5, 'extBannerType' => $type];
        $bannerCount = OA_Dal::factoryDO('banners')->count();

        $this->assertRefused("Field 'title' in 'extFields' is required", $aNew);
        $this->assertRefused("Field 'count' in 'extFields' is not valid: More than the width", $aNew + ['extFields' => ['title' => 'foo', 'count' => 6]]);
        $this->assertRefused('Not prepared', $aNew + ['extFields' => ['title' => 'no prepare']]);
        $this->assertRefused('Not saved', $aNew + ['extFields' => ['title' => 'no save']]);
        $this->assertSame($bannerCount, OA_Dal::factoryDO('banners')->count(), 'An incomplete banner was left');

        $bannerId = $this->assertModified($aNew + ['extFields' => ['title' => 'foo', 'count' => 5]]);
        $this->assertExtFields(['title' => 'foo', 'colour' => 'red', 'count' => 5], $bannerId);
        $this->assertSame('foo', \Plugins_BannerTypeHtml_TestBannerTypes_FieldsHtml::$aSaved[$bannerId]->title);

        // The fields that are not sent are kept
        $this->assertModified(['bannerId' => $bannerId, 'extFields' => ['colour' => 'green']]);
        $this->assertModified(['bannerId' => $bannerId, 'bannerName' => 'Renamed']);
        $this->assertExtFields(['title' => 'foo', 'colour' => 'green', 'count' => 5], $bannerId);

        // Also when the plugin is missing, but then they can't be changed
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testBannerTypes'] = 0;
        $this->assertExtFields(null, $bannerId);
        $this->assertModified(['bannerId' => $bannerId, 'bannerName' => 'Renamed again']);
        $this->assertRefused("Field 'extFields' can't be used, as the type has no fields or its plugin is not enabled", ['bannerId' => $bannerId, 'extFields' => ['colour' => 'red']]);
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testBannerTypes'] = 1;
        $this->assertExtFields(['title' => 'foo', 'colour' => 'green', 'count' => 5], $bannerId);

        // Changing type needs the fields of the new one, and drops those of the old one
        $this->assertModified(['bannerId' => $bannerId, 'extBannerType' => self::HTML]);
        $this->assertExtFields(null, $bannerId);
        $this->assertRefused("Field 'title' in 'extFields' is required", ['bannerId' => $bannerId, 'extBannerType' => $type]);
        $this->assertRefused("Field 'extFields' can't be used, as the type has no fields or its plugin is not enabled", ['campaignId' => $this->campaignId, 'storageType' => 'url', 'imageURL' => 'https://example.com/a.png', 'extFields' => ['title' => 'foo']]);
    }

    public function testUnsupportedType(): void
    {
        $type = 'bannerTypeHtml:testBannerTypes:unsupportedHtml';
        $this->assertRefused("Field 'extBannerType' is a type that can't be set through the API: " . $type, ['campaignId' => $this->campaignId, 'extBannerType' => $type]);

        // The banners that have it can be changed
        $bannerId = $this->createBanner('html', $type);
        $this->assertModified(['bannerId' => $bannerId, 'extBannerType' => $type, 'bannerName' => 'Renamed']);
        $this->assertBannerType($type, $bannerId);
    }

    public function testTypes(): void
    {
        $aTypes = null;
        $this->assertTrue($this->dllBanner->getBannerTypes($aTypes));
        $this->assertSame(['sql', 'web', 'url', 'html', 'html', 'txt'], array_column($aTypes, 'storageType'));
        $aTypes = array_column(array_slice($aTypes, 3), null, 'extBannerType');
        $this->assertSame([self::HTML, 'bannerTypeHtml:testBannerTypes:fieldsHtml', self::TEXT], array_keys($aTypes));
        $this->assertSame([], $aTypes[self::HTML]['extFields']);
        $this->assertSame(['title', 'colour', 'count', 'loop', 'video'], array_column($aTypes['bannerTypeHtml:testBannerTypes:fieldsHtml']['extFields'], 'name'));
    }

    private function assertExtFields(?array $aExpected, int $bannerId): void
    {
        $oBanner = null;
        $this->assertTrue($this->dllBanner->getBanner($bannerId, $oBanner));
        $this->assertSame($aExpected, $oBanner->extFields);
    }

    private function createBanner(string $storageType, ?string $extBannerType, array $aFields = []): int
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $this->campaignId;
        $doBanners->storagetype = $storageType;
        $doBanners->ext_bannertype = $extBannerType ?? OX_DATAOBJECT_NULL;
        foreach ($aFields as $field => $value) {
            $doBanners->$field = $value;
        }

        return (int) DataGenerator::generateOne($doBanners);
    }

    /**
     * @return int The ID of the banner
     */
    private function assertModified(array $aFields): int
    {
        $oBanner = $this->createInfo($aFields);
        $this->assertTrue($this->dllBanner->modify($oBanner), (string) $this->dllBanner->getLastError());

        return (int) $oBanner->bannerId;
    }

    private function assertRefused(string $error, array $aFields): void
    {
        $oBanner = $this->createInfo($aFields);
        $this->assertFalse($this->dllBanner->modify($oBanner));
        $this->assertSame($error, $this->dllBanner->getLastError());
    }

    private function createInfo(array $aFields): OA_Dll_BannerInfo
    {
        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->readDataFromArray($aFields);

        return $oBanner;
    }

    private function assertBannerType(?string $extBannerType, int $bannerId): void
    {
        $this->assertSame($extBannerType, OA_Dal::staticGetDO('banners', $bannerId)->ext_bannertype);
    }
}
