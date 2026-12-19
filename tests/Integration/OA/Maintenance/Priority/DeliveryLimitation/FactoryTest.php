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

namespace RV\Tests\Integration\OA\Maintenance\Priority\DeliveryLimitation;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use TestEnv;
use OA_Maintenance_Priority_DeliveryLimitation_Factory;
use OA_Maintenance_Priority_DeliveryLimitation_Common;
use OA_Maintenance_Priority_DeliveryLimitation_Empty;

require_once MAX_PATH . '/lib/OA/Maintenance/Priority/DeliveryLimitation/Factory.php';
require_once MAX_PATH . '/lib/pear/Date.php';
/**
 * A class for testing the Maintenance_Priority_DeliveryLimitation_Factory class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mpe')]
class FactoryTest extends TestCase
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
     * A method to test the factory method.
     *
     * Test 1: Test Date object creation
     * Test 2: Test Day object creation
     * Test 3: Test Empty object creation
     * Test 4: Test Hour object creation
     */
    public function testFactory(): void
    {
        // Test 1
        $aDeliveryLimitation = [
            'ad_id' => 3,
            'logical' => 'or',
            'type' => 'deliveryLimitations:Time:Date',
            'comparison' => '>',
            'data' => '20050505',
            'executionorder' => 1,
        ];
        $obj = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);
        $this->assertInstanceOf(OA_Maintenance_Priority_DeliveryLimitation_Common::class, $obj);

        // Test 2
        $aDeliveryLimitation = [
            'ad_id' => 3,
            'logical' => 'and',
            'type' => 'deliveryLimitations:Time:Day',
            'comparison' => '=~',
            'data' => '0,6',
            'executionorder' => 7,
        ];
        $obj = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);
        $this->assertInstanceOf(OA_Maintenance_Priority_DeliveryLimitation_Common::class, $obj);

        // Test 4
        $aDeliveryLimitation = [
            'ad_id' => 3,
            'logical' => 'and',
            'type' => 'deliveryLimitations:Time:Hour',
            'comparison' => '=~',
            'data' => '0,6,21',
            'executionorder' => 0,
        ];
        $obj = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);
        $this->assertInstanceOf(OA_Maintenance_Priority_DeliveryLimitation_Common::class, $obj);

        // Test 4
        $aDeliveryLimitation = [
            'ad_id' => 3,
            'logical' => 'and',
            'type' => 'deliveryLimitations:Client:IP',
            'comparison' => '=~',
            'data' => '192.168.0.1',
            'executionorder' => 0,
        ];
        $obj = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);
        $this->assertInstanceOf(OA_Maintenance_Priority_DeliveryLimitation_Empty::class, $obj);

        // Test 5
        $aDeliveryLimitation = [
            'ad_id' => 3,
            'logical' => 'and',
            'type' => 'Bogus',
            'comparison' => '=~',
            'data' => '192.168.0.1',
            'executionorder' => 0,
        ];
        $obj = OA_Maintenance_Priority_DeliveryLimitation_Factory::factory($aDeliveryLimitation);
        $this->assertInstanceOf(OA_Maintenance_Priority_DeliveryLimitation_Empty::class, $obj);
    }
}
