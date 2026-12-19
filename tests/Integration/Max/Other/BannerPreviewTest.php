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

namespace RV\Tests\Integration\Max\Other;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use DataGenerator;
use DOMElement;
use DOMDocument;
use OA_Dal;
use MAX;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
#[Group('mol')]
class BannerPreviewTest extends TestCase
{
    private $savedSession;

    protected function setUp(): void
    {
        $this->savedSession = $GLOBALS['session'] ?? null;
        Language_Loader::load('default');
    }

    protected function tearDown(): void
    {
        $GLOBALS['session'] = $this->savedSession;
        DataGenerator::cleanUp();
    }

    private function getFrame(string $html): DOMElement
    {
        $document = new DOMDocument();
        $document->loadHTML($html);
        $this->assertEquals(1, $document->getElementsByTagName('iframe')->length);
        $this->assertEquals(0, $document->getElementsByTagName('script')->length);

        return $document->getElementsByTagName('iframe')->item(0);
    }

    private function loginAs(string $accountType): void
    {
        $GLOBALS['session']['user'] = (object) ['aAccount' => ['account_type' => $accountType]];
    }

    public function testCreativeIsOnlyLoadedInsideSandbox(): void
    {
        $banner = OA_Dal::factoryDO('banners');
        $banner->description = "Preview '\"><script>parent.compromised = true</script>";
        $banner->storagetype = 'html';
        $banner->htmlcache = '<script>parent.compromised = true</script>';
        $banner->width = 468;
        $banner->height = 60;
        $bannerId = DataGenerator::generateOne($banner, true);

        $frame = $this->getFrame(MAX_bannerPreview($bannerId));
        $this->assertSame('allow-scripts allow-popups allow-popups-to-escape-sandbox', $frame->getAttribute('sandbox'));
        $this->assertSame('no-referrer', $frame->getAttribute('referrerpolicy'));
        $this->assertSame('lazy', $frame->getAttribute('loading'));
        $this->assertEquals($frame->getAttribute('src'), MAX::constructURL(MAX_URL_ADMIN, 'banner-preview.php?bannerid=' . $bannerId));
        $this->assertSame($frame->getAttribute('title'), $banner->description);
        $this->assertSame('468', $frame->getAttribute('width'));
        $this->assertSame('60', $frame->getAttribute('height'));
        $this->assertFalse($frame->hasAttribute('data-revive-preview-autosize'));
    }

    public function testFrameUsesAbsoluteAdminUrl(): void
    {
        $bannerId = DataGenerator::generateOne('banners', true);

        // Plugin pages live below www/admin/plugins/, so a relative URL would not resolve
        $src = $this->getFrame(MAX_bannerPreview($bannerId))->getAttribute('src');
        $this->assertMatchesRegularExpression('#^https?://#', $src);
        $this->assertMatchesRegularExpression('#/banner-preview\.php\?bannerid=' . $bannerId . '$#', $src);
    }

    public function testUnspecifiedDimensionsUsePreviewDefaultsAndAutosize(): void
    {
        foreach (['html' => 250, 'txt' => 100] as $type => $expectedHeight) {
            $banner = OA_Dal::factoryDO('banners');
            $banner->storagetype = $type;
            $banner->width = -1;
            $banner->height = -1;
            $bannerId = DataGenerator::generateOne($banner, true);

            $frame = $this->getFrame(MAX_bannerPreview($bannerId));
            $this->assertSame('300', $frame->getAttribute('width'));
            $this->assertSame($frame->getAttribute('height'), (string) $expectedHeight);
            $this->assertSame('1', $frame->getAttribute('data-revive-preview-autosize'));
        }
    }

    public function testPreviewSize(): void
    {
        $this->assertEquals([728, 90, false], MAX_bannerPreviewSize(['type' => 'html', 'width' => 728, 'height' => 90]));
        $this->assertEquals([300, 250, true], MAX_bannerPreviewSize(['type' => 'html', 'width' => -1, 'height' => -1]));
        $this->assertEquals([300, 100, true], MAX_bannerPreviewSize(['storagetype' => 'txt', 'width' => 0, 'height' => 0]));
        $this->assertEquals([728, 250, true], MAX_bannerPreviewSize(['type' => 'html', 'width' => 728, 'height' => -1]));
    }

    public function testPreviewWindowSize(): void
    {
        $this->assertEquals([532, 124], MAX_bannerPreviewWindowSize(['type' => 'html', 'width' => 468, 'height' => 60]));
        $this->assertEquals([532, 150], MAX_bannerPreviewWindowSize(['type' => 'web', 'width' => 468, 'height' => 60, 'bannertext' => 'Below']));
        // Unspecified size, e.g. VAST video banners: no more tiny 61x61 windows
        $this->assertEquals([364, 314], MAX_bannerPreviewWindowSize(['type' => 'html', 'width' => -3, 'height' => -3]));
        $this->assertEquals([364, 164], MAX_bannerPreviewWindowSize(['storagetype' => 'txt', 'width' => 0, 'height' => 0]));
    }

    public function testPreloadedBannerRowIsUsed(): void
    {
        // DataObject format, as used by campaign-banners.php; the banner doesn't exist in the database
        $aRow = [
            'bannerid' => 99999998,
            'campaignid' => 1,
            'description' => 'From the row',
            'alt' => '',
            'type' => 'html',
            'width' => 120,
            'height' => 600,
        ];

        $frame = $this->getFrame(MAX_bannerPreview($aRow['bannerid'], $aRow, false));
        $this->assertMatchesRegularExpression('#bannerid=99999998$#', $frame->getAttribute('src'));
        $this->assertSame('From the row', $frame->getAttribute('title'));
        $this->assertSame('120', $frame->getAttribute('width'));
        $this->assertSame('600', $frame->getAttribute('height'));
    }

    public function testTitleFallsBackToAltAndUntitled(): void
    {
        $aRow = ['ad_id' => 1, 'name' => '', 'alt' => 'Alt text', 'type' => 'html', 'width' => 1, 'height' => 1];
        $this->assertSame('Alt text', $this->getFrame(MAX_bannerPreview(1, $aRow, false))->getAttribute('title'));

        $aRow['alt'] = '';
        $this->assertEquals($GLOBALS['strUntitled'], $this->getFrame(MAX_bannerPreview(1, $aRow, false))->getAttribute('title'));
    }

    public function testAnonymousCampaignHidesBannerName(): void
    {
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->anonymous = 't';
        $campaignId = DataGenerator::generateOne($doCampaigns, true);

        $banner = OA_Dal::factoryDO('banners');
        $banner->campaignid = $campaignId;
        $banner->description = 'Secret banner name';
        $bannerId = DataGenerator::generateOne($banner);

        $this->loginAs(OA_ACCOUNT_ADVERTISER);
        // Campaign looked up by the preview, and passed in by the caller
        foreach ([null, true] as $anonymous) {
            $html = MAX_bannerPreview($bannerId, null, $anonymous);
            $this->assertDoesNotMatchRegularExpression('/Secret banner name/', $html);
            $this->assertSame($GLOBALS['strHiddenAd'] . ' ' . $bannerId, $this->getFrame($html)->getAttribute('title'));
        }

        $this->loginAs(OA_ACCOUNT_MANAGER);
        $this->assertSame('Secret banner name', $this->getFrame(MAX_bannerPreview($bannerId))->getAttribute('title'));
    }

    public function testPreviewLink(): void
    {
        $aRow = ['ad_id' => 42, 'name' => 'x', 'type' => 'html', 'width' => -3, 'height' => -3];
        $document = new DOMDocument();
        $document->loadHTML(MAX_bannerPreviewLink(42, $aRow));
        $this->assertEquals(0, $document->getElementsByTagName('iframe')->length);
        $link = $document->getElementsByTagName('a')->item(0);
        $this->assertSame('banner-htmlpreview.php?bannerid=42', $link->getAttribute('href'));
        $this->assertEquals($GLOBALS['strShowBanner'], $link->textContent);
        $this->assertSame('width=364,height=314', $link->getAttribute('data-rv-popup'));
    }

    public function testMissingBannerHasNoPreview(): void
    {
        $this->assertEquals('', MAX_bannerPreview(99999999));
        $this->assertEquals('', MAX_bannerPreviewLink(99999999));
    }
}
