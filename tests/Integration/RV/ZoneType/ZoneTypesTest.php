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

namespace RV\Tests\Integration\RV\ZoneType;

use Admin_DA;
use DataGenerator;
use Language_Loader;
use OA_Dal;
use OA_DB;
use OA_Dll_Zone;
use OA_Dll_ZoneInfo;
use PEAR;
use PHPUnit\Framework\Attributes\Group;
use RV\Admin\Twig\AdminExtension;
use RV\Tests\TestCase;
use RV\ZoneType\ZoneTypes;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dll/Zone.php';
require_once MAX_PATH . '/lib/OA/Dll/ZoneInfo.php';
require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
Language_Loader::load();

/**
 * Tests the types of zones added by plugins, with the plugin of tests/data/plugins
 */
#[Group('dal')]
class ZoneTypesTest extends TestCase
{
    private const TYPE = 'zoneTypes:testZoneTypes:htmlOnly';
    private const SIZES = 'zoneTypes:testSizesZoneTypes:sizes';
    private const FIXED = 'zoneTypes:testSizesZoneTypes:fixed';
    private const SIZELESS = 'zoneTypes:testSizelessZoneTypes:sizeless';

    private array $aConf;

    protected function setUp(): void
    {
        $this->aConf = $GLOBALS['_MAX']['CONF'];
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $this->enablePlugin(true);
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['CONF'] = $this->aConf;
        DataGenerator::cleanUp(['ad_zone_assoc', 'placement_zone_assoc']);
    }

    public function testSelectable(): void
    {
        $this->assertSame([0, 3, 4, self::TYPE], array_keys(ZoneTypes::getSelectable()));

        $this->enablePlugin(false);
        $this->assertSame([0, 3, 4], array_keys(ZoneTypes::getSelectable()));

        // The type of the zone is always there, even when it's no longer supported
        $this->assertSame([0, 3, 4, 'zoneTypes:legacyZones:popup'], array_keys(ZoneTypes::getSelectable(['delivery' => 2])));
        $this->assertSame([0, 3, 4, self::TYPE], array_keys(ZoneTypes::getSelectable(['delivery' => RV_ZonePlugin, 'ext_zonetype' => self::TYPE])));
    }

    public function testCoreTypes(): void
    {
        $oText = ZoneTypes::getForZone(['type' => '3']);
        $this->assertSame([0, 0], $oText->getFixedSize());
        $this->assertTrue($oText->supportsAppend());
        $this->assertNull($oText->getExtZoneType());

        $oEmail = ZoneTypes::getForZone(['delivery' => MAX_ZoneEmail, 'ext_zonetype' => null]);
        $this->assertFalse($oEmail->supportsChaining());
        $this->assertFalse($oEmail->isInWebsiteCode());

        $this->assertSame('0', ZoneTypes::getForZone(['delivery' => 0])->getTypeId());
    }

    public function testPluginDelivery(): void
    {
        $this->assertSame(-1, RV_ZonePlugin);
        $this->assertSame(RV_ZonePlugin, ZoneTypes::getSelectable()[self::TYPE]->getDelivery());

        // The video zones keep the values they had in the core
        $this->assertSame(OX_ZoneVideoInstream, ZoneTypes::getPluginDelivery('zoneTypes:vastInlineBannerTypeHtml:inline'));
        $this->assertSame(OX_ZoneVideoOverlay, ZoneTypes::getPluginDelivery('zoneTypes:vastOverlayBannerTypeHtml:overlay'));
    }

    public function testMissingPlugin(): void
    {
        $aZone = ['delivery' => RV_ZonePlugin, 'ext_zonetype' => self::TYPE, 'width' => '*', 'height' => 60];
        $this->assertFalse(ZoneTypes::getForZone($aZone)->isMissing());

        $this->enablePlugin(false);
        $oType = ZoneTypes::getForZone($aZone);
        $this->assertTrue($oType->isMissing());
        $this->assertSame(self::TYPE, $oType->getName());
        $this->assertSame(['level' => 'warning', 'text' => self::TYPE . ', plugin missing', 'tag' => 'Plugin missing'], ZoneTypes::getProblem($aZone));
        $this->assertSame('Custom', (new AdminExtension())->zoneSize(-3, -3, 6));
        $this->assertSame([RV_ZonePlugin, self::TYPE], [$oType->getDelivery(), $oType->getExtZoneType()]);
        $this->assertNull($oType->getFixedSize());
        $this->assertFalse($oType->acceptsInvocationTag('invocationTags:oxInvocationTags:async'));

        // The video zones have a name, and are found without their identifier too
        $oVideo = ZoneTypes::getForZone(['delivery' => 6, 'width' => -3, 'height' => -3]);
        $this->assertSame('zoneTypes:vastInlineBannerTypeHtml:inline', $oVideo->getExtZoneType());
        $this->assertSame('Inline Video ad', $oVideo->getName());
        $this->assertSame([-3, -3], $oVideo->getFixedSize());

        // Without the identifier there is no way to tell the plugin
        $oUnknown = ZoneTypes::getForZone(['delivery' => '-1', 'width' => 468, 'height' => 60]);
        $this->assertTrue($oUnknown->isMissing());
        $this->assertSame('Unknown', $oUnknown->getName());

        // Other components are not zone types
        $this->assertTrue(ZoneTypes::getForZone(['delivery' => RV_ZonePlugin, 'ext_zonetype' => 'invocationTags:oxInvocationTags:async'])->isMissing());
        $this->assertTrue(ZoneTypes::getForZone(['delivery' => RV_ZonePlugin, 'ext_zonetype' => '../../foo'])->isMissing());
    }

    public function testLegacyTypes(): void
    {
        foreach ([
            1 => ['zoneTypes:legacyZones:interstitial', 'Interstitial or Floating DHTML'],
            2 => ['zoneTypes:legacyZones:popup', 'Popup'],
        ] as $delivery => [$identifier, $name]) {
            $oType = ZoneTypes::getForZone(['delivery' => (string) $delivery, 'width' => 468, 'height' => 60]);
            $this->assertTrue($oType->isMissing());
            $this->assertSame($name, $oType->getName());
            $this->assertTrue(ZoneTypes::isLegacy($oType));
            $this->assertSame([$delivery, $identifier], [$oType->getDelivery(), $oType->getExtZoneType()]);
            $this->assertNull($oType->getFixedSize());
            $this->assertFalse($oType->isInWebsiteCode());
        }

        $this->assertSame(['level' => 'error', 'text' => 'Popup, no longer supported', 'tag' => 'No longer supported'], ZoneTypes::getProblem(['type' => '2']));
        $this->assertNull(ZoneTypes::getProblem(['type' => '0']));

        $oExtension = new AdminExtension();
        $this->assertSame($oExtension->bannerSize(468, 60), $oExtension->zoneSize(468, 60, 2));
    }

    public function testLegacyZone(): void
    {
        [$zoneId, $campaignId, $htmlId, $webId] = $this->createEntities();
        $this->assertFalse(PEAR::isError(Admin_DA::addAdZone(['zone_id' => $zoneId, 'ad_id' => $htmlId])));
        // As in the zones created before the upgrade, only "delivery" has the type
        $prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        OA_DB::singleton()->exec("UPDATE {$prefix}zones SET delivery = 2, ext_zonetype = NULL WHERE zoneid = {$zoneId}");

        // Linked banners stay, but there can't be new ones
        $this->assertFalse(Admin_DA::canLinkPlacementToZone($zoneId, $campaignId));
        $result = Admin_DA::addAdZone(['zone_id' => $zoneId, 'ad_id' => $webId]);
        $this->assertTrue(PEAR::isError($result));
        $this->assertSame('The type of this zone is no longer supported', $result->getMessage());
        $this->assertEquals(0, OA_Dal::factoryDAL('zones')->_linkZonesToCampaignsBannersOrSingleBanner([$zoneId], $campaignId, $webId));
        $this->assertSame([$htmlId], $this->getLinkedAds($zoneId));

        // The API can still change the zone, which keeps its type
        $oDll = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);
        $oDll->method('checkPermissions')->willReturn(true);
        $oZone = new OA_Dll_ZoneInfo();
        $oZone->zoneId = $zoneId;
        $oZone->type = 2;
        $oZone->zoneName = 'Renamed';
        $this->assertTrue($oDll->modify($oZone), (string) $oDll->getLastError());
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $this->assertEquals([2, 'Renamed', 'zoneTypes:legacyZones:popup'], [$doZones->delivery, $doZones->zonename, $doZones->ext_zonetype]);

        // Or change it to another type
        $oZone->type = 0;
        $this->assertTrue($oDll->modify($oZone), (string) $oDll->getLastError());
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $this->assertEquals([0, null], [$doZones->delivery, $doZones->ext_zonetype]);

        // There can't be new ones
        foreach (['type' => 2, 'extZoneType' => 'zoneTypes:legacyZones:popup'] as $field => $value) {
            $oNewZone = new OA_Dll_ZoneInfo();
            $oNewZone->publisherId = (int) $doZones->affiliateid;
            $oNewZone->zoneName = 'New';
            $oNewZone->{$field} = $value;
            $this->assertFalse($oDll->modify($oNewZone));
        }
    }

    public function testZoneSize(): void
    {
        $oExtension = new AdminExtension();
        $this->assertSame($oExtension->bannerSize(468, 60) . ' (HTML &lt;only&gt;)', $oExtension->zoneSize(468, 60, RV_ZonePlugin, self::TYPE));
        $this->assertSame($oExtension->bannerSize(468, 60), $oExtension->zoneSize(468, 60, 0));
        $this->assertSame('Custom (Text ad)', $oExtension->zoneSize(0, 0, 3));
    }

    public function testSizes(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testSizesZoneTypes'] = 1;
        $oType = ZoneTypes::getSelectable()[self::SIZES];
        $aSizes = ['300x250' => 'Medium <rectangle>', '300x600' => 'Half page', '-1x90' => 'Any width'];

        $this->assertNull(ZoneTypes::getSizes(ZoneTypes::getForZone(['delivery' => 0])));
        $this->assertNull(ZoneTypes::getSizes(ZoneTypes::getSelectable()[self::FIXED]));
        $this->assertSame($aSizes, ZoneTypes::getSizes($oType));

        // The current size is kept, unless the type changes
        $aZone = ['delivery' => RV_ZonePlugin, 'ext_zonetype' => self::SIZES, 'width' => '*', 'height' => '90'];
        $this->assertSame($aSizes, ZoneTypes::getSizes($oType, $aZone));
        $aZone['height'] = 60;
        $this->assertSame($aSizes + ['-1x60' => 'Custom (* x 60)'], ZoneTypes::getSizes($oType, $aZone));
        $this->assertSame($aSizes, ZoneTypes::getSizes($oType, ['delivery' => 0, 'ext_zonetype' => null] + $aZone));

        // In the list of zones
        $oExtension = new AdminExtension();
        $this->assertSame('<bdi>Medium &lt;rectangle&gt;</bdi> (' . self::SIZES . ')', $oExtension->zoneSize(300, 250, RV_ZonePlugin, self::SIZES));
        $this->assertSame('<bdi>Any width</bdi> (' . self::SIZES . ')', $oExtension->zoneSize(-1, 90, RV_ZonePlugin, self::SIZES));
        $this->assertSame($oExtension->bannerSize(468, 60) . ' (' . self::SIZES . ')', $oExtension->zoneSize(468, 60, RV_ZonePlugin, self::SIZES));
        $this->assertSame($oExtension->bannerSize(300, 250) . ' (' . self::FIXED . ')', $oExtension->zoneSize(300, 250, RV_ZonePlugin, self::FIXED));
    }

    public function testApiSizes(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testSizesZoneTypes'] = 1;
        $dllZone = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);
        $dllZone->method('checkPermissions')->willReturn(true);
        $aNew = ['publisherId' => (int) DataGenerator::generateOne('affiliates', true), 'extZoneType' => self::SIZES];
        $error = "Fields 'width' and 'height' must be one of the sizes of the zone type: 300x250, 300x600, -1x90";

        $this->assertApiRefuses($error, $dllZone, $aNew);
        $this->assertApiRefuses($error, $dllZone, $aNew + ['width' => 468, 'height' => 60]);
        $zoneId = $this->assertApiSaves($dllZone, $aNew + ['width' => 300, 'height' => 250]);
        $this->assertApiSaves($dllZone, ['zoneId' => $zoneId, 'height' => 600]);
        $this->assertZoneSize(300, 600, $zoneId);
        $this->assertApiRefuses($error, $dllZone, ['zoneId' => $zoneId, 'width' => 468]);
        $this->assertApiSaves($dllZone, ['zoneId' => $zoneId, 'width' => -1, 'height' => 90]);

        // Changing the type needs one of its sizes
        $bannerId = $this->create('zones', ['delivery' => 0, 'width' => 468, 'height' => 60]);
        $this->assertApiRefuses($error, $dllZone, ['zoneId' => $bannerId, 'extZoneType' => self::SIZES]);
        $this->assertApiSaves($dllZone, ['zoneId' => $bannerId, 'extZoneType' => self::SIZES, 'width' => 300, 'height' => 250]);
        $this->assertApiSaves($dllZone, ['zoneId' => $bannerId, 'type' => 0, 'width' => 468]);
        $this->assertZoneSize(468, 250, $bannerId);

        // A size which is no longer in the list can stay
        $oldId = $this->create('zones', ['delivery' => RV_ZonePlugin, 'ext_zonetype' => self::SIZES, 'width' => 468, 'height' => 60]);
        $this->assertApiSaves($dllZone, ['zoneId' => $oldId, 'zoneName' => 'Renamed']);
        $this->assertApiSaves($dllZone, ['zoneId' => $oldId, 'extZoneType' => self::SIZES, 'width' => 468, 'height' => 60]);

        $fixedId = $this->assertApiSaves($dllZone, ['extZoneType' => self::FIXED] + $aNew);
        $this->assertZoneSize(300, 250, $fixedId);

        $aTypes = null;
        $this->assertTrue($dllZone->getZoneTypes($aTypes));
        $aTypes = array_column($aTypes, null, 'extZoneType');
        $this->assertSame(['width' => -1, 'height' => 90, 'name' => 'Any width'], $aTypes[self::SIZES]['sizes'][2]);
        $this->assertArrayNotHasKey('sizes', $aTypes[self::FIXED]);
    }

    public function testLinking(): void
    {
        [$zoneId, $campaignId, $htmlId, $webId] = $this->createEntities();

        $this->assertFalse(PEAR::isError(Admin_DA::addAdZone(['zone_id' => $zoneId, 'ad_id' => $htmlId])));
        $this->assertTrue(PEAR::isError(Admin_DA::addAdZone(['zone_id' => $zoneId, 'ad_id' => $webId])));
        $this->assertSame([$htmlId], $this->getLinkedAds($zoneId));

        // Linked banners stay when the plugin is missing, but there can't be new ones
        $this->enablePlugin(false);
        $this->assertFalse(Admin_DA::canLinkPlacementToZone($zoneId, $campaignId));
        $this->assertTrue(PEAR::isError(Admin_DA::addAdZone(['zone_id' => $zoneId, 'ad_id' => $webId])));
        $this->assertSame([$htmlId], $this->getLinkedAds($zoneId));
        $this->assertTrue(MAX_checkAdZoneValid(Admin_DA::getZone($zoneId), Admin_DA::getAd($htmlId)));

        $this->enablePlugin(true);
        $this->assertTrue(Admin_DA::canLinkPlacementToZone($zoneId, $campaignId));
    }

    public function testBatchLinking(): void
    {
        [$zoneId, $campaignId, $htmlId, $webId] = $this->createEntities();
        $dalZones = OA_Dal::factoryDAL('zones');

        $this->enablePlugin(false);
        $this->assertEquals(0, $dalZones->linkZonesToCampaign([$zoneId], $campaignId));
        $this->assertEquals(0, $dalZones->linkZonesToBanner([$zoneId], $htmlId));
        $this->assertSame([], $this->getLinkedAds($zoneId));

        $this->enablePlugin(true);
        $this->assertEquals(0, $dalZones->linkZonesToBanner([$zoneId], $webId));
        $this->assertEquals(1, $dalZones->linkZonesToCampaign([$zoneId], $campaignId));
        $this->assertSame([$htmlId], $this->getLinkedAds($zoneId));
    }

    public function testApi(): void
    {
        [$zoneId] = $this->createEntities();
        $dllZone = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);
        $dllZone->method('checkPermissions')->willReturn(true);

        // The current type of a zone can be sent back
        $oZone = null;
        $this->assertTrue($dllZone->getZone($zoneId, $oZone));
        $this->assertEquals(RV_ZonePlugin, $oZone->type);
        $oZone = new OA_Dll_ZoneInfo();
        $oZone->zoneId = $zoneId;
        $oZone->type = RV_ZonePlugin;
        $oZone->zoneName = 'Renamed';
        $this->assertTrue($dllZone->modify($oZone));
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $this->assertSame(['Renamed', self::TYPE], [$doZones->zonename, $doZones->ext_zonetype]);

        // Other changes don't touch it
        $oOtherZone = new OA_Dll_ZoneInfo();
        $oOtherZone->zoneId = $zoneId;
        $oOtherZone->comments = 'Commented';
        $this->assertTrue($dllZone->modify($oOtherZone));
        $this->assertZoneType(RV_ZonePlugin, self::TYPE, $zoneId);

        // The types of plugins can't be set by number
        $oNewZone = new OA_Dll_ZoneInfo();
        $oNewZone->publisherId = (int) $doZones->affiliateid;
        $oNewZone->type = RV_ZonePlugin;
        $this->assertFalse($dllZone->modify($oNewZone));

        // Changing to a core type removes the one of the plugin
        $oZone->type = 0;
        $this->assertTrue($dllZone->modify($oZone));
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $this->assertEquals(0, $doZones->delivery);
        $this->assertNull($doZones->ext_zonetype);

        // A video zone gets its identifier when it's sent back, even if it was saved without it
        $doZones->query("UPDATE {$doZones->tableName()} SET delivery = " . OX_ZoneVideoOverlay . " WHERE zoneid = {$zoneId}");
        $this->assertNull(OA_Dal::staticGetDO('zones', $zoneId)->ext_zonetype);
        $oZone->type = OX_ZoneVideoOverlay;
        $this->assertTrue($dllZone->modify($oZone));
        $this->assertZoneType(OX_ZoneVideoOverlay, 'zoneTypes:vastOverlayBannerTypeHtml:overlay', $zoneId);
    }

    public function testApiExtZoneType(): void
    {
        [$zoneId] = $this->createEntities();
        $publisherId = (int) OA_Dal::staticGetDO('zones', $zoneId)->affiliateid;
        $dllZone = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);
        $dllZone->method('checkPermissions')->willReturn(true);
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testSizelessZoneTypes'] = 1;

        // Read
        $oZone = null;
        $this->assertTrue($dllZone->getZone($zoneId, $oZone));
        $this->assertSame(self::TYPE, $oZone->extZoneType);
        $this->assertTrue($dllZone->getZone($this->create('zones', ['delivery' => 0]), $oZone));
        $this->assertNull($oZone->extZoneType);

        // Add, with or without the number
        $newZoneId = $this->assertApiSaves($dllZone, ['publisherId' => $publisherId, 'extZoneType' => self::TYPE, 'width' => 468, 'height' => 60]);
        $this->assertZoneType(RV_ZonePlugin, self::TYPE, $newZoneId);
        $this->assertZoneSize(468, 60, $newZoneId);
        $newZoneId = $this->assertApiSaves($dllZone, ['publisherId' => $publisherId, 'type' => RV_ZonePlugin, 'extZoneType' => self::TYPE]);
        $this->assertZoneType(RV_ZonePlugin, self::TYPE, $newZoneId);

        // An empty identifier is the same as none
        $newZoneId = $this->assertApiSaves($dllZone, ['publisherId' => $publisherId, 'extZoneType' => '']);
        $this->assertZoneType(phpAds_ZoneBanner, null, $newZoneId);

        // Change to another type, with a size that can't be changed
        $this->assertApiSaves($dllZone, ['zoneId' => $newZoneId, 'extZoneType' => self::SIZELESS, 'width' => 468, 'height' => 60]);
        $this->assertZoneType(RV_ZonePlugin, self::SIZELESS, $newZoneId);
        $this->assertZoneSize(-3, -3, $newZoneId);
        $this->assertApiSaves($dllZone, ['zoneId' => $newZoneId, 'width' => 468]);
        $this->assertZoneSize(-3, -3, $newZoneId);
        $this->assertApiSaves($dllZone, ['zoneId' => $newZoneId, 'type' => 0, 'width' => 468, 'height' => 60]);
        $this->assertZoneType(phpAds_ZoneBanner, null, $newZoneId);
        $this->assertZoneSize(468, 60, $newZoneId);

        // Invalid values
        $notAvailable = "Field 'extZoneType' is not an available zone type: ";
        foreach (['foo', '3', 'zoneTypes:testZoneTypes:foo', 'invocationTags:oxInvocationTags:async', 'zoneTypes:vastInlineBannerTypeHtml:inline'] as $extZoneType) {
            $this->assertApiRefuses($notAvailable . $extZoneType, $dllZone, ['publisherId' => $publisherId, 'extZoneType' => $extZoneType]);
        }
        $this->assertApiRefuses("Field 'extZoneType' is not string", $dllZone, ['zoneId' => $zoneId, 'extZoneType' => 3]);
        $mismatch = "Field 'type' must be -1 or omitted when 'extZoneType' is " . self::TYPE;
        $this->assertApiRefuses($mismatch, $dllZone, ['publisherId' => $publisherId, 'type' => 0, 'extZoneType' => self::TYPE]);
        $this->assertApiRefuses($mismatch, $dllZone, ['zoneId' => $zoneId, 'type' => 0, 'extZoneType' => self::TYPE]);

        // The current type can be sent back when the plugin is missing, but not used elsewhere
        $this->enablePlugin(false);
        $this->assertApiSaves($dllZone, ['zoneId' => $zoneId, 'type' => RV_ZonePlugin, 'extZoneType' => self::TYPE]);
        $this->assertApiSaves($dllZone, ['zoneId' => $zoneId, 'zoneName' => 'Renamed']);
        $this->assertZoneType(RV_ZonePlugin, self::TYPE, $zoneId);
        $this->assertZoneSize(468, 60, $zoneId);
        $this->assertApiRefuses($notAvailable . self::TYPE, $dllZone, ['zoneId' => $newZoneId, 'extZoneType' => self::TYPE]);

        // The video types have their own numbers
        $videoId = $this->create('zones', ['delivery' => OX_ZoneVideoInstream, 'width' => -3, 'height' => -3]);
        $inline = 'zoneTypes:vastInlineBannerTypeHtml:inline';
        $this->assertApiSaves($dllZone, ['zoneId' => $videoId, 'type' => OX_ZoneVideoInstream, 'extZoneType' => $inline]);
        $this->assertZoneType(OX_ZoneVideoInstream, $inline, $videoId);
        $this->assertApiRefuses("Field 'type' must be 6 or omitted when 'extZoneType' is " . $inline, $dllZone, ['zoneId' => $videoId, 'type' => RV_ZonePlugin, 'extZoneType' => $inline]);

        // A zone with an unknown plugin type can still be saved
        $unknownId = $this->create('zones', ['delivery' => RV_ZonePlugin, 'ext_zonetype' => OX_DATAOBJECT_NULL]);
        $this->assertApiSaves($dllZone, ['zoneId' => $unknownId, 'zoneName' => 'Renamed']);
        $this->assertZoneType(RV_ZonePlugin, null, $unknownId);
    }

    public function testApiExtFields(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testFieldsZoneTypes'] = 1;
        $type = 'zoneTypes:testFieldsZoneTypes:fields';
        $unsupported = 'zoneTypes:testFieldsZoneTypes:unsupported';
        $dllZone = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);
        $dllZone->method('checkPermissions')->willReturn(true);
        $aNew = ['publisherId' => (int) DataGenerator::generateOne('affiliates', true), 'extZoneType' => $type];
        $zoneCount = OA_Dal::factoryDO('zones')->count();

        $this->assertApiRefuses("Field 'position' in 'extFields' is required", $dllZone, $aNew);
        $this->assertApiRefuses('Not saved', $dllZone, $aNew + ['zoneName' => 'no save', 'extFields' => ['position' => 'top']]);
        $this->assertApiRefuses("Field 'extZoneType' is a type that can't be set through the API: " . $unsupported, $dllZone, ['extZoneType' => $unsupported] + $aNew);
        $this->assertSame($zoneCount, OA_Dal::factoryDO('zones')->count(), 'An incomplete zone was left');

        $zoneId = $this->assertApiSaves($dllZone, $aNew + ['extFields' => ['position' => 'top']]);
        $this->assertApiSaves($dllZone, ['zoneId' => $zoneId, 'extFields' => ['position' => 'bottom']]);
        $this->assertApiSaves($dllZone, ['zoneId' => $zoneId, 'zoneName' => 'Renamed']);
        $oZone = null;
        $this->assertTrue($dllZone->getZone($zoneId, $oZone));
        $this->assertSame(['position' => 'bottom'], $oZone->extFields);

        $this->assertApiRefuses(
            "Field 'extFields' can't be used, as the type has no fields or its plugin is not enabled",
            $dllZone,
            ['zoneId' => $zoneId, 'type' => 0, 'extFields' => ['position' => 'top']],
        );

        // The zones that have an unsupported type can be changed
        $unsupportedId = $this->create('zones', ['delivery' => RV_ZonePlugin, 'ext_zonetype' => $unsupported]);
        $this->assertApiSaves($dllZone, ['zoneId' => $unsupportedId, 'extZoneType' => $unsupported, 'zoneName' => 'Renamed']);

        $aTypes = null;
        $this->assertTrue($dllZone->getZoneTypes($aTypes));
        $this->assertSame([0, 3, 4, RV_ZonePlugin, RV_ZonePlugin], array_column($aTypes, 'type'));
        $this->assertSame([$type, self::TYPE], array_column($aTypes, 'extZoneType'));
    }

    public function testDataObject(): void
    {
        // The identifier follows the number
        $zoneId = $this->create('zones', ['delivery' => OX_ZoneVideoInstream]);
        $this->assertZoneType(OX_ZoneVideoInstream, 'zoneTypes:vastInlineBannerTypeHtml:inline', $zoneId);

        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $doZones->delivery = OX_ZoneVideoOverlay;
        $doZones->update();
        $this->assertZoneType(OX_ZoneVideoOverlay, 'zoneTypes:vastOverlayBannerTypeHtml:overlay', $zoneId);

        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $doZones->delivery = phpAds_ZoneText;
        $doZones->update();
        $this->assertZoneType(phpAds_ZoneText, null, $zoneId);

        // Except for the types of plugins, enabled or not
        $this->enablePlugin(false);
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $doZones->delivery = RV_ZonePlugin;
        $doZones->ext_zonetype = self::TYPE;
        $doZones->update();
        $this->assertZoneType(RV_ZonePlugin, self::TYPE, $zoneId);

        // Changes to something else don't touch it
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->zoneid = $zoneId;
        $doZones->zonename = 'Renamed';
        $doZones->update();
        $this->assertZoneType(RV_ZonePlugin, self::TYPE, $zoneId);
        $this->assertSame('Renamed', OA_Dal::staticGetDO('zones', $zoneId)->zonename);
    }

    private function assertZoneType(int $delivery, ?string $extZoneType, int $zoneId): void
    {
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $this->assertSame([$delivery, $extZoneType], [(int) $doZones->delivery, $doZones->ext_zonetype]);
    }

    private function assertZoneSize(int $width, int $height, int $zoneId): void
    {
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $this->assertSame([$width, $height], [(int) $doZones->width, (int) $doZones->height]);
    }

    /**
     * @return int The ID of the zone
     */
    private function assertApiSaves(OA_Dll_Zone $dllZone, array $aFields): int
    {
        $oZone = new OA_Dll_ZoneInfo();
        $oZone->readDataFromArray($aFields);
        $this->assertTrue($dllZone->modify($oZone), (string) $dllZone->getLastError());

        return (int) $oZone->zoneId;
    }

    private function assertApiRefuses(string $error, OA_Dll_Zone $dllZone, array $aFields): void
    {
        $oZone = new OA_Dll_ZoneInfo();
        $oZone->readDataFromArray($aFields);
        $this->assertFalse($dllZone->modify($oZone));
        $this->assertSame($error, $dllZone->getLastError());
    }

    private function enablePlugin(bool $enabled): void
    {
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testZoneTypes'] = (int) $enabled;
    }

    /**
     * @return array{int, int, int, int} The IDs of a zone, a campaign, an HTML and a web banner
     */
    private function createEntities(): array
    {
        $agencyId = $this->create('agency', []);
        $affiliateId = $this->create('affiliates', ['agencyid' => $agencyId]);
        $clientId = $this->create('clients', ['agencyid' => $agencyId]);
        $campaignId = $this->create('campaigns', ['clientid' => $clientId]);

        return [
            $this->create('zones', ['affiliateid' => $affiliateId, 'delivery' => RV_ZonePlugin, 'ext_zonetype' => self::TYPE, 'width' => 468, 'height' => 60]),
            $campaignId,
            $this->create('banners', ['campaignid' => $campaignId, 'storagetype' => 'html', 'width' => 468, 'height' => 60]),
            $this->create('banners', ['campaignid' => $campaignId, 'storagetype' => 'web', 'contenttype' => 'gif', 'width' => 468, 'height' => 60]),
        ];
    }

    private function create(string $table, array $aFields): int
    {
        $do = OA_Dal::factoryDO($table);
        foreach ($aFields as $field => $value) {
            $do->$field = $value;
        }

        return (int) DataGenerator::generateOne($do);
    }

    /**
     * @return list<int>
     */
    private function getLinkedAds(int $zoneId): array
    {
        return array_map(intval(...), array_keys(Admin_DA::getAdZones(['zone_id' => $zoneId], false, 'ad_id')));
    }
}
