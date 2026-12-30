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

use OA_Dal;
use OA_Dll_AdvertiserInfo;
use OA_Dll_BannerInfo;
use OA_Dll_CampaignInfo;

/**
 * The tests of the Banner webservice API
 */
abstract class BannerTestCase extends ApiTestCase
{
    protected int $campaignId;

    protected function setUp(): void
    {
        parent::setUp();

        $oAdvertiser = new OA_Dll_AdvertiserInfo();
        $oAdvertiser->advertiserName = 'test advertiser';
        $advertiserId = $this->oApi->addAdvertiser($oAdvertiser);

        $oCampaign = new OA_Dll_CampaignInfo();
        $oCampaign->campaignName = 'test campaign';
        $oCampaign->advertiserId = $advertiserId;
        $this->campaignId = $this->oApi->addCampaign($oCampaign);
    }

    public function testAddModify(): void
    {
        $gif = "GIF89a\001\0\001\0\200\0\0\377\377\377\0\0\0!\371\004\0\0\0\0\0,\0\0\0\0\001\0\001\0\0\002\002D\001\0;";

        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->bannerName = 'test 1';
        $oBanner->campaignId = $this->campaignId;
        $oBanner->storageType = 'sql';
        $oBanner->aImage = [
            'filename' => '1x1.gif',
            'content' => $gif,
        ];

        $bannerId = $this->oApi->addBanner($oBanner);

        $this->assertNotEmpty($bannerId);

        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $this->assertNotEmpty($doBanners->filename);
        $this->assertFalse((bool) $doBanners->iframe_friendly);

        $doImages = OA_Dal::staticGetDO('images', $doBanners->filename);
        $this->assertEquals($gif, $doImages->contents);
    }

    public function testIframeFriendly(): void
    {
        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->bannerName = 'test 2';
        $oBanner->campaignId = $this->campaignId;
        $oBanner->storageType = 'html';
        $oBanner->htmlTemplate = 'foobar';
        $oBanner->width = 468;
        $oBanner->height = 60;

        $bannerId = $this->oApi->addBanner($oBanner);

        $this->assertNotEmpty($bannerId);

        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $this->assertTrue((bool) $doBanners->iframe_friendly);
    }
}
