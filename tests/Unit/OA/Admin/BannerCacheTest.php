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

namespace RV\Tests\Unit\OA\Admin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

include_once MAX_PATH . '/www/admin/lib-banner.inc.php';
/**
 * A class for testing the rebuild banner cache code
 *
 * @package    OpenXAdmin
 * @subpackage TestSuite
 */
#[Group('admin')]
class BannerCacheTest extends TestCase
{
    public $aBanners;

    public function test_getBannerCache(): void
    {
        $this->aBanners[] = $this->_getBanner1();
        $this->aBanners[] = $this->_getBanner2();
        $this->aBanners[] = $this->_getBanner3();
        $this->aBanners[] = $this->_getBanner4();
        $this->aBanners[] = $this->_getBanner5();
        foreach ($this->aBanners as $k => $aBanner) {
            $expected = $aBanner['expected'];
            $result = phpAds_getBannerCache($aBanner);
            $this->assertEquals($expected, $result);
        }
    }

    public function _getBanner1()
    {
        $aBanner = ['bannerid' => 1, 'active' => 't', 'contenttype' => 'png', 'storagetype' => 'sql', 'filename' => 'openads_468x60.png', 'imageurl' => '', 'htmltemplate' => '[targeturl]<a href=\'{targeturl}\' target=\'{target}\'[status] onMouseOver="self.status=\'{status}\'; return true;" onMouseOut="self.status=\'\';return true;"[/status]>[/targeturl]<img src=\'{imageurl}\' width=\'{width}\' height=\'{height}\' alt=\'{alt}\' title=\'{alt}\' border=\'0\'[nourl][status] onMouseOver="self.status=\'{status}\'; return true;" onMouseOut="self.status=\'\';return true;"[/status][/nourl]>[targeturl]</a>[/targeturl][bannertext]<br>[targeturl]<a href=\'{targeturl}\' target=\'{target}\'[status] onMouseOver="self.status=\'{status}\'; return true;" onMouseOut="self.status=\'\';return true;"[/status]>[/targeturl]{bannertext}[targeturl]</a>[/targeturl][/bannertext]', 'htmlcache' => '', 'target' => '_blank', 'url' => 'http://www.openx.org/', 'adserver' => ''];

        return $aBanner + ['expected' => $aBanner['htmltemplate']];
    }

    public function _getBanner2()
    {
        return ['bannerid' => 2, 'active' => 't', 'contenttype' => 'html', 'storagetype' => 'html', 'filename' => '', 'imageurl' => '', 'htmltemplate' => '<a href=\'http://www.openx.org/download.html\' target=\'_blank\'>Download Openads</a>', 'htmlcache' => '', 'target' => '_new', 'url' => 'http://www.openx.org', 'adserver' => '', 'expected' => "<a href='{clickurl_html}" . urlencode('http://www.openx.org/download.html') . "' target='{target}'>Download Openads</a>"];
    }

    public function _getBanner3()
    {
        $aBanner = ['bannerid' => 3, 'active' => 't', 'contenttype' => 'txt', 'storagetype' => 'txt', 'filename' => '', 'imageurl' => '', 'htmltemplate' => '[targeturl]<a href=\'{targeturl}\' target=\'{target}\'[status] onMouseOver="self.status=\'{status}\'; return true;" onMouseOut="self.status=\'\';return true;"[/status]>[/targeturl]{bannertext}[targeturl]</a>[/targeturl]', 'htmlcache' => '', 'target' => '_blank', 'url' => 'http://www.openx.org/download.html', 'adserver' => ''];

        return $aBanner + ['expected' => $aBanner['htmltemplate']];
    }

    public function _getBanner4()
    {
        $aBanner = ['bannerid' => 6, 'active' => 't', 'contenttype' => 'gif', 'storagetype' => 'url', 'filename' => '', 'imageurl' => 'http://i.m3.net/m3_test_468x60.gif', 'htmltemplate' => '[targeturl]<a href=\'{targeturl}\' target=\'{target}\'[status] onMouseOver="self.status=\'{status}\'; return true;" onMouseOut="self.status=\'\';return true;"[/status]>[/targeturl]<img src=\'{imageurl}\' width=\'{width}\' height=\'{height}\' alt=\'{alt}\' title=\'{alt}\' border=\'0\'[nourl][status] onMouseOver="self.status=\'{status}\'; return true;" onMouseOut="self.status=\'\';return true;"[/status][/nourl]>[targeturl]</a>[/targeturl][bannertext]<br>[targeturl]<a href=\'{targeturl}\' target=\'{target}\'[status] onMouseOver="self.status=\'{status}\'; return true;" onMouseOut="self.status=\'\';return true;"[/status]>[/targeturl]{bannertext}[targeturl]</a>[/targeturl][/bannertext]', 'htmlcache' => '', 'target' => '_blank', 'url' => 'http://www.m3.net', 'adserver' => ''];

        return $aBanner + ['expected' => $aBanner['htmltemplate']];
    }

    public function _getBanner5()
    {
        return ['bannerid' => 7, 'active' => 't', 'contenttype' => 'html', 'storagetype' => 'html', 'filename' => '', 'imageurl' => '', 'htmltemplate' => '<a href="" target="">Click Here</a>', 'htmlcache' => '', 'target' => '_blank', 'url' => 'http://www.openx.org/', 'adserver' => 'fake', 'expected' => "<a href=\"\" target=\"\">Click Here</a>"];
    }
}
