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
require_once dirname(__DIR__, 6) . '/openXVideoAds/plugins/bannerTypeHtml/vastInlineBannerTypeHtml/commonDelivery.php';
require_once dirname(__DIR__, 4) . '/apVideo/lib/Dal/Delivery.php';
require_once dirname(__DIR__, 2) . '/Network.delivery.php';
require_once MAX_PATH . '/lib/max/Dal/Delivery.php';

MAX_Dal_Delivery_Include();

class Plugins_TestOfApVideoNetworkVastXml extends UnitTestCase
{
    public function testVastUrlCannotInjectTrackingEvents()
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
        $this->assertEqual($xpath->query('//VASTAdTagURL')->length, 1);
        $this->assertEqual($xpath->query('//TrackingEvents')->length, 1);
        $this->assertEqual($xpath->query('//TrackingEvents/Tracking')->length, 12);
        $this->assertEqual($xpath->query('//VASTAdTagURL/URL')->item(0)->textContent, $vastUrl);
    }
}
