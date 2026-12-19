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
 * A class for testing the Plugins_DeliveryLimitations_Geo_Organisation class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsGeoOrganisationTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Geo/Organisation.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function testCheckGeoOrganisation(): void
    {
        // == and !=
        $this->assertTrue((bool) MAX_checkGeo_Organisation('BT', '==', ['organization' => 'BT']));
        $this->assertFalse((bool) MAX_checkGeo_Organisation('BT', '!=', ['organization' => 'BT']));
        $this->assertFalse((bool) MAX_checkGeo_Organisation('BT', '==', ['organization' => 'TB']));
        $this->assertTrue((bool) MAX_checkGeo_Organisation('BT', '!=', ['organization' => 'TB']));

        // =~ and !~
        $this->assertTrue((bool) MAX_checkGeo_Organisation('BT', '=~', ['organization' => 'aaaBTbbb']));
        $this->assertFalse((bool) MAX_checkGeo_Organisation('BT', '!~', ['organization' => 'aaaBTbbb']));
        $this->assertFalse((bool) MAX_checkGeo_Organisation('BT', '=~', ['organization' => 'zzzTBxxx']));
        $this->assertTrue((bool) MAX_checkGeo_Organisation('BT', '!~', ['organization' => 'zzzTBxxx']));

        // =x and !x
        $this->assertTrue((bool) MAX_checkGeo_Organisation('5[0-9]2', '=x', ['organization' => '502']));
        $this->assertFalse((bool) MAX_checkGeo_Organisation('5[0-9]2', '!x', ['organization' => '502']));
        $this->assertFalse((bool) MAX_checkGeo_Organisation('5[1-9]2', '=x', ['organization' => '501']));
        $this->assertTrue((bool) MAX_checkGeo_Organisation('5[1-9]2', '!x', ['organization' => '501']));
    }
}
