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
use OA_DB;
use Date;
use OA_Dal_Maintenance_Common;
use RV;
use DataGenerator;
use TestEnv;

require_once RV_PATH . '/lib/RV.php';
require_once MAX_PATH . '/lib/OA.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Common.php';
require_once MAX_PATH . '/lib/pear/Date.php';
/**
 * A class for testing the non-DB specific OA_Dal_Maintenance_Common class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class CommonTest extends TestCase
{
    /**
     * A method to test the setProcessLastRunInfo() method.
     *
     * Requirements:
     * Test 1: Test with invalid data, and ensure false is returned.
     * Test 2: Test that basic information is logged correctly (use log_maintenance_forecasting
     *              table, as run_type info not needed).
     * Test 3: Test that bad table and column names return false.
     * Test 4: Test that run type information is logged correctly.
     */
    public function testSetProcessLastRunInfo(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();

        $oStartDate = new Date('2006-10-05 12:07:01');
        $oEndDate = new Date('2006-10-05 12:15:00');
        $oUpdateToDate = new Date('2006-10-05 11:59:59');

        $oDalMaintenanceCommon = new OA_Dal_Maintenance_Common();

        // Test 1
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            null,
            $oEndDate,
            $oUpdateToDate,
            $aConf['table']['log_maintenance_priority'],
            true,
        );
        $this->assertFalse((bool) $result);
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            $oStartDate,
            null,
            $oUpdateToDate,
            $aConf['table']['log_maintenance_priority'],
            true,
        );
        $this->assertFalse((bool) $result);
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            $oStartDate,
            $oEndDate,
            'foo',
            $aConf['table']['log_maintenance_priority'],
            true,
        );
        $this->assertFalse((bool) $result);
        $this->assertFalse((bool) $result);
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            $oStartDate,
            $oEndDate,
            $oUpdateToDate,
            $aConf['table']['log_maintenance_priority'],
            17,
        );
        $this->assertFalse((bool) $result);

        // Test 2
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            $oStartDate,
            $oEndDate,
            $oUpdateToDate,
            $aConf['table']['log_maintenance_forecasting'],
            true,
        );
        $this->assertTrue((bool) $result);
        $query = "
            SELECT
                log_maintenance_forecasting_id,
                start_run,
                end_run,
                operation_interval,
                duration,
                updated_to
            FROM
                " . $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aConf['table']['log_maintenance_forecasting'], true);
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals(1, $aRow['log_maintenance_forecasting_id']);
        $this->assertEquals('2006-10-05 12:07:01', $aRow['start_run']);
        $this->assertEquals('2006-10-05 12:15:00', $aRow['end_run']);
        $this->assertEquals($aConf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals((7 * 60) + 59, $aRow['duration']);
        $this->assertEquals('2006-10-05 11:59:59', $aRow['updated_to']);

        // Test 3
        RV::disableErrorHandling();
        $oDbh = OA_DB::singleton();
        $oDalMaintenanceCommon = new OA_Dal_Maintenance_Common();
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            $oStartDate,
            $oEndDate,
            $oUpdateToDate,
            'foo',
            true,
        );
        $this->assertFalse((bool) $result);
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            $oStartDate,
            $oEndDate,
            $oUpdateToDate,
            $aConf['table']['log_maintenance_priority'],
            true,
            'foo',
            1,
        );
        $this->assertFalse((bool) $result);
        RV::enableErrorHandling();

        // Test 4
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            $oStartDate,
            $oEndDate,
            $oUpdateToDate,
            $aConf['table']['log_maintenance_priority'],
            true,
            'run_type',
            0,
        );
        $result = $oDalMaintenanceCommon->setProcessLastRunInfo(
            $oStartDate,
            $oEndDate,
            $oUpdateToDate,
            $aConf['table']['log_maintenance_priority'],
            true,
            'run_type',
            1,
        );
        $this->assertTrue((bool) $result);
        $query = "
            SELECT
                log_maintenance_priority_id,
                start_run,
                end_run,
                operation_interval,
                duration,
                updated_to,
                run_type
            FROM
                " . $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aConf['table']['log_maintenance_priority'], true) . "
            WHERE
                log_maintenance_priority_id = 1";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals(1, $aRow['log_maintenance_priority_id']);
        $this->assertEquals('2006-10-05 12:07:01', $aRow['start_run']);
        $this->assertEquals('2006-10-05 12:15:00', $aRow['end_run']);
        $this->assertEquals($aConf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals((7 * 60) + 59, $aRow['duration']);
        $this->assertEquals('2006-10-05 11:59:59', $aRow['updated_to']);
        $this->assertEquals(0, $aRow['run_type']);
        $query = "
            SELECT
                log_maintenance_priority_id,
                start_run,
                end_run,
                operation_interval,
                duration,
                updated_to,
                run_type
            FROM
                " . $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aConf['table']['log_maintenance_priority'], true) . "
            WHERE
                log_maintenance_priority_id = 2";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals(2, $aRow['log_maintenance_priority_id']);
        $this->assertEquals('2006-10-05 12:07:01', $aRow['start_run']);
        $this->assertEquals('2006-10-05 12:15:00', $aRow['end_run']);
        $this->assertEquals($aConf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals((7 * 60) + 59, $aRow['duration']);
        $this->assertEquals('2006-10-05 11:59:59', $aRow['updated_to']);
        $this->assertEquals(1, $aRow['run_type']);
        $aCleanupTables = [$aConf['table']['log_maintenance_priority'], $aConf['table']['log_maintenance_forecasting'], $aConf['table']['log_maintenance_forecasting']];
        DataGenerator::cleanUp($aCleanupTables);
    }

    /**
     * A method to test the getProcessLastRunInfo() method.
     *
     * Requirements:
     * Test 1: Test with invalid data, and ensure false is returned.
     * Test 2: Test with no data in the database and ensure null is returned.
     * Test 3: Test with bad table and column names, and ensure false is returned.
     * Test 4: Test that the correct values are returned from data_ tables.
     * Test 5: Test that the correct values are returned from log_ tables.
     */
    public function testGetProcessLastRunInfo(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();

        $log_maintenance_priority = $aConf['table']['prefix'] . $aConf['table']['log_maintenance_priority'];
        $data_raw_ad_impression = $aConf['table']['prefix'] . $aConf['table']['data_raw_ad_impression'];

        $oDalMaintenanceCommon = new OA_Dal_Maintenance_Common();

        // Test 1
        $result = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            'foo',
            null,
            'start_run',
            [],
        );
        $this->assertFalse((bool) $result);
        $result = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            [],
            null,
            'start_run',
            'foo',
        );
        $this->assertFalse((bool) $result);

        // Test 2
        $result = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
        );
        $this->assertNull($result);
        $result = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            [],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertNull($result);

        // Test 3
        RV::disableErrorHandling();
        $result = $oDalMaintenanceCommon->getProcessLastRunInfo(
            'foo',
            [],
            null,
            'start_run',
            [],
        );
        $this->assertFalse((bool) $result);
        $result = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['foo'],
            null,
            'start_run',
            [],
        );
        $this->assertFalse((bool) $result);
        $result = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            [],
            null,
            'start_run',
            [
                'tableName' => 'foo',
                'type' => 'hour',
            ],
        );
        $this->assertFalse((bool) $result);
        RV::enableErrorHandling();

        // Test 4
        $query = "
            INSERT INTO
                " . $oDbh->quoteIdentifier($data_raw_ad_impression, true) . "
                (
                    date_time,
                    ad_id,
                    creative_id,
                    zone_id
                )
            VALUES
                (
                    '2006-10-06 08:53:42',
                    1,
                    1,
                    1
                )";
        $rows = $oDbh->exec($query);
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval'],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(1, count($aResult));
        $this->assertEquals('2006-10-06 07:59:59', $aResult['updated_to']);
        $query = "
            INSERT INTO
                " . $oDbh->quoteIdentifier($data_raw_ad_impression, true) . "
                (
                    date_time,
                    ad_id,
                    creative_id,
                    zone_id
                )
            VALUES
                (
                    '2006-10-06 09:53:42',
                    1,
                    1,
                    1
                )";
        $rows = $oDbh->exec($query);
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval'],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(1, count($aResult));
        $this->assertEquals('2006-10-06 07:59:59', $aResult['updated_to']);

        $aConf['maintenance']['operationInterval'] = 60;
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval'],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(1, count($aResult));
        $this->assertEquals('2006-10-06 07:59:59', $aResult['updated_to']);
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval'],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'oi',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(1, count($aResult));
        $this->assertEquals('2006-10-06 07:59:59', $aResult['updated_to']);

        $aConf['maintenance']['operationInterval'] = 30;
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval'],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(1, count($aResult));
        $this->assertEquals('2006-10-06 07:59:59', $aResult['updated_to']);
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval'],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'oi',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(1, count($aResult));
        $this->assertEquals('2006-10-06 08:29:59', $aResult['updated_to']);
        TestEnv::restoreConfig();
        TestEnv::restoreEnv();

        // Test 5
        $query = "
            INSERT INTO
                " . $oDbh->quoteIdentifier($log_maintenance_priority, true) . "
                (
                    start_run,
                    end_run,
                    operation_interval,
                    duration,
                    run_type,
                    updated_to
                )
            VALUES
                (
                    '2006-10-06 12:07:01',
                    '2006-10-06 12:10:01',
                    60,
                    180,
                    1,
                    '2006-10-06 11:59:59'
                )";
        $rows = $oDbh->exec($query);
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval', 'run_type'],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals('2006-10-06 11:59:59', $aResult['updated_to']);
        $this->assertEquals(60, $aResult['operation_interval']);
        $this->assertEquals(1, $aResult['run_type']);
        $query = "
            INSERT INTO
                " . $oDbh->quoteIdentifier($log_maintenance_priority, true) . "
                (
                    start_run,
                    end_run,
                    operation_interval,
                    duration,
                    run_type,
                    updated_to
                )
            VALUES
                (
                    '2006-10-06 11:07:01',
                    '2006-10-06 11:10:01',
                    60,
                    180,
                    0,
                    '2006-10-06 20:59:59'
                )";
        $rows = $oDbh->exec($query);
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval', 'run_type'],
            null,
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals('2006-10-06 11:59:59', $aResult['updated_to']);
        $this->assertEquals(60, $aResult['operation_interval']);
        $this->assertEquals(1, $aResult['run_type']);
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval', 'run_type'],
            null,
            'updated_to',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals('2006-10-06 20:59:59', $aResult['updated_to']);
        $this->assertEquals(60, $aResult['operation_interval']);
        $this->assertEquals(0, $aResult['run_type']);
        $aResult = $oDalMaintenanceCommon->getProcessLastRunInfo(
            $aConf['table']['log_maintenance_priority'],
            ['operation_interval', 'run_type'],
            'WHERE run_type = 0',
            'start_run',
            [
                'tableName' => $aConf['table']['data_raw_ad_impression'],
                'type' => 'hour',
            ],
        );
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals('2006-10-06 20:59:59', $aResult['updated_to']);
        $this->assertEquals(60, $aResult['operation_interval']);
        $this->assertEquals(0, $aResult['run_type']);
        TestEnv::restoreEnv();
    }

    /**
     * A method to test the getAllDeliveryLimitationsByTypeId() method.
     *
     * Requirements:
     * Test 1:  Test for ad limitations with no data, and ensure null returned
     * Test 2:  Test for channel limitations with no data, and ensure null returned
     * Test 3:  Test with an ad limitation for an ad, but with a different ad id, and
     *          ensure null returned
     * Test 4:  Test with an ad limitation, but with a channel id, and ensure null
     *          returned
     * Test 5:  Test with an ad limitation, but with a bad $type, and ensure null
     *          returned
     * Test 6:  Test with an ad limitation, and ensure values returned
     * Test 7:  Test with a channel limitation, but with an ad id, and ensure null
     *          returned
     * Test 8:  Test with a channel limitation, but with a different channel id, and
     *          ensure null returned
     * Test 9:  Test with a channel limitation, but with a bad $type, and ensure null
     *          returned
     * Test 10: Test with a channel limitation, and ensure values returned
     */
    public function testGetAllDeliveryLimitationsByTypeId(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();

        $oDalMaintenanceCommon = new OA_Dal_Maintenance_Common();

        // Test 1
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(1, 'ad');
        $this->assertNull($aResult);

        // Test 2
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(1, 'channel');
        $this->assertNull($aResult);

        $table = $aConf['table']['prefix'] . $aConf['table']['acls'];
        $query = "
            INSERT INTO
                " . $oDbh->quoteIdentifier($table, true) . "
                (
                    bannerid,
                    logical,
                    type,
                    comparison,
                    data,
                    executionorder
                )
            VALUES
                (?, ?, ?, ?, ?, ?)";
        $aTypes = [
            'integer',
            'text',
            'text',
            'text',
            'text',
            'integer',
        ];
        $st = $oDbh->prepare($query, $aTypes, MDB2_PREPARE_MANIP);
        $aData = [
            3,
            'and',
            'Time:Date',
            '!=',
            '2005-05-25',
            0,
        ];
        $rows = $st->execute($aData);
        $aData = [
            3,
            'and',
            'Geo:Country',
            '==',
            'GB',
            1,
        ];
        $rows = $st->execute($aData);

        // Test 3
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(1, 'ad');
        $this->assertNull($aResult);

        // Test 4
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(1, 'channel');
        $this->assertNull($aResult);

        // Test 5
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(3, 'foo');
        $this->assertNull($aResult);

        // Test 6
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(3, 'ad');
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals(6, count($aResult[0]));
        $this->assertEquals(3, $aResult[0]['ad_id']);
        $this->assertEquals('and', $aResult[0]['logical']);
        $this->assertEquals('Time:Date', $aResult[0]['type']);
        $this->assertEquals('!=', $aResult[0]['comparison']);
        $this->assertEquals('2005-05-25', $aResult[0]['data']);
        $this->assertEquals(0, $aResult[0]['executionorder']);
        $this->assertEquals(6, count($aResult[1]));
        $this->assertEquals(3, $aResult[1]['ad_id']);
        $this->assertEquals('and', $aResult[1]['logical']);
        $this->assertEquals('Geo:Country', $aResult[1]['type']);
        $this->assertEquals('==', $aResult[1]['comparison']);
        $this->assertEquals('GB', $aResult[1]['data']);
        $this->assertEquals(1, $aResult[1]['executionorder']);

        $aCleanupTables = [$aConf['table']['acls']];
        foreach ($aCleanupTables as $table) {
            $query = "DELETE FROM {$aConf['table']['prefix']}$table";
            $oDbh->exec($query);
            DataGenerator::resetSequence($table);
        }

        TestEnv::restoreEnv();

        $table = $aConf['table']['prefix'] . $aConf['table']['acls_channel'];
        $query = "
            INSERT INTO
                " . $oDbh->quoteIdentifier($table, true) . "
                (
                    channelid,
                    logical,
                    type,
                    comparison,
                    data,
                    executionorder
                )
            VALUES
                (?, ?, ?, ?, ?, ?)";
        $aTypes = [
            'integer',
            'text',
            'text',
            'text',
            'text',
            'integer',
        ];
        $st = $oDbh->prepare($query, $aTypes, MDB2_PREPARE_MANIP);
        $aData = [
            3,
            'and',
            'Time:Date',
            '!=',
            '2005-05-25',
            0,
        ];
        $rows = $st->execute($aData);
        $aData = [
            3,
            'and',
            'Geo:Country',
            '==',
            'GB',
            1,
        ];
        $rows = $st->execute($aData);

        // Test 7
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(1, 'ad');
        $this->assertNull($aResult);

        // Test 8
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(1, 'channel');
        $this->assertNull($aResult);

        // Test 9
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(3, 'foo');
        $this->assertNull($aResult);

        // Test 10
        $aResult = $oDalMaintenanceCommon->getAllDeliveryLimitationsByTypeId(3, 'channel');
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals(6, count($aResult[0]));
        $this->assertEquals(3, $aResult[0]['ad_id']);
        $this->assertEquals('and', $aResult[0]['logical']);
        $this->assertEquals('Time:Date', $aResult[0]['type']);
        $this->assertEquals('!=', $aResult[0]['comparison']);
        $this->assertEquals('2005-05-25', $aResult[0]['data']);
        $this->assertEquals(0, $aResult[0]['executionorder']);
        $this->assertEquals(6, count($aResult[1]));
        $this->assertEquals(3, $aResult[1]['ad_id']);
        $this->assertEquals('and', $aResult[1]['logical']);
        $this->assertEquals('Geo:Country', $aResult[1]['type']);
        $this->assertEquals('==', $aResult[1]['comparison']);
        $this->assertEquals('GB', $aResult[1]['data']);
        $this->assertEquals(1, $aResult[1]['executionorder']);

        $aCleanupTables = [$aConf['table']['acls_channel']];
        foreach ($aCleanupTables as $table) {
            $query = "DELETE FROM {$aConf['table']['prefix']}$table";
            $oDbh->exec($query);
            DataGenerator::resetSequence($table);
        }
    }
}
