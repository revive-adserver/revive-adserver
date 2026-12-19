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
 * A class for testing the Plugins_DeliveryLimitations_Time_Date class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsTimeDateTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Time/Date.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function testEmptyDateLimitationsAlwaysAllowDelivery(): void
    {
        $timestamp = mktime(12, 0, 0, 7, 1, 2009);
        foreach (['', '00000000'] as $limitation) {
            foreach (['==', '!=', '<=', '>=', '<', '>'] as $operator) {
                $this->assertTrue((bool) MAX_checkTime_Date($limitation, $operator, ['timestamp' => $timestamp]));
            }
        }
    }

    public function testCheckTimeDay(): void
    {
        OA_setTimeZoneUTC();

        // All operators, active
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '==', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '!=', ['timestamp' => mktime(0, 0, 0, 6, 30, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '!=', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '<', ['timestamp' => mktime(0, 0, 0, 6, 30, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '>', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '<=', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '<=', ['timestamp' => mktime(0, 0, 0, 6, 30, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '>=', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701', '>=', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));

        // All operators, inactive
        $this->assertFalse((bool) MAX_checkTime_Date('20090701', '==', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701', '!=', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701', '<', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701', '>', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701', '<=', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701', '>=', ['timestamp' => mktime(0, 0, 0, 6, 30, 2009)]));

        // All operators, active with TZ
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '==', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '!=', ['timestamp' => mktime(0, 0, 0, 6, 30, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '!=', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '<', ['timestamp' => mktime(0, 0, 0, 6, 30, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '>', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '<=', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '<=', ['timestamp' => mktime(0, 0, 0, 6, 30, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '>=', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertTrue((bool) MAX_checkTime_Date('20090701@Europe/Rome', '>=', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));

        // All operators, inactive with TZ
        $this->assertFalse((bool) MAX_checkTime_Date('20090701@Europe/Rome', '==', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701@Europe/Rome', '!=', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701@Europe/Rome', '<', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701@Europe/Rome', '>', ['timestamp' => mktime(0, 0, 0, 7, 1, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701@Europe/Rome', '<=', ['timestamp' => mktime(0, 0, 0, 7, 2, 2009)]));
        $this->assertFalse((bool) MAX_checkTime_Date('20090701@Europe/Rome', '>=', ['timestamp' => mktime(0, 0, 0, 6, 30, 2009)]));

        OA_setTimeZoneLocal();
    }
}
