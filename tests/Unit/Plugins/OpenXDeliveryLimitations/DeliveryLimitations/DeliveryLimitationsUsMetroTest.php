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
 * A class for testing the Plugins_DeliveryLimitations_Geo_UsMetro class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsUsMetroTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Geo/UsMetro.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function testCheckGeoDma(): void
    {
        // =~ and !~ - Single country
        $this->assertTrue((bool) MAX_checkGeo_UsMetro('662', '=~', ['metro_code' => '662']));
        $this->assertTrue((bool) MAX_checkGeo_UsMetro('662', '!~', ['metro_code' => '790']));

        // =~ and !~ - Multiple country
        $this->assertTrue((bool) MAX_checkGeo_UsMetro('662,790', '=~', ['metro_code' => '662']));
        $this->assertTrue((bool) MAX_checkGeo_UsMetro('662,790', '=~', ['metro_code' => '790']));
        $this->assertTrue((bool) MAX_checkGeo_UsMetro('662,790', '!~', ['metro_code' => '100']));
        $this->assertFalse((bool) MAX_checkGeo_UsMetro('662,790', '!~', ['metro_code' => '790']));
    }
}
