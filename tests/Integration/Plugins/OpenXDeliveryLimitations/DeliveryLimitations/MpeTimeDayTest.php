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
class MpeTimeDayTest extends TestCase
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
            'type' => 'deliveryLimitations:Time:Day',
            'comparison' => '=~',
            'data' => '1,5,4,6',
            'executionorder' => 1,
        ];
        $oLimitationDay = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);

        // Test error with non-UTC date
        $oDate = new Date('2006-02-07 23:15:45');
        $oDate->convertTZbyID('Europe/Rome');

        PEAR::pushErrorHandling(null);
        $this->assertTrue($oLimitationDay->deliveryBlocked($oDate) instanceof PEAR_Error);
        PEAR::popErrorHandling();

        $oDate = new Date('2006-02-05'); // Sunday
        $this->assertTrue((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-06'); // Monday
        $this->assertFalse((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-07'); // Tuesday
        $this->assertTrue((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-08'); // Wednesday
        $this->assertTrue((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-09'); // Thursday
        $this->assertFalse((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-10'); // Friday
        $this->assertFalse((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-11'); // Saturday
        $this->assertFalse((bool) $oLimitationDay->deliveryBlocked($oDate));

        // Test timezone
        $aDeliveryLimitation = [
            'ad_id' => 1,
            'logical' => 'and',
            'type' => 'deliveryLimitations:Time:Day',
            'comparison' => '=~',
            'data' => '1,5,4,6@America/New_York',
            'executionorder' => 1,
        ];
        $oLimitationDay = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);

        $oDate = new Date('2006-02-05'); // Sunday, but Saturday in GMT-5
        $this->assertFalse((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-06'); // Monday, but Sunday in GMT-5
        $this->assertTrue((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-07'); // Tuesday, but Monday in GMT-5
        $this->assertFalse((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-08'); // Wednesday, but Tuesday in GMT-5
        $this->assertTrue((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-09'); // Thursday, but Wednesday in GMT-5
        $this->assertTrue((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-10'); // Friday, but Friday in GMT-5
        $this->assertFalse((bool) $oLimitationDay->deliveryBlocked($oDate));
        $oDate = new Date('2006-02-11'); // Saturday, but Friday in GMT-5
        $this->assertFalse((bool) $oLimitationDay->deliveryBlocked($oDate));

        OA_setTimeZoneLocal();
    }
}
