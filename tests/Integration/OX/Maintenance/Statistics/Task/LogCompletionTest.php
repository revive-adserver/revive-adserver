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

namespace RV\Tests\Integration\OX\Maintenance\Statistics\Task;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Maintenance_Statistics_Task_LogCompletion;
use TestEnv;
use OA_DB_Table_Core;
use OA_DB;
use OA_ServiceLocator;
use Date;
use OX_Maintenance_Statistics;

require_once LIB_PATH . '/Maintenance/Statistics.php';
require_once LIB_PATH . '/Maintenance/Statistics/Task/LogCompletion.php';
require_once MAX_PATH . '/lib/OA/ServiceLocator.php';
require_once MAX_PATH . '/lib/pear/Date.php';
/**
 * A class for testing the OX_Maintenance_Statistics_Task_LogCompletion class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mts')]
class LogCompletionTest extends TestCase
{
    /**
     * Test the creation of the class.
     */
    public function testCreate(): void
    {
        $oLogCompletion = new OX_Maintenance_Statistics_Task_LogCompletion();
        $this->assertTrue(is_a($oLogCompletion, 'OX_Maintenance_Statistics_Task_LogCompletion'));
    }

    /**
     * A method to test the run() method.
     */
    public function testRun(): void
    {
        // Reset the testing environment
        TestEnv::restoreEnv();

        $aConf = &$GLOBALS['_MAX']['CONF'];
        $oTable = OA_DB_Table_Core::singleton();
        $oDbh = OA_DB::singleton();
        $oServiceLocator = OA_ServiceLocator::instance();

        $oNow = new Date('2004-06-06 18:10:00');
        $oServiceLocator->register('now', $oNow);
        // Create and register a new OX_Maintenance_Statistics object
        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        // Create a new OX_Maintenance_Statistics_Task_LogCompletion object
        $oLogCompletion = new OX_Maintenance_Statistics_Task_LogCompletion();

        // Set some of the object's variables, and log
        $oLogCompletion->oController->updateIntermediate = true;
        $oLogCompletion->oController->oUpdateIntermediateToDate = new Date('2004-06-06 17:59:59');
        $oLogCompletion->oController->updateFinal = false;
        $oLogCompletion->oController->oUpdateFinalToDate = null;
        $oEnd = new Date('2004-06-06 18:12:00');
        $oLogCompletion->run($oEnd);
        // Test
        $query = "
            SELECT
                *
            FROM
                " . $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aConf['table']['log_maintenance_statistics'], true) . "
            WHERE
                adserver_run_type = 0";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals('2004-06-06 18:10:00', $aRow['start_run']);
        $this->assertEquals('2004-06-06 18:12:00', $aRow['end_run']);
        $this->assertEquals(120, $aRow['duration']);
        $this->assertEquals('2004-06-06 17:59:59', $aRow['updated_to']);
        // Set some of the object's variables, and log
        $oLogCompletion->oController->updateIntermediate = false;
        $oLogCompletion->oController->oUpdateIntermediateToDate = null;
        $oLogCompletion->oController->updateFinal = true;
        $oLogCompletion->oController->oUpdateFinalToDate = new Date('2004-06-06 17:59:59');
        $oEnd = new Date('2004-06-06 18:13:00');
        $oLogCompletion->run($oEnd);
        // Test
        $query = "
            SELECT
                *
            FROM
                " . $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aConf['table']['log_maintenance_statistics'], true) . "
            WHERE
                adserver_run_type = 1";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals('2004-06-06 18:10:00', $aRow['start_run']);
        $this->assertEquals('2004-06-06 18:13:00', $aRow['end_run']);
        $this->assertEquals(180, $aRow['duration']);
        $this->assertEquals('2004-06-06 17:59:59', $aRow['updated_to']);
        // Set some of the object's variables, and log
        $oLogCompletion->oController->updateIntermediate = true;
        $oLogCompletion->oController->oUpdateIntermediateToDate = new Date('2004-06-06 17:59:59');
        $oLogCompletion->oController->updateFinal = true;
        $oLogCompletion->oController->oUpdateFinalToDate = new Date('2004-06-06 17:59:59');
        $oEnd = new Date('2004-06-06 18:14:00');
        $oLogCompletion->run($oEnd);
        // Test
        $query = "
            SELECT
                *
            FROM
                " . $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aConf['table']['log_maintenance_statistics'], true) . "
            WHERE
                adserver_run_type = 2";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals('2004-06-06 18:10:00', $aRow['start_run']);
        $this->assertEquals('2004-06-06 18:14:00', $aRow['end_run']);
        $this->assertEquals(240, $aRow['duration']);
        $this->assertEquals('2004-06-06 17:59:59', $aRow['updated_to']);

        // Reset the testing environment
        TestEnv::restoreEnv();
    }

    /**
     * Method to test the testSetMaintenanceStatisticsRunReport method.
     *
     * Requirements:
     * Test 1: Test two writes to reports.
     */
    public function testSetMaintenanceStatisticsRunReport(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();

        // Create a new OX_Maintenance_Statistics_Task_LogCompletion object
        $oLogCompletion = new OX_Maintenance_Statistics_Task_LogCompletion();

        // Test 1
        $report = 'Maintenance run has finished :: Maintenance will run again at XYZ.';
        $oLogCompletion->_setMaintenanceStatisticsRunReport($report);

        $query = "
            SELECT
                timestamp,
                usertype,
                userid,
                action,
                object,
                details
            FROM
                " . $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aConf['table']['userlog'], true) . "
            WHERE
                userlogid = 1";

        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals(phpAds_userMaintenance, $aRow['usertype']);
        $this->assertEquals('0', $aRow['userid']);
        $this->assertEquals(phpAds_actionBatchStatistics, $aRow['action']);
        $this->assertEquals('0', $aRow['object']);
        $this->assertEquals($report, $aRow['details']);

        $report = '2nd Maintenance run has finished :: Maintenance will run again at XYZ.';
        $oLogCompletion->_setMaintenanceStatisticsRunReport($report);

        $query = "
            SELECT
                timestamp,
                usertype,
                userid,
                action,
                object,
                details
            FROM
                " . $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aConf['table']['userlog'], true) . "
            WHERE
                userlogid = 2";

        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals(phpAds_userMaintenance, $aRow['usertype']);
        $this->assertEquals('0', $aRow['userid']);
        $this->assertEquals(phpAds_actionBatchStatistics, $aRow['action']);
        $this->assertEquals('0', $aRow['object']);
        $this->assertEquals($report, $aRow['details']);

        TestEnv::restoreEnv();
    }
}
