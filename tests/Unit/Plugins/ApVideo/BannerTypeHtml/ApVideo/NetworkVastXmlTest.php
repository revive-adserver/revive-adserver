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
// Load the dependencies from plugins_repo, as the plugins might not be installed

namespace RV\Tests\Unit\Plugins\ApVideo\BannerTypeHtml\ApVideo;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use DOMDocument;
use DOMXPath;

require_once MAX_PATH . '/plugins_repo/openXVideoAds/plugins/bannerTypeHtml/vastInlineBannerTypeHtml/commonDelivery.php';
require_once MAX_PATH . '/plugins_repo/apVideo/plugins/apVideo/lib/Dal/Delivery.php';
require_once MAX_PATH . '/plugins_repo/apVideo/plugins/bannerTypeHtml/apVideo/Network.delivery.php';
require_once MAX_PATH . '/lib/max/Dal/Delivery.php';
MAX_Dal_Delivery_Include();
#[Group('plg')]
class NetworkVastXmlTest extends TestCase
{
    public function testVastUrlCannotInjectTrackingEvents(): void
    {
        $GLOBALS['format'] = 'vast';

        $vastUrl = 'http://adnetwork.example/vast.xml]]></URL></VASTAdTagURL><TrackingEvents><Tracking event="start"><![CDATA[http://attacker.example/t]]></Tracking></TrackingEvents><VASTAdTagURL><URL><![CDATA[http://adnetwork.example/vast.xml';

        $aBanner = [
            'ad_id' => 0,
            'bannerid' => 1,
            'placement_id' => 1,
            'bannertext' => $vastUrl,
        ];

        $document = new DOMDocument();
        $this->assertTrue($document->loadXML(Plugin_bannerTypeHtml_apVideo_Network_Delivery_adRender($aBanner, 1)));

        $xpath = new DOMXPath($document);
        $this->assertEquals(1, $xpath->query('//VASTAdTagURL')->length);
        $this->assertEquals(1, $xpath->query('//TrackingEvents')->length);
        $this->assertEquals(12, $xpath->query('//TrackingEvents/Tracking')->length);
        $this->assertEquals($xpath->query('//VASTAdTagURL/URL')->item(0)->textContent, $vastUrl);
    }
}
