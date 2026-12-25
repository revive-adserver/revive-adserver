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

namespace RV\Tests\Integration\OA\Maintenance\Priority;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use TestEnv;
use OA_Maintenance_Priority_DeliveryLimitation;
use ReflectionMethod;
use Date;
use OX_OperationInterval;

require_once MAX_PATH . '/lib/OA/Maintenance/Priority/DeliveryLimitation.php';
require_once MAX_PATH . '/lib/pear/Date.php';
/**
 * A class for testing the OA_Maintenance_Priority_DeliveryLimitation class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtp')]
class DeliveryLimitationTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }

    protected function setUp(): void
    {
        OA_setTimeZoneUTC();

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
     * A method to test the OA_Maintenance_Priority_DeliveryLimitation
     * constructor method.
     */
    public function testConstructor(): void
    {
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 1,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Day',
                'comparison' => '=~',
                'data' => '1',
                'executionorder' => 3,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '2005:10:10 00:00:00',
                'executionorder' => 2,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Client:IP',
                'comparison' => '==',
                'data' => '192.168.0.1',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);

        // Test that the different limitations have been set correctly
        $this->assertEquals(4, count($oDeliveryLimitationManager->aRules));
        $this->assertEquals('deliveryLimitations:Client:IP', $oDeliveryLimitationManager->aRules[0]->type);
        $this->assertEquals('deliveryLimitations:Time:Hour', $oDeliveryLimitationManager->aRules[1]->type);
        $this->assertEquals('deliveryLimitations:Time:Date', $oDeliveryLimitationManager->aRules[2]->type);
        $this->assertEquals('deliveryLimitations:Time:Day', $oDeliveryLimitationManager->aRules[3]->type);
        $this->assertEquals(2, count($oDeliveryLimitationManager->aOperationGroups));
        $this->assertEquals(1, count($oDeliveryLimitationManager->aOperationGroups[0]));
        $this->assertEquals('deliveryLimitations:Time:Hour', $oDeliveryLimitationManager->aOperationGroups[0][0]->type);
        $this->assertEquals(2, count($oDeliveryLimitationManager->aOperationGroups[1]));
        $this->assertEquals('deliveryLimitations:Time:Date', $oDeliveryLimitationManager->aOperationGroups[1][0]->type);
        $this->assertEquals('deliveryLimitations:Time:Day', $oDeliveryLimitationManager->aOperationGroups[1][1]->type);
    }

    /**
     * A method to test the _getOperationGroupCount() method.
     */
    public function test_getOperationGroupCount(): void
    {
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 1,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Day',
                'comparison' => '=~',
                'data' => '1',
                'executionorder' => 3,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '2005:10:10 00:00:00',
                'executionorder' => 2,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Client:IP',
                'comparison' => '==',
                'data' => '192.168.0.1',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $this->assertEquals(1, $oDeliveryLimitationManager->_getOperationGroupCount());

        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 1,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Day',
                'comparison' => '=~',
                'data' => '1',
                'executionorder' => 3,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '2005:10:10 00:00:00',
                'executionorder' => 2,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Client:IP',
                'comparison' => '==',
                'data' => '192.168.0.1',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $this->assertEquals(2, $oDeliveryLimitationManager->_getOperationGroupCount());
    }

    /**
     * A method to test the deliveryBlocked() method.
     *
     * Test 1: Test a simple, single delivery limitation case, where delivery is NOT blocked.
     * Test 2: Test a simple, single delivery limitation case, where delivery IS blocked.
     *
     * Test 3: Test a simple, dual AND delivery limitation case, is NOT blocked in either limitation.
     * Test 4: Test a simple, dual AND delivery limitation case, is IS blocked in ONE limitation.
     * Test 5: Test a simple, dual AND delivery limitation case, is IS blocked in BOTH limitations.
     *
     * Test 6: Test a simple, dual OR delivery limitation case, is NOT blocked in either limitation.
     * Test 7: Test a simple, dual OR delivery limitation case, is IS blocked in ONE limitation.
     * Test 8: Test a simple, dual OR delivery limitation case, is IS blocked in BOTH limitations.
     *
     * Test 9: Test several complex, multi-delivery limitation cases.
     */
    public function testDeliveryBlocked(): void
    {
        // Test 1
        $oDate = new Date('2006-02-08 07:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertFalse((bool) $result);

        // Test 2
        $oDate = new Date('2006-02-08 10:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertTrue((bool) $result);

        // Test 3
        $oDate = new Date('2006-02-08 07:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertFalse((bool) $result);

        // Test 4
        $oDate = new Date('2006-02-08 10:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertTrue((bool) $result);

        // Test 5
        $oDate = new Date('2006-02-09 10:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '==',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertTrue((bool) $result);

        // Test 6
        $oDate = new Date('2006-02-08 07:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertFalse((bool) $result);

        // Test 7
        $oDate = new Date('2006-02-08 10:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertFalse((bool) $result);

        // Test 8
        $oDate = new Date('2006-02-09 10:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertTrue((bool) $result);

        // Test 9
        $oDate = new Date('2006-02-08 10:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060209',
                'executionorder' => 2,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Client:IP',
                'comparison' => '==',
                'data' => '192.168.0.1',
                'executionorder' => 3,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertTrue((bool) $result);

        $oDate = new Date('2006-02-09 10:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060209',
                'executionorder' => 2,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Client:IP',
                'comparison' => '==',
                'data' => '192.168.0.1',
                'executionorder' => 3,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertFalse((bool) $result);

        $oDate = new Date('2006-02-10 23:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060209',
                'executionorder' => 2,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Client:IP',
                'comparison' => '==',
                'data' => '192.168.0.1',
                'executionorder' => 3,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertTrue((bool) $result);

        $oDate = new Date('2006-02-10 23:05:00');
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060208',
                'executionorder' => 1,
            ],
            [
                'ad_id' => 1,
                'logical' => 'or',
                'type' => 'deliveryLimitations:Time:Date',
                'comparison' => '==',
                'data' => '20060209',
                'executionorder' => 2,
            ],
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Client:IP',
                'comparison' => '==',
                'data' => '192.168.0.1',
                'executionorder' => 3,
            ],
        ];
        $oDeliveryLimitationManager = $this->createPartialMock(OA_Maintenance_Priority_DeliveryLimitation::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_DeliveryLimitation::class, '__construct'))->invoke($oDeliveryLimitationManager, $aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->deliveryBlocked($oDate);
        $this->assertFalse((bool) $result);
    }

    /**
     * A method to test the getBlockedOperationIntervalCount() method.
     *
     * Test 1: Test with an equal blocking limitation.
     * Test 2: Test with a non-equal blocking limitation.
     */
    public function testGetBlockedOperationIntervalCount(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $conf['maintenance']['operationInterval'] = 60;
        $oNowDate = new Date('2006-02-08 07:05:00');
        $oPlacementEndDate = new Date('2006-02-10 23:59:59');

        // Test 1
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = new OA_Maintenance_Priority_DeliveryLimitation($aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->getBlockedOperationIntervalCount($oNowDate, $oPlacementEndDate);
        $this->assertEquals(54, $result);

        // Test 2
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '!~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = new OA_Maintenance_Priority_DeliveryLimitation($aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->getBlockedOperationIntervalCount($oNowDate, $oPlacementEndDate);
        $this->assertEquals(11, $result);

        TestEnv::restoreConfig();
    }

    /**
     * A method to test the getActiveAdOperationIntervals() method.
     *
     * Test 1: Test with an equal blocking limitation.
     * Test 2: Test with a non-equal blocking limitation.
     */
    public function testGetActiveAdOperationIntervals(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $conf['maintenance']['operationInterval'] = 60;
        $oNowDate = new Date('2006-02-08 07:05:00');
        $oPlacementEndDate = new Date('2006-02-10 22:59:59');

        // Test 1
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = new OA_Maintenance_Priority_DeliveryLimitation($aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->getActiveAdOperationIntervals(64, $oNowDate, $oPlacementEndDate);
        $this->assertEquals(10, $result);

        // Test 2
        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '!~',
                'data' => '1,7,18,23',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = new OA_Maintenance_Priority_DeliveryLimitation($aDeliveryLimitations);
        $result = $oDeliveryLimitationManager->getActiveAdOperationIntervals(64, $oNowDate, $oPlacementEndDate);
        $this->assertEquals(54, $result);

        TestEnv::restoreConfig();
    }

    /**
     * A method to test the getAdLifetimeZoneImpressionsRemaining() method.
     *
     * Test 1: Test with invalid parameters, and ensure that zero is returned.
     * Test 2: Test with equal start and end dates, and ensure just that OI's
     *         data is returned.
     * Test 3: Test with a small range of dates in one week, that the correct
     *         sum is returned.
     * Test 4: Test with a small range of dates over three days, covering two
     *         weeks, and ensure that the correct result is returned.
     * Test 5: Test with a limitation that blocks less than 50% of the remaining
     *         range, and ensure that the correct result is returned.
     * Test 6: Test with a limitation that blocks more than 50% of the remaining
     *         range, and ensure that the correct result is returned.
     */
    public function testGetAdLifetimeZoneImpressionsRemaining(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['maintenance']['operationInterval'] = 60;

        $aDeliveryLimitations = [];
        $oDeliveryLimitationManager = new OA_Maintenance_Priority_DeliveryLimitation($aDeliveryLimitations);

        // Test 1
        $oDate = new Date('2006-02-15 11:07:15');
        $aCumulativeZoneForecast = [];
        $aCumulativeZoneForecast = $this->_fillForecastArray($aCumulativeZoneForecast);
        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining('foo', $oDate, $aCumulativeZoneForecast);
        $this->assertEquals(0, $result);
        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining($oDate, 'foo', $aCumulativeZoneForecast);
        $this->assertEquals(0, $result);
        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining($oDate, $oDate, 'foo');
        $this->assertEquals(0, $result);

        // Test 2
        $oDate = new Date('2006-02-15 23:07:15');
        $aCumulativeZoneForecast = [];
        $aCumulativeZoneForecast = $this->_fillForecastArray($aCumulativeZoneForecast);
        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining($oDate, $oDate, $aCumulativeZoneForecast);
        $this->assertEquals(1, $result);
        $aDates = OX_OperationInterval::convertDateToOperationIntervalStartAndEndDates($oDate);
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID($aDates['start']);
        $aCumulativeZoneForecast[$operationIntervalID] = 50;
        $previousOperationIntervalId = OX_OperationInterval::previousOperationIntervalID($operationIntervalID);
        $aCumulativeZoneForecast[$previousOperationIntervalId] = 5;
        $nextOperationIntervalId = OX_OperationInterval::nextOperationIntervalID($operationIntervalID);
        $aCumulativeZoneForecast[$nextOperationIntervalId] = 7;
        $aCumulativeZoneForecast = $this->_fillForecastArray($aCumulativeZoneForecast);
        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining($oDate, $oDate, $aCumulativeZoneForecast);
        $this->assertEquals(50, $result);

        // Test 3
        $oStartDate = new Date('2006-02-15 11:07:15');
        $oEndDate = new Date('2006-02-15 23:59:59');

        $aCumulativeZoneForecast = [];
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-15 10:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 1;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-15 11:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 10;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-15 12:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 100;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-15 13:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 1000;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-15 14:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 10000;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-15 15:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 100000;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-15 16:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 1000000;
        $aCumulativeZoneForecast = $this->_fillForecastArray($aCumulativeZoneForecast);

        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining($oStartDate, $oEndDate, $aCumulativeZoneForecast);
        $this->assertEquals(1111110 + 7, $result);

        // Test 4
        $oStartDate = new Date('2006-02-18 22:07:15');
        $oEndDate = new Date('2006-02-20 23:59:59');

        $aCumulativeZoneForecast = [];
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-18 21:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 1;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-18 22:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 10;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-18 23:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 100;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-19 00:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 1000;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-19 01:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 10000;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-19 02:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 100000;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-19 03:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 1000000;
        $operationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID(new Date('2006-02-19 04:00:01'));
        $aCumulativeZoneForecast[$operationIntervalID] = 10000000;
        $aCumulativeZoneForecast = $this->_fillForecastArray($aCumulativeZoneForecast);

        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining($oStartDate, $oEndDate, $aCumulativeZoneForecast);
        $this->assertEquals(110 + 11111000 + 19 + 24, $result);

        // Test 5
        $oStartDate = new Date('2006-02-07 12:07:15');
        $oEndDate = new Date('2006-02-07 23:59:59');

        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '!~',
                'data' => '23',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = new OA_Maintenance_Priority_DeliveryLimitation($aDeliveryLimitations);
        $oDeliveryLimitationManager->getActiveAdOperationIntervals(12, $oStartDate, $oEndDate);

        $aCumulativeZoneForecast = [];
        $aCumulativeZoneForecast = $this->_fillForecastArray($aCumulativeZoneForecast);

        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining($oStartDate, $oEndDate, $aCumulativeZoneForecast);
        $this->assertEquals(11, $result);

        // Test 6
        $oStartDate = new Date('2006-02-07 12:07:15');
        $oEndDate = new Date('2006-02-08 23:59:59');

        $aDeliveryLimitations = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '22',
                'executionorder' => 0,
            ],
        ];
        $oDeliveryLimitationManager = new OA_Maintenance_Priority_DeliveryLimitation($aDeliveryLimitations);
        $oDeliveryLimitationManager->getActiveAdOperationIntervals(12, $oStartDate, $oEndDate);

        $aCumulativeZoneForecast = [];
        $aCumulativeZoneForecast = $this->_fillForecastArray($aCumulativeZoneForecast);

        $result = $oDeliveryLimitationManager->getAdLifetimeZoneImpressionsRemaining($oStartDate, $oEndDate, $aCumulativeZoneForecast);
        $this->assertEquals(2, $result);

        TestEnv::restoreConfig();
    }

    /**
     * Campaigns can end in a very distant future: neither the time nor the memory needed can
     * depend on the number of remaining operation intervals.
     */
    public function testVeryLongCampaigns(): void
    {
        $GLOBALS['_MAX']['CONF']['maintenance']['operationInterval'] = 60;

        $oStartDate = new Date('2006-02-08 07:00:00');
        $oStartDate->setTZbyID('UTC');
        $aRules = [
            [
                'ad_id' => 1,
                'logical' => 'and',
                'type' => 'deliveryLimitations:Time:Hour',
                'comparison' => '=~',
                'data' => '7,8,9,10,11,12',
                'executionorder' => 0,
            ],
        ];
        $aForecast = $this->_fillForecastArray([]);

        // 17 hours left on the first day, and the rule allows 6 hours a day
        foreach (['2006-02-08' => 0, '2006-02-14' => 6, '2008-02-08' => 730, '9999-12-31' => 2919709] as $end => $days) {
            $oEndDate = new Date($end . ' 23:59:59');
            $oEndDate->setTZbyID('UTC');
            $remaining = OX_OperationInterval::getIntervalsRemaining($oStartDate, $oEndDate);
            $this->assertEquals(17 + 24 * $days, $remaining);

            $memory = memory_get_usage();
            $time = microtime(true);

            $oLimitation = new OA_Maintenance_Priority_DeliveryLimitation($aRules);
            $this->assertEquals(6 * ($days + 1), $oLimitation->getActiveAdOperationIntervals($remaining, $oStartDate, $oEndDate));
            $this->assertEquals(6 * ($days + 1), $oLimitation->getAdLifetimeZoneImpressionsRemaining($oStartDate, $oEndDate, $aForecast));

            // Without rules
            $oLimitation = new OA_Maintenance_Priority_DeliveryLimitation([]);
            $this->assertEquals(17 + 24 * $days, $oLimitation->getAdLifetimeZoneImpressionsRemaining($oStartDate, $oEndDate, $aForecast));

            $this->assertLessThan(4 * 1024 * 1024, memory_get_usage() - $memory);
            $this->assertLessThan(30, microtime(true) - $time);
        }

        TestEnv::restoreConfig();
    }

    /**
     * A private method to fill an array with 1 as the default forecast
     * for and operation interval that is not yet set.
     *
     * @param array $aArray
     */
    public function _fillForecastArray($aArray)
    {
        $intervalsPerWeek = OX_OperationInterval::operationIntervalsPerWeek();
        for ($counter = 0; $counter < $intervalsPerWeek; $counter++) {
            if (empty($aArray[$counter])) {
                $aArray[$counter] = 1;
            }
        }
        return $aArray;
    }
}
