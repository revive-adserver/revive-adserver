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
 * A class for testing the Plugins_DeliveryLimitations_Time_Day class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsTimeDayTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Time/Day.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function testCheckTimeDay(): void
    {
        OA_setTimeZoneUTC();

        // =~ and !~ - Single value
        $this->assertTrue((bool) MAX_checkTime_Day('3', '=~', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)])); // Wed
        $this->assertTrue((bool) MAX_checkTime_Day('3', '!~', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)])); // Thu

        // =~ and !~ - Multiple value
        $this->assertTrue((bool) MAX_checkTime_Day('1,3,4', '=~', ['timestamp' => mktime(0, 0, 0, 7, 6, 2009)])); // Mon
        $this->assertTrue((bool) MAX_checkTime_Day('1,3,4', '=~', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)])); // Thu
        $this->assertTrue((bool) MAX_checkTime_Day('1,3,4', '!~', ['timestamp' => mktime(0, 0, 0, 7, 3, 2009)])); // Fri
        $this->assertFalse((bool) MAX_checkTime_Day('1,3,4', '!~', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)])); // Wed

        // =~ and !~ - Single value with TZ
        $this->assertTrue((bool) MAX_checkTime_Day('2@America/New_York', '=~', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)])); // Wed
        $this->assertTrue((bool) MAX_checkTime_Day('2@America/New_York', '!~', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)])); // Thu

        // =~ and !~ - Multiple value with TZ
        $this->assertTrue((bool) MAX_checkTime_Day('0,2,3@America/New_York', '=~', ['timestamp' => mktime(0, 0, 0, 7, 6, 2009)])); // Mon
        $this->assertTrue((bool) MAX_checkTime_Day('0,2,3@America/New_York', '=~', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)])); // Thu
        $this->assertTrue((bool) MAX_checkTime_Day('0,2,3@America/New_York', '!~', ['timestamp' => mktime(0, 0, 0, 7, 3, 2009)])); // Fri
        $this->assertFalse((bool) MAX_checkTime_Day('0,2,3@America/New_York', '!~', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)])); // Wed

        OA_setTimeZoneLocal();
    }
}
