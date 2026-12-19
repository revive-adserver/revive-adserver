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
// Use relative path so tests can run from either plugins or plugins_repo
/**
 * A class for testing the Plugins_DeliveryLimitations_Site_Hostnamelist class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsSiteHostnamelistTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Site/Hostnamelist.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    /**
     * Tests the delivery part of this plugin.
     *
     * The test works only if the testing machine has a proper setup!
     */
    public function test_checkSite_Hostnamelist(): void
    {
        $limitation = serialize(['foo.com' => true]);

        $loc = 'gibberish';
        $this->assertFalse((bool) MAX_checkSite_Hostnamelist($limitation, '=~', ['loc' => $loc]));
        $this->assertFalse((bool) MAX_checkSite_Hostnamelist($limitation, '!~', ['loc' => $loc]));

        $loc = 'https://foo.com/';
        $this->assertTrue((bool) MAX_checkSite_Hostnamelist($limitation, '=~', ['loc' => $loc]));
        $this->assertFalse((bool) MAX_checkSite_Hostnamelist($limitation, '!~', ['loc' => $loc]));

        $limitation = serialize(['example.co.uk' => true]);

        $loc = 'https://www.example.co.uk/';
        $this->assertFalse((bool) MAX_checkSite_Hostnamelist($limitation, '=~', ['loc' => $loc]));

        $loc = 'https://example.co.uk/';
        $this->assertTrue((bool) MAX_checkSite_Hostnamelist($limitation, '=~', ['loc' => $loc]));
    }
}
