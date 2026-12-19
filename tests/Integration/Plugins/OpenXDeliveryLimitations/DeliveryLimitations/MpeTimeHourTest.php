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

namespace RV\Tests\Integration\Plugins\OpenXDeliveryLimitations\DeliveryLimitations;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use TestEnv;
use OA_Maintenance_Priority_DeliveryLimitation_Factory;
use Date;
use PEAR;
use PEAR_Error;

require_once MAX_PATH . '/lib/OA/Maintenance/Priority/DeliveryLimitation.php';
require_once MAX_PATH . '/lib/pear/Date.php';
/**
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('plg')]
class MpeTimeHourTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    protected function setUp(): void
    {
        // Install the openXDeliveryLog plugin
        TestEnv::uninstallPluginPackage('openXDeliveryLimitations', false);
        TestEnv::installPluginPackage('openXDeliveryLimitations', false);
    }

    protected function tearDown(): void
    {
        // Uninstall the openXDeliveryLog plugin
        TestEnv::uninstallPluginPackage('openXDeliveryLimitations', false);
    }

    /**
     * A method to test the deliveryBlocked() method.
     */
    public function testDeliveryBlocked(): void
    {
        OA_setTimeZoneUTC();

        $aDeliveryLimitation = [
            'ad_id' => 1,
            'logical' => 'and',
            'type' => 'deliveryLimitations:Time:Hour',
            'comparison' => '=~',
            'data' => '1,5,7,20',
            'executionorder' => 1,
        ];
        $oLimitationHour = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);

        // Test error with non-UTC date
        $oDate = new Date('2006-02-07 23:15:45');
        $oDate->convertTZbyID('Europe/Rome');

        PEAR::pushErrorHandling(null);
        $this->assertTrue($oLimitationHour->deliveryBlocked($oDate) instanceof PEAR_Error);
        PEAR::popErrorHandling();

        $oDate = new Date('2006-02-07 23:15:45');
        for ($i = 0; $i < 24; $i++) {
            $oDate->addSeconds(SECONDS_PER_HOUR);
            if (in_array($i, [1, 5, 7, 20])) {
                $this->assertFalse((bool) $oLimitationHour->deliveryBlocked($oDate));
            } else {
                $this->assertTrue((bool) $oLimitationHour->deliveryBlocked($oDate));
            }
        }

        // Test timezone
        $aDeliveryLimitation = [
            'ad_id' => 1,
            'logical' => 'and',
            'type' => 'deliveryLimitations:Time:Hour',
            'comparison' => '=~',
            'data' => '1,5,7,20@Europe/Rome',
            'executionorder' => 1,
        ];
        $oLimitationHour = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);
        $oDate = new Date('2006-02-07 23:15:45');
        for ($i = 0; $i < 24; $i++) {
            $oDate->addSeconds(SECONDS_PER_HOUR);
            if (in_array($i, [0, 4, 6, 19])) {
                $this->assertFalse((bool) $oLimitationHour->deliveryBlocked($oDate));
            } else {
                $this->assertTrue((bool) $oLimitationHour->deliveryBlocked($oDate));
            }
        }

        OA_setTimeZoneLocal();
    }
}
