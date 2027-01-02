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

namespace RV\Tests\Integration\Xmlrpc\Php;

use DataGenerator;
use OA_Dal;
use OA_Dll_PublisherInfo;
use OA_Dll_ZoneInfo;
use TestEnv;

/**
 * The tests of the Zone webservice API
 */
abstract class ZoneTestCase extends ApiTestCase
{
    private int $zoneId;

    protected function setUp(): void
    {
        parent::setUp();

        $oPublisher = new OA_Dll_PublisherInfo();
        $oPublisher->publisherName = 'test publisher';
        $publisherId = $this->oApi->addPublisher($oPublisher);

        $oZone = new OA_Dll_ZoneInfo();
        $oZone->zoneName = 'test zone';
        $oZone->publisherId = $publisherId;
        $oZone->width = 468;
        $oZone->height = 60;
        $this->zoneId = $this->oApi->addZone($oZone);

        $this->assertNotEmpty($this->zoneId);
    }

    protected function tearDown(): void
    {
        $this->assertTrue($this->oApi->deleteZone($this->zoneId));
    }

    public function testLinkUnlinkBanner(): void
    {
        $this->assertApiFault(fn () => $this->oApi->linkBanner(-1, -1));
        $this->assertApiFault(fn () => $this->oApi->linkBanner($this->zoneId, -1));

        $campaignId = $this->generateCampaign();
        $bannerId = $this->generateBanner($campaignId, 468);

        $this->assertTrue($this->oApi->linkBanner($this->zoneId, $bannerId));
        $this->assertTrue($this->oApi->unlinkBanner($this->zoneId, $bannerId));

        $this->assertApiFault(fn () => $this->oApi->unlinkBanner($this->zoneId, $bannerId));

        // Test wrong size
        $bannerId = $this->generateBanner($campaignId, 234);
        $this->assertApiFault(fn () => $this->oApi->linkBanner($this->zoneId, $bannerId));

        // Test different agency (auto-generated)
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->width = 468;
        $doBanners->height = 60;
        $bannerId = DataGenerator::generateOne($doBanners, true);
        $this->assertNotEmpty($bannerId);

        $this->assertApiFault(fn () => $this->oApi->linkBanner($this->zoneId, $bannerId));
    }

    public function testLinkUnlinkCampaign(): void
    {
        $this->assertApiFault(fn () => $this->oApi->linkCampaign(-1, -1));
        $this->assertApiFault(fn () => $this->oApi->linkCampaign($this->zoneId, -1));

        $campaignId = $this->generateCampaign();
        $this->generateBanner($campaignId, 468);

        $this->assertTrue($this->oApi->linkCampaign($this->zoneId, $campaignId));
        $this->assertTrue($this->oApi->unlinkCampaign($this->zoneId, $campaignId));

        $this->assertApiFault(fn () => $this->oApi->unlinkCampaign($this->zoneId, $campaignId));
    }

    public function testGenerateTags(): void
    {
        TestEnv::uninstallPluginPackage('openXInvocationTags');
        TestEnv::installPluginPackage('openXInvocationTags');

        $this->assertApiFault(fn () => $this->oApi->generateTags(-1, 'foo'));
        $this->assertApiFault(fn () => $this->oApi->generateTags($this->zoneId, 'foo'));

        $tag1 = $this->oApi->generateTags($this->zoneId, 'adjs');
        $tag2 = $this->oApi->generateTags($this->zoneId, 'adjs', ['source' => 'x']);

        $this->assertNotEmpty($tag1);
        $this->assertNotEmpty($tag2);
        $this->assertNotEquals($tag1, $tag2);
    }

    /**
     * A campaign of the API user's manager
     */
    private function generateCampaign(): int
    {
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $this->agencyId;
        $clientId = DataGenerator::generateOne($doClients);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $clientId;

        return DataGenerator::generateOne($doCampaigns);
    }

    private function generateBanner(int $campaignId, int $width): int
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->width = $width;
        $doBanners->height = 60;
        $bannerId = DataGenerator::generateOne($doBanners);
        $this->assertNotEmpty($bannerId);

        return $bannerId;
    }
}
