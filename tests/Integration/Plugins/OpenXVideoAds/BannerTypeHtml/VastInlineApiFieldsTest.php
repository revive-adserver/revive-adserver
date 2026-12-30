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
use OA_Dal;
use OA_Dll_Zone;
use OA_Dll_ZoneInfo;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

require_once MAX_PATH . '/lib/OA/Dll/Zone.php';

/**
 * Tests the inline video ads in the API
 */
#[Group('plg')]
#[RunTestsInSeparateProcesses]
class VastInlineApiFieldsTest extends VideoApiFieldsTestCase
{
    private const TYPE = 'bannerTypeHtml:vastInlineBannerTypeHtml:vastInlineHtml';

    public function testBanner(): void
    {
        $aNew = ['campaignId' => $this->campaignId, 'extBannerType' => self::TYPE];
        $this->assertRefused("Field 'vast_video_filename' in 'extFields' is required", $aNew);
        $this->assertRefused(
            "Field 'vast_net_connection_url' in 'extFields' is not valid: ",
            $aNew + ['extFields' => self::VIDEO + ['vast_video_delivery' => 'streaming']],
        );
        $this->assertRefused(
            "Field 'vast_video_duration' in 'extFields' is not valid: ",
            $aNew + ['extFields' => ['vast_video_duration' => '-1'] + self::VIDEO],
        );
        $this->assertRefused(
            "Field 'vast_companion_banner_id' in 'extFields' is not valid: ",
            $aNew + ['extFields' => self::VIDEO + ['vast_companion_banner_id' => DataGenerator::generateOne('banners', true)]],
        );

        // The size is the one of the inline zones, whatever is sent
        $id = $this->save($aNew + ['width' => 468, 'height' => 60, 'extFields' => self::VIDEO]);
        $aRow = OA_Dal::staticGetDO('banners', $id)->toArray();
        $this->assertEquals([-3, -3, 0], [$aRow['width'], $aRow['height'], $aRow['iframe_friendly']]);

        $aParameters = unserialize($aRow['parameters']);
        $this->assertSame('https://example.com/video.mp4', $aParameters['vast_video_outgoing_filename']);
        $aElement = $this->getElement($id);
        $this->assertEquals(
            ['singlerow', 'https://example.com/video.mp4', 30, 'progressive', 400],
            [$aElement['vast_element_type'], $aElement['vast_video_outgoing_filename'], $aElement['vast_video_duration'], $aElement['vast_video_delivery'], $aElement['vast_video_bitrate']],
        );

        $aRead = $this->read($id);
        $this->assertEquals([
            'vast_video_duration' => 30,
            'vast_video_delivery' => 'progressive',
            'vast_video_bitrate' => 400,
            'vast_video_width' => 640,
            'vast_video_height' => 480,
        ] + self::VIDEO, $aRead);

        // Changing something else leaves the video and its size alone
        $this->save(['bannerId' => $id, 'bannerName' => 'Renamed', 'width' => 468, 'height' => 60]);
        $doBanners = OA_Dal::staticGetDO('banners', $id);
        $this->assertEquals(['Renamed', -3, -3, $aRow['parameters']], [$doBanners->description, $doBanners->width, $doBanners->height, $doBanners->parameters]);

        // Change to a streamed video, with a companion, keeping the rest
        $companionId = $this->save(['campaignId' => $this->campaignId]);
        $aStreaming = [
            'vast_video_filename' => 'video',
            'vast_video_delivery' => 'streaming',
            'vast_net_connection_url' => 'rtmp://example.com/',
            'vast_companion_banner_id' => $companionId,
        ];
        $this->save(['bannerId' => $id, 'extFields' => $aStreaming]);
        $this->assertEquals($aStreaming + $aRead, $this->read($id));
        $aElement = $this->getElement($id);
        $this->assertEquals(['rtmp://example.com/mp4:video', $companionId, 30], [$aElement['vast_video_outgoing_filename'], $aElement['vast_companion_banner_id'], $aElement['vast_video_duration']]);

        // What was read can be sent back, even when the companion is gone
        OA_Dal::staticGetDO('banners', $companionId)->delete();
        $this->save(['bannerId' => $id, 'extFields' => $this->read($id)]);
        $this->save(['bannerId' => $id, 'extFields' => ['vast_companion_banner_id' => '']]);
        $this->assertArrayNotHasKey('vast_companion_banner_id', $this->read($id));
        $this->assertEquals(0, $this->getElement($id)['vast_companion_banner_id']);
    }

    public function testTypes(): void
    {
        $aTypes = null;
        $this->assertTrue($this->dllBanner->getBannerTypes($aTypes));
        $aTypes = array_column($aTypes, null, 'extBannerType');
        $this->assertSame('html', $aTypes[self::TYPE]['storageType']);
        $this->assertSame('vast_video_filename', $aTypes[self::TYPE]['extFields'][0]['name']);
    }

    public function testZones(): void
    {
        $GLOBALS['_MAX']['CONF']['allowedBanners']['video'] = '1';
        $dllZone = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);
        $dllZone->method('checkPermissions')->willReturn(true);

        $aExpected = ['zoneTypes:vastInlineBannerTypeHtml:inline' => [6, -3], 'zoneTypes:vastOverlayBannerTypeHtml:overlay' => [7, -2]];
        foreach ($aExpected as $extZoneType => [$delivery, $size]) {
            $oZone = new OA_Dll_ZoneInfo();
            $oZone->publisherId = (int) DataGenerator::generateOne('affiliates', true);
            $oZone->extZoneType = $extZoneType;
            $this->assertTrue($dllZone->modify($oZone), (string) $dllZone->getLastError());
            $doZones = OA_Dal::staticGetDO('zones', $oZone->zoneId);
            $this->assertEquals([$delivery, $size, $size], [$doZones->delivery, $doZones->width, $doZones->height]);
        }
    }
}
