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

use OA_Dal;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the network video ads in the API
 */
#[Group('plg')]
#[RunTestsInSeparateProcesses]
class NetworkApiFieldsTest extends VideoApiFieldsTestCase
{
    protected const PACKAGES = ['openXVideoAds', 'apVideo'];

    private const TYPE = 'bannerTypeHtml:apVideo:Network';

    public function testBanner(): void
    {
        $aTypes = null;
        $this->assertTrue($this->dllBanner->getBannerTypes($aTypes));
        $this->assertSame('vast_url', array_column($aTypes, null, 'extBannerType')[self::TYPE]['extFields'][0]['name']);

        $aNew = ['campaignId' => $this->campaignId, 'extBannerType' => self::TYPE];
        $this->assertRefused("Field 'vast_url' in 'extFields' is required", $aNew);
        $this->assertRefused("Field 'vast_url' in 'extFields' is not valid: URL is not valid", $aNew + ['extFields' => ['vast_url' => 'foo']]);

        $id = $this->save($aNew + ['width' => 468, 'height' => 60, 'extFields' => ['vast_url' => 'https://example.com/vast']]);
        $doBanners = OA_Dal::staticGetDO('banners', $id);
        $this->assertEquals(['https://example.com/vast', -3, -3, 0], [$doBanners->bannertext, $doBanners->width, $doBanners->height, $doBanners->iframe_friendly]);

        $this->assertSame(['vast_url' => 'https://example.com/vast'], $this->read($id));
        $this->save(['bannerId' => $id, 'extFields' => ['vast_url' => 'https://example.com/other']]);
        $this->save(['bannerId' => $id, 'bannerName' => 'Renamed']);
        $this->assertSame(['vast_url' => 'https://example.com/other'], $this->read($id));

        // Where old banners have it
        $doBanners = OA_Dal::staticGetDO('banners', $id);
        $doBanners->bannertext = '';
        $doBanners->imageurl = 'https://example.com/old';
        $doBanners->update();
        $this->assertSame(['vast_url' => 'https://example.com/old'], $this->read($id));
    }
}
