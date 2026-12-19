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
 * A class for testing the Plugins_DeliveryLimitations_Geo_ConnectionType class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsGeoConnectionTypeTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Geo/ConnectionType.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function testCheckGeoConnectionType(): void
    {
        // =~ and !~ - Single country
        $this->assertTrue((bool) MAX_checkGeo_ConnectionType('dialup', '=~', ['connection_type' => 'dialup']));
        $this->assertTrue((bool) MAX_checkGeo_ConnectionType('dialup', '!~', ['connection_type' => 'cabledsl']));

        // =~ and !~ - Multiple country
        $this->assertTrue((bool) MAX_checkGeo_ConnectionType('cabledsl,corporate', '=~', ['connection_type' => 'cabledsl']));
        $this->assertTrue((bool) MAX_checkGeo_ConnectionType('cabledsl,corporate', '=~', ['connection_type' => 'corporate']));
        $this->assertTrue((bool) MAX_checkGeo_ConnectionType('cabledsl,corporate', '!~', ['connection_type' => 'unknown']));
        $this->assertFalse((bool) MAX_checkGeo_ConnectionType('cabledsl,corporate', '!~', ['connection_type' => 'cabledsl']));
    }
}
