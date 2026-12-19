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

namespace RV\Tests\Unit\Plugins\OpenXDeliveryLimitations\DeliveryLimitations;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RV\Tests\TestCase;
use Language_Loader;

require_once MAX_PATH . '/lib/max/Plugin.php';
/**
 * A class for testing the Plugins_DeliveryLimitations_Site_Referingpage class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsSiteReferingpageTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Site/Referingpage.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function testCheckSiteReferingpage(): void
    {
        // == and !=
        $this->assertTrue((bool) MAX_checkSite_Referingpage('http://www.revive-adserver.com/', '==', ['referer' => 'http://www.revive-adserver.com/']));
        $this->assertFalse((bool) MAX_checkSite_Referingpage('http://www.revive-adserver.com/', '!=', ['referer' => 'http://www.revive-adserver.com/']));
        $this->assertFalse((bool) MAX_checkSite_Referingpage('http://www.revive-adserver.com/', '==', ['referer' => 'http://www.example.com/']));
        $this->assertTrue((bool) MAX_checkSite_Referingpage('http://www.revive-adserver.com/', '!=', ['referer' => 'http://www.example.com/']));

        // =~ and !~
        $this->assertTrue((bool) MAX_checkSite_Referingpage('revive-adserver.com', '=~', ['referer' => 'http://www.revive-adserver.com/']));
        $this->assertFalse((bool) MAX_checkSite_Referingpage('revive-adserver.com', '!~', ['referer' => 'http://www.revive-adserver.com/']));
        $this->assertFalse((bool) MAX_checkSite_Referingpage('revive-adserver.com', '=~', ['referer' => 'http://www.example.com/']));
        $this->assertTrue((bool) MAX_checkSite_Referingpage('revive-adserver.com', '!~', ['referer' => 'http://www.example.com/']));

        // =x and !x
        $this->assertTrue((bool) MAX_checkSite_Referingpage('.*(revive-adserver|example)\.(org|com).*', '=x', ['referer' => 'http://www.revive-adserver.com/']));
        $this->assertFalse((bool) MAX_checkSite_Referingpage('.*(revive-adserver|example)\.(org|com).*', '!x', ['referer' => 'http://www.revive-adserver.com/']));
        $this->assertFalse((bool) MAX_checkSite_Referingpage('.*(revive-adserver|example)\.(org|com).*', '=x', ['referer' => 'http://www.revive-adserver.net/']));
        $this->assertTrue((bool) MAX_checkSite_Referingpage('.*(revive-adserver|example)\.(org|com).*', '!x', ['referer' => 'http://www.revive-adserver.net/']));
    }
}
