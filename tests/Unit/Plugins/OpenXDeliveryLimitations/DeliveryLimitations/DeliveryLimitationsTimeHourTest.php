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
 * A class for testing the Plugins_DeliveryLimitations_Time_Hour class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsTimeHourTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Time/Hour.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function testCheckTimeHour(): void
    {
        OA_setTimeZoneUTC();

        // =~ and !~ - Single value
        $this->assertTrue((bool) MAX_checkTime_Hour('3', '=~', ['timestamp' => mktime(3, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Hour('3', '!~', ['timestamp' => mktime(4, 0, 0, 7, 1, 2009)]));

        // =~ and !~ - Multiple value
        $this->assertTrue((bool) MAX_checkTime_Hour('1,3,4', '=~', ['timestamp' => mktime(1, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Hour('1,3,4', '=~', ['timestamp' => mktime(4, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Hour('1,3,4', '!~', ['timestamp' => mktime(5, 0, 0, 7, 1, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Hour('1,3,4', '!~', ['timestamp' => mktime(3, 0, 0, 7, 1, 2009)]));

        // =~ and !~ - Single value with TZ
        $this->assertTrue((bool) MAX_checkTime_Hour('5@Europe/Rome', '=~', ['timestamp' => mktime(3, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Hour('5@Europe/Rome', '!~', ['timestamp' => mktime(4, 0, 0, 7, 1, 2009)]));

        // =~ and !~ - Multiple value with TZ
        $this->assertTrue((bool) MAX_checkTime_Hour('3,5,6@Europe/Rome', '=~', ['timestamp' => mktime(1, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Hour('3,5,6@Europe/Rome', '=~', ['timestamp' => mktime(4, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Hour('3,5,6@Europe/Rome', '!~', ['timestamp' => mktime(5, 0, 0, 7, 1, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Hour('3,5,6@Europe/Rome', '!~', ['timestamp' => mktime(3, 0, 0, 7, 1, 2009)]));

        OA_setTimeZoneLocal();
    }
}
