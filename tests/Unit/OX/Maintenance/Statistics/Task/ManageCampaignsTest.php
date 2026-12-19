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
use OX_Maintenance_Statistics_Task_ManageCampaigns;
use OA_ServiceLocator;
use Date;
use OX_Dal_Maintenance_Statistics;
use OX_Maintenance_Statistics;

require_once MAX_PATH . '/lib/OA/ServiceLocator.php';
require_once LIB_PATH . '/Dal/Maintenance/Statistics.php';
require_once LIB_PATH . '/Maintenance/Statistics.php';
require_once LIB_PATH . '/Maintenance/Statistics/Task/ManageCampaigns.php';
/**
 * A class for testing the OX_Maintenance_Statistics_Task_ManageCampaigns class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtsdb')]
class ManageCampaignsTest extends TestCase
{
    /**
     * Test the creation of the class.
     */
    public function testCreate(): void
    {
        $oManageCampaigns = new OX_Maintenance_Statistics_Task_ManageCampaigns();
        $this->assertTrue(is_a($oManageCampaigns, 'OX_Maintenance_Statistics_Task_ManageCampaigns'));
    }

    /**
     * A method to test the run() method.
     */
    public function testRun(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();

        // Register the current date/time
        $oDateNow = new Date();
        $oServiceLocator->register('now', $oDateNow);
        $oDal = $this->createMock(OX_Dal_Maintenance_Statistics::class);
        $oDal->expects($this->never())->method('manageCampaigns');
        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);
        // Set the controller class
        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        // Test
        $oManageCampaigns = new OX_Maintenance_Statistics_Task_ManageCampaigns();
        $oManageCampaigns->oController->updateIntermediate = false;
        $oManageCampaigns->run();

        // Register the current date/time
        $oDateNow = new Date();
        $oServiceLocator->register('now', $oDateNow);
        $oDal = $this->createMock(OX_Dal_Maintenance_Statistics::class);
        $oDal->expects($this->once())->method('manageCampaigns')->with($oDateNow);
        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);
        // Set the controller class
        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        // Test
        $oManageCampaigns = new OX_Maintenance_Statistics_Task_ManageCampaigns();
        $oManageCampaigns->oController->updateIntermediate = true;
        $oManageCampaigns->run();
    }
}
