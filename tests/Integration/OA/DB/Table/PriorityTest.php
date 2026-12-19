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

namespace RV\Tests\Integration\OA\DB\Table;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_DB;
use OA_DB_Table_Priority;
use RV;
use OA_DB_Table;
use TestEnv;

require_once MAX_PATH . '/lib/OA/DB.php';
require_once MAX_PATH . '/lib/OA/DB/Table/Priority.php';
/**
 * A class for testing the OA_DB_Table_Priority class.
 *
 * @package    OpenXDB
 * @subpackage TestSuite
 */
#[Group('tbl')]
class PriorityTest extends TestCase
{
    /**
     * Method to test the singleton method.
     *
     * Requirements:
     * Test 1: Test that only one instance of the class is created.
     */
    public function testSingleton(): void
    {
        $oDbh = $this->createMock(OA_DB::class);
        $oTable = $this->createPartialMock(OA_DB_Table_Priority::class, ['_getDbConnection']);
        $oTable->method('_getDbConnection')->willReturn($oDbh);

        // Test 1
        $oTable1 = $oTable->singleton();
        $oTable2 = $oTable->singleton();
        $this->assertEquals($oTable1, $oTable2);

        // Ensure the singleton is destroyed
        $oTable1->destroy();
    }

    /**
     * Tests creating/dropping all of the MPE temporary tables.
     *
     * Note that testing for the existence of temporary tables is done via
     * SELECT statements, as some databases (e.g. MySQL) do not allow
     * temporary tables to be seen via any administrative commands.
     *
     * Requirements:
     * Test 1: Test that all MPE temporary tables can be created and dropped.
     */
    public function testAllMaintenancePriorityTables(): void
    {
        $tmpTables = [
            'tmp_ad_required_impression',
            'tmp_ad_zone_impression',
        ];

        // Test 1
        $conf = &$GLOBALS['_MAX']['CONF'];
        $conf['table']['prefix'] = '';
        $oDbh = OA_DB::singleton();
        foreach ($tmpTables as $tableName) {
            $query = "SELECT * FROM $tableName";
            RV::disableErrorHandling();
            $result = $oDbh->query($query);
            RV::enableErrorHandling();
            $this->assertEquals('mdb2_error', strtolower($result::class));
        }
        $oTable = OA_DB_Table_Priority::singleton();
        foreach ($tmpTables as $tableName) {
            $oTable->createTable($tableName);
        }
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        foreach ($tmpTables as $tableName) {
            // Test that the table has been created
            $query = "SELECT * FROM $tableName";
            $result = $oDbh->query($query);
            $this->assertTrue((bool) $result);
            // Test that the table can be dropped
            // Use a different query to overcome MDB2 query buffering
            $query = "SELECT foo FROM $tableName";
            RV::disableErrorHandling();
            $result = $oDbh->query($query);
            RV::enableErrorHandling();
            $this->assertEquals('mdb2_error', strtolower($result::class));
        }

        // Restore the testing environment
        TestEnv::restoreEnv();
    }
}
