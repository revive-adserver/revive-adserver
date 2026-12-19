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

namespace RV\Tests\Unit\OA\Maintenance\Priority\AdServer\Task;

use OA_Dal_Maintenance_Priority;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_ServiceLocator;
use OA_Maintenance_Priority_AdServer_Task_PriorityCompensation;
use ReflectionMethod;
use OA_Maintenance_Priority_Ad;
use OX_Maintenance_Priority_Zone;

require_once MAX_PATH . '/lib/OA/Maintenance/Priority/AdServer/Task/PriorityCompensation.php';
/**
 * A class for testing the OA_Maintenance_Priority_AdServer_Task_PriorityCompensation class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtp')]
class PriorityCompensationTest extends TestCase
{
    /**
     * A method to test the _buildClasses method.
     *
     * Requirements
     * Test 1: Test with a selection of ads/zones, and ensure the correct objects
     *         are created.
     */
    public function test_buildClasses(): void
    {
        // Mock the OA_Dal_Maintenance_Priority class used in the constructor method
        $oDal = $this->createMock(OA_Dal_Maintenance_Priority::class);
        $oServiceLocator = OA_ServiceLocator::instance();
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        // Partially mock the OA_Maintenance_Priority_AdServer_Task_PriorityCompensation class
        $oPriorityCompensation = $this->createPartialMock(OA_Maintenance_Priority_AdServer_Task_PriorityCompensation::class, ['_getDal', '_getMaxEntityAdObject']);
        $oPriorityCompensation->method('_getDal')->willReturn($oDal);
        (new ReflectionMethod(OA_Maintenance_Priority_AdServer_Task_PriorityCompensation::class, '__construct'))->invoke($oPriorityCompensation);

        // Test 1
        $returnGetAllZonesImpInv = [
            1 => 100,
            2 => 200,
            3 => 300,
            4 => 400,
            5 => 500,
        ];
        $oDal->expects($this->once())->method('getZonesForecastsForAllZones')->willReturn($returnGetAllZonesImpInv);
        $returnGetAllDeliveryLimitationChangedCreatives = [
            1 => '0000-00-00 00:00:00',
            2 => '2006-04-27 12:00:05',
        ];
        $oDal->expects($this->once())->method('getAllDeliveryLimitationChangedCreatives')->willReturn($returnGetAllDeliveryLimitationChangedCreatives);
        $returnGetAllZonesWithAllocInv = [
            [
                'zone_id' => 1,
                'ad_id' => 1,
                'required_impressions' => 1,
                'requested_impressions' => 1,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 2,
                'ad_id' => 1,
                'required_impressions' => 2,
                'requested_impressions' => 2,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 3,
                'ad_id' => 1,
                'required_impressions' => 3,
                'requested_impressions' => 3,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 4,
                'ad_id' => 1,
                'required_impressions' => 4,
                'requested_impressions' => 4,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 5,
                'ad_id' => 1,
                'required_impressions' => 5,
                'requested_impressions' => 5,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 1,
                'ad_id' => 2,
                'required_impressions' => 21,
                'requested_impressions' => 21,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 2,
                'ad_id' => 2,
                'required_impressions' => 22,
                'requested_impressions' => 22,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 3,
                'ad_id' => 2,
                'required_impressions' => 23,
                'requested_impressions' => 23,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 4,
                'ad_id' => 2,
                'required_impressions' => 24,
                'requested_impressions' => 24,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 5,
                'ad_id' => 2,
                'required_impressions' => 25,
                'requested_impressions' => 25,
                'to_be_delivered' => 1,
            ],
            [
                'zone_id' => 3,
                'ad_id' => 3,
                'required_impressions' => 33,
                'requested_impressions' => 33,
                'to_be_delivered' => 1,
            ],
        ];
        $oDal->expects($this->once())->method('getAllZonesWithAllocInv')->willReturn($returnGetAllZonesWithAllocInv);
        $returnGetPreviousAdDeliveryInfo = [
            1 => [
                1 => [
                    'ad_id' => 1,
                    'zone_id' => 1,
                    'required_impressions' => 5,
                    'requested_impressions' => 5,
                    'priority_factor' => 0.5,
                    'past_zone_traffic_fraction' => 0.1,
                    'impressions' => 10],
            ],
        ];
        $oDal->expects($this->once())->method('getPreviousAdDeliveryInfo')->willReturn($returnGetPreviousAdDeliveryInfo);
        $a_getMaxEntityAdObjectCalls = [];
        for ($i = 0;$i < 5;$i++) {
            $oAdObject = $this->createPartialMock(OA_Maintenance_Priority_Ad::class, []);
            (new ReflectionMethod(OA_Maintenance_Priority_Ad::class, '__construct'))->invoke($oAdObject, ['ad_id' => 1]);
            //$oAdObject->setReturnValue('isActiveHighPriority', true);
            $a_getMaxEntityAdObjectCalls[$i] = [null, $oAdObject];
        }
        for ($i = 5;$i < 10;$i++) {
            $oAdObject = $this->createPartialMock(OA_Maintenance_Priority_Ad::class, []);
            (new ReflectionMethod(OA_Maintenance_Priority_Ad::class, '__construct'))->invoke($oAdObject, ['ad_id' => 2]);
            //$oAdObject->setReturnValue('isActiveHighPriority', true);
            $a_getMaxEntityAdObjectCalls[$i] = [null, $oAdObject];
        }
        $oAdObject = $this->createPartialMock(OA_Maintenance_Priority_Ad::class, []);
        (new ReflectionMethod(OA_Maintenance_Priority_Ad::class, '__construct'))->invoke($oAdObject, ['ad_id' => 3]);
        $a_getMaxEntityAdObjectCalls[10] = [null, $oAdObject];
        $this->expectCalls($oPriorityCompensation, '_getMaxEntityAdObject', $a_getMaxEntityAdObjectCalls);

        $aZones = $oPriorityCompensation->_buildClasses();

        $this->assertEquals(strtolower($aZones[1]::class), strtolower('OX_Maintenance_Priority_Zone'));
        $oZone = $aZones[1];
        $this->assertEquals(1, $oZone->id);
        $this->assertEquals(100, $oZone->availableImpressions);
        $this->assertEquals(2, count($oZone->aAdverts));
        $oAd = $oZone->aAdverts[1];
        $this->assertEquals(1, $oAd->id);
        $this->assertEquals(1, $oAd->requiredImpressions);
        $this->assertEquals(1, $oAd->requestedImpressions);
        $this->assertEquals(5, $oAd->pastRequiredImpressions);
        $this->assertEquals(5, $oAd->pastRequestedImpressions);
        $this->assertEquals(10, $oAd->pastActualImpressions);
        $this->assertEquals(0.5, $oAd->pastAdZonePriorityFactor);
        $this->assertEquals(0.1, $oAd->pastZoneTrafficFraction);
        $this->assertNull($oAd->deliveryLimitationChanged);
        $oAd = $oZone->aAdverts[2];
        $this->assertEquals(2, $oAd->id);
        $this->assertEquals(21, $oAd->requiredImpressions);
        $this->assertEquals(21, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertTrue((bool) $oAd->deliveryLimitationChanged);

        $this->assertEquals(strtolower($aZones[2]::class), strtolower('OX_Maintenance_Priority_Zone'));
        $oZone = $aZones[2];
        $this->assertEquals(2, $oZone->id);
        $this->assertEquals(200, $oZone->availableImpressions);
        $this->assertEquals(2, count($oZone->aAdverts));
        $oAd = $oZone->aAdverts[1];
        $this->assertEquals(1, $oAd->id);
        $this->assertEquals(2, $oAd->requiredImpressions);
        $this->assertEquals(2, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertNull($oAd->deliveryLimitationChanged);
        $oAd = $oZone->aAdverts[2];
        $this->assertEquals(2, $oAd->id);
        $this->assertEquals(22, $oAd->requiredImpressions);
        $this->assertEquals(22, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertTrue((bool) $oAd->deliveryLimitationChanged);

        $this->assertEquals(strtolower($aZones[3]::class), strtolower('OX_Maintenance_Priority_Zone'));
        $oZone = $aZones[3];
        $this->assertEquals(3, $oZone->id);
        $this->assertEquals(300, $oZone->availableImpressions);
        $this->assertEquals(3, count($oZone->aAdverts));
        $oAd = $oZone->aAdverts[1];
        $this->assertEquals(1, $oAd->id);
        $this->assertEquals(3, $oAd->requiredImpressions);
        $this->assertEquals(3, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertNull($oAd->deliveryLimitationChanged);
        $oAd = $oZone->aAdverts[2];
        $this->assertEquals(2, $oAd->id);
        $this->assertEquals(23, $oAd->requiredImpressions);
        $this->assertEquals(23, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertTrue((bool) $oAd->deliveryLimitationChanged);
        $oAd = $oZone->aAdverts[3];
        $this->assertEquals(3, $oAd->id);
        $this->assertEquals(33, $oAd->requiredImpressions);
        $this->assertEquals(33, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertNull($oAd->deliveryLimitationChanged);

        $this->assertEquals(strtolower($aZones[4]::class), strtolower('OX_Maintenance_Priority_Zone'));
        $oZone = $aZones[4];
        $this->assertEquals(4, $oZone->id);
        $this->assertEquals(400, $oZone->availableImpressions);
        $this->assertEquals(2, count($oZone->aAdverts));
        $oAd = $oZone->aAdverts[1];
        $this->assertEquals(1, $oAd->id);
        $this->assertEquals(4, $oAd->requiredImpressions);
        $this->assertEquals(4, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertNull($oAd->deliveryLimitationChanged);
        $oAd = $oZone->aAdverts[2];
        $this->assertEquals(2, $oAd->id);
        $this->assertEquals(24, $oAd->requiredImpressions);
        $this->assertEquals(24, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertTrue((bool) $oAd->deliveryLimitationChanged);

        $this->assertEquals(strtolower($aZones[5]::class), strtolower('OX_Maintenance_Priority_Zone'));
        $oZone = $aZones[5];
        $this->assertEquals(5, $oZone->id);
        $this->assertEquals(500, $oZone->availableImpressions);
        $this->assertEquals(2, count($oZone->aAdverts));
        $oAd = $oZone->aAdverts[1];
        $this->assertEquals(1, $oAd->id);
        $this->assertEquals(5, $oAd->requiredImpressions);
        $this->assertEquals(5, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertNull($oAd->deliveryLimitationChanged);
        $oAd = $oZone->aAdverts[2];
        $this->assertEquals(2, $oAd->id);
        $this->assertEquals(25, $oAd->requiredImpressions);
        $this->assertEquals(25, $oAd->requestedImpressions);
        $this->assertNull($oAd->pastRequiredImpressions);
        $this->assertNull($oAd->pastRequestedImpressions);
        $this->assertNull($oAd->pastActualImpressions);
        $this->assertNull($oAd->pastAdZonePriorityFactor);
        $this->assertNull($oAd->pastZoneTrafficFraction);
        $this->assertTrue((bool) $oAd->deliveryLimitationChanged);
    }

    /**
     * A method to test the scalePriorities() method.
     *
     * Requirements
     * Test 1: Test with all zero values, ensure initial all zero values returned.
     * Test 2: Test with zero advertisement values, positive blank value, ensure
     *         all zero values returned for advertisements, 1 for blank.
     * Test 3: Test with a mix of values, and ensure they are correctly scaled.
     */
    public function testScalePriorities(): void
    {
        // Mock the OA_Dal_Maintenance_Priority class used in the constructor method
        $oDal = $this->createMock(OA_Dal_Maintenance_Priority::class);
        $oServiceLocator = OA_ServiceLocator::instance();
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        // Partially mock the OA_Maintenance_Priority_AdServer_Task_PriorityCompensation class
        $oPriorityCompensation = $this->createPartialMock(OA_Maintenance_Priority_AdServer_Task_PriorityCompensation::class, ['_getDal', '_getMaxEntityAdObject']);
        $oPriorityCompensation->method('_getDal')->willReturn($oDal);
        (new ReflectionMethod(OA_Maintenance_Priority_AdServer_Task_PriorityCompensation::class, '__construct'))->invoke($oPriorityCompensation);

        // Test 1
        $aData = [
            'ads' => [
                0 => ['priority' => 0],
                1 => ['priority' => 0],
                2 => ['priority' => 0],
                9 => ['priority' => 0],
            ],
            'blank' => 0,
        ];
        $oPriorityCompensation->scalePriorities($aData);
        $this->assertEquals(0, $aData['ads'][0]['priority']);
        $this->assertEquals(0, $aData['ads'][1]['priority']);
        $this->assertEquals(0, $aData['ads'][2]['priority']);
        $this->assertEquals(0, $aData['ads'][9]['priority']);
        $this->assertEquals(0, $aData['blank']);

        // Test 2
        $aData = [
            'ads' => [
                0 => ['priority' => 0],
                1 => ['priority' => 0],
                2 => ['priority' => 0],
                9 => ['priority' => 0],
            ],
            'blank' => 37,
        ];
        $oPriorityCompensation->scalePriorities($aData);
        $this->assertEquals(0, $aData['ads'][0]['priority']);
        $this->assertEquals(0, $aData['ads'][1]['priority']);
        $this->assertEquals(0, $aData['ads'][2]['priority']);
        $this->assertEquals(0, $aData['ads'][9]['priority']);
        $this->assertEquals(1, $aData['blank']);

        // Test 3
        $aData = [
            'ads' => [
                0 => ['priority' => 10],
                1 => ['priority' => 20],
                2 => ['priority' => 30],
                9 => ['priority' => 40],
            ],
            'blank' => 0,
        ];
        $oPriorityCompensation->scalePriorities($aData);
        $this->assertEquals(0.1, $aData['ads'][0]['priority']);
        $this->assertEquals(0.2, $aData['ads'][1]['priority']);
        $this->assertEquals(0.3, $aData['ads'][2]['priority']);
        $this->assertEquals(0.4, $aData['ads'][9]['priority']);
        $this->assertEquals(0, $aData['blank']);
        $aData = [
            'ads' => [
                0 => ['priority' => 5],
                1 => ['priority' => 20],
                2 => ['priority' => 30],
                9 => ['priority' => 40],
            ],
            'blank' => 5,
        ];
        $oPriorityCompensation->scalePriorities($aData);
        $this->assertEquals(0.05, $aData['ads'][0]['priority']);
        $this->assertEquals(0.2, $aData['ads'][1]['priority']);
        $this->assertEquals(0.3, $aData['ads'][2]['priority']);
        $this->assertEquals(0.4, $aData['ads'][9]['priority']);
        $this->assertEquals(0.05, $aData['blank']);
    }

    /**
     * A method to test the initialPriorities() method.
     *
     * Requirements
     * Test 1: Test with a zone of zero available impressions, and no linked ads, and
     *         ensure the returned ads array is empty, and the initial blank impression
     *         is one.
     * Test 2: Test with a zone of > zero available impressions, and no linked ads, and
     *         ensure the returned ads array is empty, and the initial blank impression
     *         is one.
     * Test 3: Test with a zone of zero available impressions, and linked ads with zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 4: Test with a zone of > zero available impressions, and linked ads with zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 5: Test with a zone of zero available impressions, and linked ads with > zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 6: Test with a zone of > zero available impressions, and linked ads with > zero
     *         required impressions, and ensure the returned priorities are correctly
     *         calculcated and scaled.
     */
    public function testInitialPriorities(): void
    {
        // Mock the OA_Dal_Maintenance_Priority class used in the constructor method
        $oDal = $this->createMock(OA_Dal_Maintenance_Priority::class);
        $oServiceLocator = OA_ServiceLocator::instance();
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        // Partially mock the OA_Maintenance_Priority_AdServer_Task_PriorityCompensation class
        $oPriorityCompensation = $this->createPartialMock(OA_Maintenance_Priority_AdServer_Task_PriorityCompensation::class, ['_getDal', '_getMaxEntityAdObject']);
        $oPriorityCompensation->method('_getDal')->willReturn($oDal);
        (new ReflectionMethod(OA_Maintenance_Priority_AdServer_Task_PriorityCompensation::class, '__construct'))->invoke($oPriorityCompensation);

        // Test 1
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 0;
        $result = $oPriorityCompensation->initialPriorities($oZone);
        $this->assertEquals(0, count($result['ads']));
        $this->assertEquals(1, $result['blank']);

        // Test 2
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $result = $oPriorityCompensation->initialPriorities($oZone);
        $this->assertEquals(0, count($result['ads']));
        $this->assertEquals(1, $result['blank']);

        // Test 3
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 0;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->initialPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(0, $result['ads'][1]['required_impressions']);
        $this->assertEquals(0, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(0, $result['ads'][2]['required_impressions']);
        $this->assertEquals(0, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(0, $result['ads'][3]['required_impressions']);
        $this->assertEquals(0, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(0, $result['ads'][9]['required_impressions']);
        $this->assertEquals(0, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertEquals(1, $result['blank']);

        // Test 4
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->initialPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(0, $result['ads'][1]['required_impressions']);
        $this->assertEquals(0, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(0, $result['ads'][2]['required_impressions']);
        $this->assertEquals(0, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(0, $result['ads'][3]['required_impressions']);
        $this->assertEquals(0, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(0, $result['ads'][9]['required_impressions']);
        $this->assertEquals(0, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertEquals(1, $result['blank']);

        // Test 5
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 0;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->initialPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertEquals(1, $result['blank']);

        // Test 6
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->initialPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0.1, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0.2, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0.3, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0.4, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertEquals(0, $result['blank']);

        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 200;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->initialPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0.05, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0.1, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0.15, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0.2, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertEquals(0.5, $result['blank']);
    }

    /**
     * A method to test the compensatedPriorities() method.
     *
     * Requirements - NO PAST AD INFO
     * Test 1: Test with a zone of zero available impressions, and no linked ads, and
     *         ensure the returned ads array is empty, and the initial blank impression
     *         is one.
     * Test 2: Test with a zone of > zero available impressions, and no linked ads, and
     *         ensure the returned ads array is empty, and the initial blank impression
     *         is one.
     * Test 3: Test with a zone of zero available impressions, and linked ads with zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 4: Test with a zone of > zero available impressions, and linked ads with zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 5: Test with a zone of zero available impressions, and linked ads with > zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 6: Test with a zone of > zero available impressions, and linked ads with > zero
     *         required impressions, and ensure the returned priorities are correctly
     *         calculcated and scaled.
     *
     * Requirements - WITH PAST AD INFO
     * Test 7: Test with a zone of zero available impressions, and linked ads with zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 8: Test with a zone of > zero available impressions, and linked ads with zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 9: Test with a zone of zero available impressions, and linked ads with > zero
     *         required impressions, and ensure the returned ads array has zero for all
     *         ad priorities, and the initial blank impression is one.
     * Test 10: Test with a zone of > zero available impressions, and linked ads with > zero
     *          required impressions, but no past zone information, and ensure the returned
     *          priorities are correctly calculcated and scaled.
     * Test 11: Test with a zone of > zero available impressions, and linked ads with > zero
     *          required impressions, with past zone information, and ensure the returned
     *          priorities are correctly calculcated and scaled.
     * Test 12: Test with a factor that will be limited.
     * Test 13: Test with a factor that would be limited, but with deliveryLimitationChanged
     *          set and ensure that the priority factor is reset
     */
    public function testCompensatedPriorities(): void
    {
        // Mock the OA_Dal_Maintenance_Priority class used in the constructor method
        $oDal = $this->createMock(OA_Dal_Maintenance_Priority::class);
        $oServiceLocator = OA_ServiceLocator::instance();
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        // Partially mock the OA_Maintenance_Priority_AdServer_Task_PriorityCompensation class
        $oPriorityCompensation = $this->createPartialMock(OA_Maintenance_Priority_AdServer_Task_PriorityCompensation::class, ['_getDal', '_getMaxEntityAdObject']);
        $oPriorityCompensation->method('_getDal')->willReturn($oDal);
        (new ReflectionMethod(OA_Maintenance_Priority_AdServer_Task_PriorityCompensation::class, '__construct'))->invoke($oPriorityCompensation);

        // Test 1
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 0;
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(0, count($result['ads']));
        $this->assertEquals(1, $result['blank']);

        // Test 2
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(0, count($result['ads']));
        $this->assertEquals(1, $result['blank']);

        // Test 3
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 0;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(0, $result['ads'][1]['required_impressions']);
        $this->assertEquals(0, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(0, $result['ads'][2]['required_impressions']);
        $this->assertEquals(0, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertNull($result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(0, $result['ads'][3]['required_impressions']);
        $this->assertEquals(0, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertNull($result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(0, $result['ads'][9]['required_impressions']);
        $this->assertEquals(0, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertNull($result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(1, $result['blank']);

        // Test 4
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(0, $result['ads'][1]['required_impressions']);
        $this->assertEquals(0, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(0, $result['ads'][2]['required_impressions']);
        $this->assertEquals(0, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertNull($result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(0, $result['ads'][3]['required_impressions']);
        $this->assertEquals(0, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertNull($result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(0, $result['ads'][9]['required_impressions']);
        $this->assertEquals(0, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertNull($result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(1, $result['blank']);
        $this->assertEquals(1, $result['blank']);

        // Test 5
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 0;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertNull($result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertNull($result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertNull($result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(1, $result['blank']);

        // Test 6
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0.1, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0.2, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertNull($result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0.3, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertNull($result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0.4, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertNull($result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(0, $result['blank']);

        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 200;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0.05, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0.1, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertNull($result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0.15, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertNull($result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0.2, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertNull($result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(0.5, $result['blank']);

        // Test 7
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 0;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oAd->pastRequiredImpressions = 0;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oAd->pastRequiredImpressions = 0;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oAd->pastRequiredImpressions = 0;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oAd->pastRequiredImpressions = 0;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(0, $result['ads'][1]['required_impressions']);
        $this->assertEquals(0, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(0, $result['ads'][2]['required_impressions']);
        $this->assertEquals(0, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertNull($result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(0, $result['ads'][3]['required_impressions']);
        $this->assertEquals(0, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertNull($result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(0, $result['ads'][9]['required_impressions']);
        $this->assertEquals(0, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertNull($result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(1, $result['blank']);

        // Test 8
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastActualImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastActualImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastActualImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 0;
        $oAd->requestedImpressions = 0;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastActualImpressions = 0;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(0, $result['ads'][1]['required_impressions']);
        $this->assertEquals(0, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(0, $result['ads'][2]['required_impressions']);
        $this->assertEquals(0, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertNull($result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(0, $result['ads'][3]['required_impressions']);
        $this->assertEquals(0, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertNull($result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(0, $result['ads'][9]['required_impressions']);
        $this->assertEquals(0, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertNull($result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(1, $result['blank']);

        // Test 9
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 0;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastActualImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastActualImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastActualImpressions = 0;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastActualImpressions = 0;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertNull($result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertNull($result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertNull($result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(1, $result['blank']);

        // Test 10
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0.1, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0.2, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0.3, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0.4, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertEquals(0, $result['blank']);

        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 400;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0.025, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0.05, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0.075, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0.1, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertEquals(0.75, $result['blank']);

        // Test 11
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 100;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oAd->pastRequiredImpressions = 20;
        $oAd->pastRequestedImpressions = 20;
        $oAd->pastActualImpressions = 10;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oAd->pastRequiredImpressions = 30;
        $oAd->pastRequestedImpressions = 30;
        $oAd->pastActualImpressions = 15;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oAd->pastRequiredImpressions = 40;
        $oAd->pastRequestedImpressions = 40;
        $oAd->pastActualImpressions = 20;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0.1, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertEquals(0.05, $result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0.2, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertEquals(0.1, $result['ads'][2]['past_zone_traffic_fraction']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0.3, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertEquals(0.15, $result['ads'][3]['past_zone_traffic_fraction']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0.4, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertEquals(0.2, $result['ads'][9]['past_zone_traffic_fraction']);
        $this->assertEquals(0, $result['blank']);

        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = 400;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = 10;
        $oAd->requestedImpressions = 10;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $oAd->requiredImpressions = 20;
        $oAd->requestedImpressions = 20;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 3]);
        $oAd->requiredImpressions = 30;
        $oAd->requestedImpressions = 30;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 9]);
        $oAd->requiredImpressions = 40;
        $oAd->requestedImpressions = 40;
        $oAd->pastRequiredImpressions = 10;
        $oAd->pastRequestedImpressions = 10;
        $oAd->pastActualImpressions = 5;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(4, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(0.025, $result['ads'][1]['priority']);
        $this->assertEquals(10, $result['ads'][1]['required_impressions']);
        $this->assertEquals(10, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertEquals(2, $result['ads'][2]['ad_id']);
        $this->assertEquals(1, $result['ads'][2]['zone_id']);
        $this->assertEquals(0.05, $result['ads'][2]['priority']);
        $this->assertEquals(20, $result['ads'][2]['required_impressions']);
        $this->assertEquals(20, $result['ads'][2]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][2]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][2]['priority_factor_limited']);
        $this->assertEquals(3, $result['ads'][3]['ad_id']);
        $this->assertEquals(1, $result['ads'][3]['zone_id']);
        $this->assertEquals(0.075, $result['ads'][3]['priority']);
        $this->assertEquals(30, $result['ads'][3]['required_impressions']);
        $this->assertEquals(30, $result['ads'][3]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][3]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][3]['priority_factor_limited']);
        $this->assertEquals(9, $result['ads'][9]['ad_id']);
        $this->assertEquals(1, $result['ads'][9]['zone_id']);
        $this->assertEquals(0.1, $result['ads'][9]['priority']);
        $this->assertEquals(40, $result['ads'][9]['required_impressions']);
        $this->assertEquals(40, $result['ads'][9]['requested_impressions']);
        $this->assertEquals(2, $result['ads'][9]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][9]['priority_factor_limited']);
        $this->assertEquals(0.75, $result['blank']);

        // Test 12
        $value = 1.2 * mt_getrandmax();
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = $value;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->requiredImpressions = $value;
        $oAd->requestedImpressions = $value;
        $oAd->pastRequiredImpressions = $value;
        $oAd->pastRequestedImpressions = $value;
        $oAd->pastActualImpressions = 1;
        $oAd->pastZoneTrafficFraction = 0;
        $oAd->pastAdZonePriorityFactor = 1;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(1, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(1, $result['ads'][1]['priority']);
        $this->assertEquals($value, $result['ads'][1]['required_impressions']);
        $this->assertEquals($value, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1 + ((mt_getrandmax() - 1) / 2), $result['ads'][1]['priority_factor']);
        $this->assertTrue((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertEquals(1 / $value, $result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(0, $result['blank']);

        // Test 13
        $value = 1.2 * mt_getrandmax();
        $oZone = new OX_Maintenance_Priority_Zone(['zoneid' => 1]);
        $oZone->availableImpressions = $value;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $oAd->deliveryLimitationChanged = true;
        $oAd->requiredImpressions = $value;
        $oAd->requestedImpressions = $value;
        $oAd->pastRequiredImpressions = $value;
        $oAd->pastRequestedImpressions = $value;
        $oAd->pastActualImpressions = 1;
        $oAd->pastZoneTrafficFraction = 0;
        $oAd->pastAdZonePriorityFactor = 1;
        $oZone->addAdvert($oAd);
        $result = $oPriorityCompensation->compensatedPriorities($oZone);
        $this->assertEquals(1, count($result['ads']));
        $this->assertEquals(1, $result['ads'][1]['ad_id']);
        $this->assertEquals(1, $result['ads'][1]['zone_id']);
        $this->assertEquals(1, $result['ads'][1]['priority']);
        $this->assertEquals($value, $result['ads'][1]['required_impressions']);
        $this->assertEquals($value, $result['ads'][1]['requested_impressions']);
        $this->assertEquals(1, $result['ads'][1]['priority_factor']);
        $this->assertFalse((bool) $result['ads'][1]['priority_factor_limited']);
        $this->assertNull($result['ads'][1]['past_zone_traffic_fraction']);
        $this->assertEquals(0, $result['blank']);
    }
}
