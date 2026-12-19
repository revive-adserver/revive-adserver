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

namespace RV\Tests\Unit\OA\Maintenance\Priority;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_ServiceLocator;
use OA_Dal_Maintenance_Priority;
use OA_Maintenance_Priority_Ad;
use RuntimeException;

require_once MAX_PATH . '/lib/OA/Maintenance/Priority/Ad.php';
/**
 * A class for testing the OA_Maintenance_Priority_Ad class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtp')]
class AdTest extends TestCase
{
    protected function setUp(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $oMaxDalMaintenancePriority = $this->createMock(OA_Dal_Maintenance_Priority::class);
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oMaxDalMaintenancePriority);
    }

    /**
     * A method to be called after every test to remove the
     * mocked data access layers from the service locator.
     *
     */
    protected function tearDown(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $oServiceLocator->remove('OA_Dal_Maintenance_Priority');
    }

    /**
     * A method to test the OA_Maintenance_Priority_Ad() method.
     *
     * Requirements:
     * Test 1: Test with invalid input and ensure the _abort() method is called.
     * Test 2: Test, and ensure parameters are correctly set.
     */
    public function testOA_Maintenance_Priority_Ad(): void
    {
        // Test 1
        $aParams = 'foo';
        $this->assertAbortIsCalled($aParams);

        $aParams = [];
        $this->assertAbortIsCalled($aParams);

        $aParams = [
            'status' => OA_ENTITY_STATUS_RUNNING,
        ];
        $this->assertAbortIsCalled($aParams);

        $aParams = [
            'status' => OA_ENTITY_STATUS_RUNNING,
            'type' => 'sql',
            'weight' => 1,
        ];
        $this->assertAbortIsCalled($aParams);

        $aParams = [
            'ad_id' => 'foo',
            'status' => OA_ENTITY_STATUS_RUNNING,
            'type' => 'sql',
            'weight' => 1,
        ];
        $this->assertAbortIsCalled($aParams);

        $aParams = [
            'ad_id' => 1,
            'type' => 'sql',
            'weight' => 1,
        ];
        $this->assertAbortIsCalled($aParams);

        $aParams = [
            'ad_id' => 1,
            'status' => OA_ENTITY_STATUS_RUNNING,
            'weight' => 1,
        ];
        $this->assertAbortIsCalled($aParams);

        $aParams = [
            'ad_id' => 1,
            'status' => OA_ENTITY_STATUS_AWAITING,
            'type' => 'sql',
        ];
        $this->assertAbortIsCalled($aParams);

        $aParams = [
            'ad_id' => 1,
            'status' => OA_ENTITY_STATUS_AWAITING,
            'type' => 'sql',
            'weight' => 'foo',
        ];
        $this->assertAbortIsCalled($aParams);

        // Test 2
        $aParams = [
            'ad_id' => 1,
        ];
        $oMaxEntityAd = new OA_Maintenance_Priority_Ad($aParams);
        $this->assertEquals(1, $oMaxEntityAd->id);
        $this->assertNull($oMaxEntityAd->active);
        $this->assertNull($oMaxEntityAd->type);
        $this->assertNull($oMaxEntityAd->weight);

        $aParams = [
            'ad_id' => 1,
            'status' => OA_ENTITY_STATUS_RUNNING,
            'type' => 'sql',
            'weight' => 2,
        ];
        $oMaxEntityAd = new OA_Maintenance_Priority_Ad($aParams);
        $this->assertEquals(1, $oMaxEntityAd->id);
        $this->assertTrue((bool) $oMaxEntityAd->active);
        $this->assertEquals('sql', $oMaxEntityAd->type);
        $this->assertEquals(2, $oMaxEntityAd->weight);
    }

    /**
     * A method to test the getDeliveryLimitations() method.
     */
    public function testGetDeliveryLimitations(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $oMaxDalMaintenancePriority = &$oServiceLocator->get('OA_Dal_Maintenance_Priority');
        $this->expectCalls($oMaxDalMaintenancePriority, 'getAllDeliveryLimitationsByTypeId', [[[1, 'ad']]]);

        $aParams = [
            'ad_id' => 1,
        ];
        $oMaxEntityAd = new OA_Maintenance_Priority_Ad($aParams);
        $oMaxEntityAd->getDeliveryLimitations();
    }

    private function assertAbortIsCalled(mixed $aParams): void
    {
        $oMaxEntityAd = null;

        try {
            $oMaxEntityAd = new OA_Maintenance_Priority_Ad($aParams);
        } catch (RuntimeException) {
        }

        $this->assertNull($oMaxEntityAd);
    }
}
