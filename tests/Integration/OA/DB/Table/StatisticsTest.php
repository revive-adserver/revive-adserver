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
use OA_DB_Table_Statistics;
use RV;
use OA_DB_Table;
use TestEnv;

require_once MAX_PATH . '/lib/OA/DB.php';
require_once MAX_PATH . '/lib/OA/DB/Table/Statistics.php';
/**
 * A class for testing the OA_DB_Table_Statistics class.
 *
 * @package    OpenXDB
 * @subpackage TestSuite
 */
#[Group('tbl')]
class StatisticsTest extends TestCase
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
        $oTable = $this->createPartialMock(OA_DB_Table_Statistics::class, ['_getDbConnection']);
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
     * Requirements:
     * Test 1: Test that all MPE temporary tables can be created and dropped.
     */
    public function testAllMaintenanceStatisticsTables(): void
    {
        $tmpTables = [
            'tmp_ad_impression',
            'tmp_ad_click',
            'tmp_tracker_impression_ad_impression_connection',
            'tmp_tracker_impression_ad_click_connection',
            'tmp_ad_connection',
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
        $oTable = OA_DB_Table_Statistics::singleton();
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
