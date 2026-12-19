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

namespace RV\Tests\Integration\OA\Dal\Maintenance;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use TestEnv;
use OA_DB;
use OA_Dal_Maintenance_Priority;
use Date;
use DataGenerator;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Priority.php';
// pgsql execution time before refactor: 103.68s
// pgsql execution time after refactor: 55.232s
/**
 * A class for testing the non-DB specific OA_Dal_Maintenance_Priority class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Priority_MaintenancePriorityLastRunInfoTest extends TestCase
{
    /**
     * Method to test the setMaintenancePriorityLastRunInfo method.
     *
     * Requirements:
     * Test 1: Test with no data in the database, ensure data is correctly stored.
     * Test 2: Test with previous test data in the database, ensure data is correctly stored.
     */
    public function testSetMaintenancePriorityLastRunInfo(): void
    {
        // Test relies on transaction numbers, so ensure fresh database used
        TestEnv::restoreEnv('dropTmpTables');

        $conf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();
        $oMaxDalMaintenance = new OA_Dal_Maintenance_Priority();

        // Test 1
        $oStartDate = new Date('2005-06-21 15:00:01');
        $oEndDate = new Date('2005-06-21 15:01:01');
        $oUpdatedTo = new Date('2005-06-21 15:59:59');
        $result = $oMaxDalMaintenance->setMaintenancePriorityLastRunInfo($oStartDate, $oEndDate, $oUpdatedTo, DAL_PRIORITY_UPDATE_ECPM);
        $this->assertEquals(1, $result);
        $query = "
            SELECT
                start_run,
                end_run,
                operation_interval,
                duration,
                run_type,
                updated_to
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['log_maintenance_priority'], true) . "
            WHERE
                log_maintenance_priority_id = 1";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals('2005-06-21 15:00:01', $aRow['start_run']);
        $this->assertEquals('2005-06-21 15:01:01', $aRow['end_run']);
        $this->assertEquals($conf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals(60, $aRow['duration']);
        $this->assertEquals(DAL_PRIORITY_UPDATE_ECPM, $aRow['run_type']);
        $this->assertEquals('2005-06-21 15:59:59', $aRow['updated_to']);

        // Test 2
        $oStartDate = new Date('2005-06-21 16:00:01');
        $oEndDate = new Date('2005-06-21 16:01:06');
        $oUpdatedTo = new Date('2005-06-21 16:59:59');
        $result = $oMaxDalMaintenance->setMaintenancePriorityLastRunInfo($oStartDate, $oEndDate, $oUpdatedTo, DAL_PRIORITY_UPDATE_PRIORITY_COMPENSATION);
        $this->assertEquals(1, $result);
        $query = "
            SELECT
                start_run,
                end_run,
                operation_interval,
                duration,
                run_type,
                updated_to
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['log_maintenance_priority'], true) . "
            WHERE
                log_maintenance_priority_id = 1";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals('2005-06-21 15:00:01', $aRow['start_run']);
        $this->assertEquals('2005-06-21 15:01:01', $aRow['end_run']);
        $this->assertEquals($conf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals(60, $aRow['duration']);
        $this->assertEquals(DAL_PRIORITY_UPDATE_ECPM, $aRow['run_type']);
        $this->assertEquals('2005-06-21 15:59:59', $aRow['updated_to']);
        $query = "
            SELECT
                start_run,
                end_run,
                operation_interval,
                duration,
                run_type,
                updated_to
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['log_maintenance_priority'], true) . "
            WHERE
                log_maintenance_priority_id = 2";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals('2005-06-21 16:00:01', $aRow['start_run']);
        $this->assertEquals('2005-06-21 16:01:06', $aRow['end_run']);
        $this->assertEquals($conf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals(65, $aRow['duration']);
        $this->assertEquals(DAL_PRIORITY_UPDATE_PRIORITY_COMPENSATION, $aRow['run_type']);
        $this->assertEquals('2005-06-21 16:59:59', $aRow['updated_to']);

        DataGenerator::cleanUp(['log_maintenance_priority']);
    }

    /**
     * Method to test the getMaintenancePriorityLastRunInfo method.
     *
     * Requirements:
     * Test 1: Test correct results are returned with no data.
     * Test 2: Test correct results are returned with single data entry.
     * Test 3: Test correct results are returned with multiple data entries.
     * Test 4: Test correct results are returned with multiple run types.
     */
    public function testGetMaintenancePriorityLastRunInfo(): void
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();
        $oMaxDalMaintenance = new OA_Dal_Maintenance_Priority();

        // Test 1
        $result = $oMaxDalMaintenance->getMaintenancePriorityLastRunInfo(DAL_PRIORITY_UPDATE_ECPM);
        $this->assertFalse((bool) $result);

        // Test 2
        $oStartDate = new Date('2005-06-21 15:00:01');
        $oEndDate = new Date('2005-06-21 15:01:01');
        $oUpdatedTo = new Date('2005-06-21 15:59:59');
        $oMaxDalMaintenance->setMaintenancePriorityLastRunInfo($oStartDate, $oEndDate, $oUpdatedTo, DAL_PRIORITY_UPDATE_ECPM);
        $result = $oMaxDalMaintenance->getMaintenancePriorityLastRunInfo(DAL_PRIORITY_UPDATE_ECPM);
        $this->assertTrue(is_array($result));
        $this->assertEquals('2005-06-21 15:59:59', $result['updated_to']);
        $this->assertEquals($conf['maintenance']['operationInterval'], $result['operation_interval']);

        // Test 3
        $oStartDate = new Date('2005-06-21 14:00:01');
        $oEndDate = new Date('2005-06-21 14:01:01');
        $oUpdatedTo = new Date('2005-06-21 14:59:59');
        $oMaxDalMaintenance->setMaintenancePriorityLastRunInfo($oStartDate, $oEndDate, $oUpdatedTo, DAL_PRIORITY_UPDATE_ECPM);
        $result = $oMaxDalMaintenance->getMaintenancePriorityLastRunInfo(DAL_PRIORITY_UPDATE_ECPM);
        $this->assertTrue(is_array($result));
        $this->assertEquals('2005-06-21 15:59:59', $result['updated_to']);
        $this->assertEquals($conf['maintenance']['operationInterval'], $result['operation_interval']);
        $oStartDate = new Date('2005-06-21 16:00:01');
        $oEndDate = new Date('2005-06-21 16:01:01');
        $oUpdatedTo = new Date('2005-06-21 16:59:59');
        $oMaxDalMaintenance->setMaintenancePriorityLastRunInfo($oStartDate, $oEndDate, $oUpdatedTo, DAL_PRIORITY_UPDATE_ECPM);
        $result = $oMaxDalMaintenance->getMaintenancePriorityLastRunInfo(DAL_PRIORITY_UPDATE_ECPM);
        $this->assertTrue(is_array($result));
        $this->assertEquals('2005-06-21 16:59:59', $result['updated_to']);
        $this->assertEquals($conf['maintenance']['operationInterval'], $result['operation_interval']);

        // Test 4
        $result = $oMaxDalMaintenance->getMaintenancePriorityLastRunInfo(DAL_PRIORITY_UPDATE_PRIORITY_COMPENSATION);
        $this->assertFalse((bool) $result);
        DataGenerator::cleanUp(['log_maintenance_priority']);
    }
}
