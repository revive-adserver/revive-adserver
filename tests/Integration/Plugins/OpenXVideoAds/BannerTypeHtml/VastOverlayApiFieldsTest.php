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
 * Tests the overlay video ads in the API
 */
#[Group('plg')]
#[RunTestsInSeparateProcesses]
class VastOverlayApiFieldsTest extends VideoApiFieldsTestCase
{
    private const TYPE = 'bannerTypeHtml:vastOverlayBannerTypeHtml:vastOverlayHtml';

    private const GIF = "GIF89a\001\0\001\0\200\0\0\377\377\377\0\0\0!\371\004\0\0\0\0\0,\0\0\0\0\001\0\001\0\0\002\002D\001\0;";

    private const URL = 'https://example.com/';

    private const TO_PAGE = ['vast_overlay_action' => 'click_to_page'];

    private const TO_VIDEO = ['vast_overlay_action' => 'click_to_video'];

    private const TEXT = ['vast_overlay_format' => 'text_overlay', 'vast_overlay_text_title' => 'Title'];

    public function testImage(): void
    {
        $aNew = ['campaignId' => $this->campaignId, 'extBannerType' => self::TYPE, 'url' => self::URL];
        $aImage = ['vast_overlay_format' => 'image_overlay'] + self::TO_PAGE;
        $this->assertRefused("Field 'vast_overlay_format' in 'extFields' is required", $aNew);
        $this->assertRefused("Field 'image_overlay_upload' in 'extFields' is not valid: ", $aNew + ['extFields' => $aImage]);
        $this->assertRefused("Field 'image_overlay_upload' in 'extFields' is not valid: ", $aNew + ['extFields' => $aImage + $this->getImage('foo')]);
        $this->assertRefused("Field 'image_overlay_upload' in 'extFields' is not valid: ", $aNew + ['extFields' => self::TEXT + self::TO_PAGE + $this->getImage(self::GIF)]);

        $id = $this->save($aNew + ['width' => 468, 'height' => 60, 'extFields' => $aImage + $this->getImage(self::GIF)]);
        $doBanners = OA_Dal::staticGetDO('banners', $id);
        $this->assertEquals([-2, -2, 0, self::URL], [$doBanners->width, $doBanners->height, $doBanners->iframe_friendly, $doBanners->url]);
        $this->assertNotEmpty($doBanners->filename);
        $this->assertImage($id);

        // The image is kept, whether or not it's sent back
        $aRead = $this->read($id);
        $this->assertSame(['filename' => $doBanners->filename], $aRead['image_overlay_upload']);
        $this->save(['bannerId' => $id, 'extFields' => $aRead]);
        $this->save(['bannerId' => $id, 'extFields' => ['vast_thirdparty_impression' => self::URL]]);
        $this->assertEquals(['vast_thirdparty_impression' => self::URL] + $aRead, $this->read($id));
        $this->assertSame($doBanners->filename, OA_Dal::staticGetDO('banners', $id)->filename);
        $this->assertImage($id);
    }

    public function testTextAndHtml(): void
    {
        $aNew = ['campaignId' => $this->campaignId, 'extBannerType' => self::TYPE, 'url' => self::URL];
        $this->assertRefused("Field 'vast_overlay_text_title' in 'extFields' is not valid: ", $aNew + ['extFields' => ['vast_overlay_text_title' => ''] + self::TEXT + self::TO_PAGE]);
        $id = $this->save($aNew + ['extFields' => self::TEXT + self::TO_PAGE]);
        $this->assertEquals(['text_overlay', 'Title'], [$this->getElement($id)['vast_overlay_format'], $this->getElement($id)['vast_overlay_text_title']]);
        $this->assertArrayNotHasKey('image_overlay_upload', $this->read($id));

        $aHtml = ['vast_overlay_format' => 'html_overlay'];
        $this->assertRefused("Field 'vast_overlay_format' in 'extFields' is not valid: ", ['bannerId' => $id, 'extFields' => $aHtml]);
        $this->save(['bannerId' => $id, 'htmlTemplate' => '<b>foo</b>', 'extFields' => $aHtml]);
        $this->assertSame('<b>foo</b>', OA_Dal::staticGetDO('banners', $id)->htmltemplate);
        $this->assertSame('html_overlay', $this->read($id)['vast_overlay_format']);
    }

    public function testActions(): void
    {
        $aNew = ['campaignId' => $this->campaignId, 'extBannerType' => self::TYPE];
        $this->assertRefused("Field 'vast_overlay_action' in 'extFields' is not valid: ", $aNew + ['extFields' => self::TEXT + self::TO_PAGE]);
        $this->assertRefused("Field 'vast_video_filename' in 'extFields' is not valid: ", $aNew + ['extFields' => self::TEXT + self::TO_VIDEO]);
        $this->assertRefused("Field 'vast_net_connection_url' in 'extFields' is not valid: ", $aNew + ['extFields' => self::TEXT + self::TO_VIDEO + self::VIDEO + ['vast_video_delivery' => 'streaming']]);

        $id = $this->save($aNew + ['extFields' => self::TEXT + self::TO_VIDEO + self::VIDEO]);
        $this->assertEquals(self::VIDEO['vast_video_filename'], $this->getElement($id)['vast_video_outgoing_filename']);

        // Opening a page drops the video
        $this->save(['bannerId' => $id, 'url' => self::URL, 'extFields' => self::TO_PAGE]);
        $aRead = $this->read($id);
        $this->assertSame('click_to_page', $aRead['vast_overlay_action']);
        $this->assertArrayNotHasKey('vast_video_filename', $aRead);
        $this->assertEmpty($this->getElement($id)['vast_video_outgoing_filename']);

        // And the other way round
        $this->save(['bannerId' => $id, 'extFields' => self::TO_VIDEO + self::VIDEO]);
        $this->assertSame('', (string) OA_Dal::staticGetDO('banners', $id)->url);
        $this->assertSame('click_to_video', $this->read($id)['vast_overlay_action']);
    }

    public function testFormats(): void
    {
        $GLOBALS['_MAX']['CONF']['vastOverlayBannerTypeHtml']['isVastOverlayAsTextEnabled'] = '0';
        $aTypes = null;
        $this->assertTrue($this->dllBanner->getBannerTypes($aTypes));
        $aFields = array_column(array_column($aTypes, null, 'extBannerType')[self::TYPE]['extFields'], null, 'name');
        $this->assertSame(['image_overlay', 'html_overlay'], $aFields['vast_overlay_format']['options']);
        $this->assertFalse($aFields['vast_video_filename']['required']);
        $this->assertRefused("Field 'vast_overlay_format' in 'extFields' must be one of the enum: image_overlay, html_overlay", ['campaignId' => $this->campaignId, 'extBannerType' => self::TYPE, 'extFields' => self::TEXT]);
    }

    private function getImage(string $content): array
    {
        return ['image_overlay_upload' => ['filename' => 'overlay.gif', 'content' => $content]];
    }

    private function assertImage(int $id): void
    {
        $aStored = unserialize(OA_Dal::staticGetDO('banners', $id)->parameters);
        foreach ([$aStored, $this->getElement($id)] as $aFields) {
            $this->assertEquals(['gif', 1, 1], [$aFields['vast_creative_type'], $aFields['vast_overlay_width'], $aFields['vast_overlay_height']]);
        }
    }
}
