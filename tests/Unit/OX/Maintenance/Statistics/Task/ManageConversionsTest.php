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

namespace RV\Tests\Unit\OX\Maintenance\Statistics\Task;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Maintenance_Statistics_Task_ManageConversions;
use OA_ServiceLocator;
use OX_Maintenance_Statistics;
use Date;
use TestEnv;

require_once MAX_PATH . '/lib/OA/ServiceLocator.php';
require_once LIB_PATH . '/Dal/Maintenance/Statistics/Mysqli.php';
require_once LIB_PATH . '/Dal/Maintenance/Statistics/Pgsql.php';
require_once LIB_PATH . '/Maintenance/Statistics.php';
require_once LIB_PATH . '/Maintenance/Statistics/Task/ManageConversions.php';
/**
 * A class for testing the OX_Maintenance_Statistics_Task_ManageConversions class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtsdb')]
class ManageConversionsTest extends TestCase
{
    /**
     * Test the creation of the class.
     */
    public function testCreate(): void
    {
        $oManageConversions = new OX_Maintenance_Statistics_Task_ManageConversions();
        $this->assertTrue(is_a($oManageConversions, 'OX_Maintenance_Statistics_Task_ManageConversions'));
    }

    /**
     * A method to test the run() method.
     */
    public function testRun(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $aConf['maintenance']['operationInterval'] = 60;
        // The DAL class is abstract: mock the one of the database in use
        $className = 'OX_Dal_Maintenance_Statistics_' . ucfirst(strtolower($GLOBALS['_MAX']['CONF']['database']['type']));

        // Test 1: Test with the bucket data not having been migrated,
        //         and ensure that the DAL calls to de-duplicate and
        //         reject conversions are not made

        // Set the controller class
        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        $oDal = $this->createPartialMock($className, ['manageConversions']);
        $oDal->expects($this->never())->method('manageConversions');
        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);

        // Set the controlling class' status and test
        $oManageConversions = new OX_Maintenance_Statistics_Task_ManageConversions();
        $oManageConversions->oController->updateIntermediate = false;
        $oManageConversions->run();

        // Test 2: Test with the bucket data having been migrated, and
        //         ensure that the DALL calls to de-duplicate and reject
        //         conversions are made correctly

        // Set the controller class
        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        $oDal = $this->createPartialMock($className, ['manageConversions']);
        $oDate = new Date('2008-09-08 16:59:59');
        $oDate->addSeconds(1);
        $oDal->expects($this->once())->method('manageConversions')->with($oDate, new Date('2008-09-08 17:59:59'));
        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);

        // Set the controlling class' status and test
        $oManageConversions = new OX_Maintenance_Statistics_Task_ManageConversions();
        $oManageConversions->oController->updateIntermediate = true;
        $oManageConversions->oController->oLastDateIntermediate = new Date('2008-09-08 16:59:59');
        $oManageConversions->oController->oUpdateIntermediateToDate = new Date('2008-09-08 17:59:59');
        $oManageConversions->run();

        TestEnv::restoreConfig();
    }
}
