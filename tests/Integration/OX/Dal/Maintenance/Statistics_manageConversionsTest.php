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

namespace RV\Tests\Integration\OX\Dal\Maintenance;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Dal;
use DataGenerator;
use OA_DB;
use OX_Dal_Maintenance_Statistics_Factory;
use Date;
use TestEnv;

require_once LIB_PATH . '/Dal/Maintenance/Statistics/Factory.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the manageConversions() method of the
 * DB agnostic OX_Dal_Maintenance_Statistics class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Statistics_manageConversionsTest extends TestCase
{
    protected function tearDown(): void
    {
        // The tests expect the data tables to be empty when they start
        TestEnv::restoreEnv();

        parent::tearDown();
    }

    /**
     * The method to test the manageConversions() method.
     */
    public function testManageConversions(): void
    {
        // Test 0: Test that there is no data in the data_intermediate_ad table
        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(0, $rows);

        // Insert a variable tracker with no special purpose
        // Hacks the DB_DataObject so that the DataGenerator will not override
        // the NULL value that should be inserted into the database with an
        // auto generated value...
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->defaultValues['purpose'] = OX_DATAOBJECT_NULL;
        $variableId1 = DataGenerator::generateOne($doVariables);

        // Insert a basket value variable tracker
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->purpose = 'basket_value';
        $variableId2 = DataGenerator::generateOne($doVariables);

        // Insert a number of items variable tracker
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->purpose = 'num_items';
        $variableId3 = DataGenerator::generateOne($doVariables);

        // Test 1: Test with no data
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();

        $oFactory = new OX_Dal_Maintenance_Statistics_Factory();
        $oDalMaintenanceStatistics = $oFactory->factory();

        // Test 1
        $oStart = new Date('2004-06-06 12:00:00');
        $oEnd = new Date('2004-06-06 12:59:59');
        $oDalMaintenanceStatistics->manageConversions($oStart, $oEnd);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(0, $rows);

        // Test 2: Test with data that is outside the range to manage
        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->server_raw_tracker_impression_id = 1;
        $doData_intermediate_ad_connection->server_raw_ip = 'singleDB';
        $doData_intermediate_ad_connection->tracker_date_time = '2004-06-06 11:10:00';
        $doData_intermediate_ad_connection->connection_date_time = '2004-06-06 11:05:00';
        $doData_intermediate_ad_connection->tracker_id = 500;
        $doData_intermediate_ad_connection->ad_id = 600;
        $doData_intermediate_ad_connection->zone_id = 100;
        $doData_intermediate_ad_connection->tracker_ip_address = '127.0.0.1';
        $doData_intermediate_ad_connection->connection_action = MAX_CONNECTION_AD_CLICK;
        $doData_intermediate_ad_connection->connection_window = 3600;
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
        $doData_intermediate_ad_connection->inside_window = 1;
        $connectionId1 = DataGenerator::generateOne($doData_intermediate_ad_connection);

        $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
        $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $connectionId1;
        $doData_intermediate_ad_variable_value->tracker_variable_id = $variableId1;
        $doData_intermediate_ad_variable_value->value = '12345';
        DataGenerator::generateOne($doData_intermediate_ad_variable_value);

        $oStart = new Date('2004-06-06 12:00:00');
        $oEnd = new Date('2004-06-06 12:59:59');
        $oDalMaintenanceStatistics->manageConversions($oStart, $oEnd);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(0, $rows);

        // Test 3: Test with data that is inside the range to manage,
        //         but with no corresponding data_intermediate_ad rows
        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->server_raw_tracker_impression_id = 2;
        $doData_intermediate_ad_connection->server_raw_ip = 'singleDB';
        $doData_intermediate_ad_connection->tracker_date_time = '2004-06-06 12:10:00';
        $doData_intermediate_ad_connection->connection_date_time = '2004-06-06 12:05:00';
        $doData_intermediate_ad_connection->tracker_id = 500;
        $doData_intermediate_ad_connection->ad_id = 600;
        $doData_intermediate_ad_connection->zone_id = 100;
        $doData_intermediate_ad_connection->tracker_ip_address = '127.0.0.1';
        $doData_intermediate_ad_connection->connection_action = MAX_CONNECTION_AD_CLICK;
        $doData_intermediate_ad_connection->connection_window = 3600;
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
        $doData_intermediate_ad_connection->inside_window = 1;
        $connectionId2 = DataGenerator::generateOne($doData_intermediate_ad_connection);

        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->server_raw_tracker_impression_id = 3;
        $doData_intermediate_ad_connection->server_raw_ip = 'singleDB';
        $doData_intermediate_ad_connection->tracker_date_time = '2004-06-06 12:15:00';
        $doData_intermediate_ad_connection->connection_date_time = '2004-06-06 12:10:00';
        $doData_intermediate_ad_connection->tracker_id = 500;
        $doData_intermediate_ad_connection->ad_id = 600;
        $doData_intermediate_ad_connection->zone_id = 100;
        $doData_intermediate_ad_connection->tracker_ip_address = '127.0.0.1';
        $doData_intermediate_ad_connection->connection_action = MAX_CONNECTION_AD_CLICK;
        $doData_intermediate_ad_connection->connection_window = 3600;
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
        $doData_intermediate_ad_connection->inside_window = 1;
        $connectionId3 = DataGenerator::generateOne($doData_intermediate_ad_connection);

        $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
        $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $connectionId3;
        $doData_intermediate_ad_variable_value->tracker_variable_id = $variableId1;
        $doData_intermediate_ad_variable_value->value = 'foo';
        DataGenerator::generateOne($doData_intermediate_ad_variable_value);

        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->server_raw_tracker_impression_id = 4;
        $doData_intermediate_ad_connection->server_raw_ip = 'singleDB';
        $doData_intermediate_ad_connection->tracker_date_time = '2004-06-06 12:15:00';
        $doData_intermediate_ad_connection->connection_date_time = '2004-06-06 12:10:00';
        $doData_intermediate_ad_connection->tracker_id = 500;
        $doData_intermediate_ad_connection->ad_id = 600;
        $doData_intermediate_ad_connection->zone_id = 100;
        $doData_intermediate_ad_connection->tracker_ip_address = '127.0.0.1';
        $doData_intermediate_ad_connection->connection_action = MAX_CONNECTION_AD_CLICK;
        $doData_intermediate_ad_connection->connection_window = 3600;
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
        $doData_intermediate_ad_connection->inside_window = 1;
        $connectionId4 = DataGenerator::generateOne($doData_intermediate_ad_connection);

        $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
        $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $connectionId4;
        $doData_intermediate_ad_variable_value->tracker_variable_id = $variableId2;
        $doData_intermediate_ad_variable_value->value = '15.67';
        DataGenerator::generateOne($doData_intermediate_ad_variable_value);

        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->server_raw_tracker_impression_id = 5;
        $doData_intermediate_ad_connection->server_raw_ip = 'singleDB';
        $doData_intermediate_ad_connection->tracker_date_time = '2004-06-06 12:15:00';
        $doData_intermediate_ad_connection->connection_date_time = '2004-06-06 12:10:00';
        $doData_intermediate_ad_connection->tracker_id = 501;
        $doData_intermediate_ad_connection->ad_id = 601;
        $doData_intermediate_ad_connection->zone_id = 101;
        $doData_intermediate_ad_connection->tracker_ip_address = '127.0.0.1';
        $doData_intermediate_ad_connection->connection_action = MAX_CONNECTION_AD_CLICK;
        $doData_intermediate_ad_connection->connection_window = 3600;
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
        $doData_intermediate_ad_connection->inside_window = 1;
        $connectionId5 = DataGenerator::generateOne($doData_intermediate_ad_connection);

        $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
        $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $connectionId5;
        $doData_intermediate_ad_variable_value->tracker_variable_id = $variableId3;
        $doData_intermediate_ad_variable_value->value = '37';
        DataGenerator::generateOne($doData_intermediate_ad_variable_value);

        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->server_raw_tracker_impression_id = 6;
        $doData_intermediate_ad_connection->server_raw_ip = 'singleDB';
        $doData_intermediate_ad_connection->tracker_date_time = '2004-06-06 12:15:00';
        $doData_intermediate_ad_connection->connection_date_time = '2004-06-06 12:10:00';
        $doData_intermediate_ad_connection->tracker_id = 500;
        $doData_intermediate_ad_connection->ad_id = 600;
        $doData_intermediate_ad_connection->zone_id = 100;
        $doData_intermediate_ad_connection->tracker_ip_address = '127.0.0.1';
        $doData_intermediate_ad_connection->connection_action = MAX_CONNECTION_AD_CLICK;
        $doData_intermediate_ad_connection->connection_window = 3600;
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
        $doData_intermediate_ad_connection->inside_window = 1;
        $connectionId6 = DataGenerator::generateOne($doData_intermediate_ad_connection);

        $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
        $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $connectionId6;
        $doData_intermediate_ad_variable_value->tracker_variable_id = $variableId2;
        $doData_intermediate_ad_variable_value->value = '20';
        DataGenerator::generateOne($doData_intermediate_ad_variable_value);

        $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
        $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $connectionId6;
        $doData_intermediate_ad_variable_value->tracker_variable_id = $variableId3;
        $doData_intermediate_ad_variable_value->value = '3';
        DataGenerator::generateOne($doData_intermediate_ad_variable_value);

        $oStart = new Date('2004-06-06 12:00:00');
        $oEnd = new Date('2004-06-06 12:59:59');
        $oDalMaintenanceStatistics->manageConversions($oStart, $oEnd);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(2, $rows);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->ad_id = 600;
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(1, $rows);
        $doData_intermediate_ad->fetch();
        $this->assertEquals('2004-06-06 12:00:00', $doData_intermediate_ad->date_time);
        $this->assertEquals(60, $doData_intermediate_ad->operation_interval);
        $this->assertEquals(12, $doData_intermediate_ad->operation_interval_id);
        $this->assertEquals('2004-06-06 12:00:00', $doData_intermediate_ad->interval_start);
        $this->assertEquals('2004-06-06 12:59:59', $doData_intermediate_ad->interval_end);
        $this->assertEquals(600, $doData_intermediate_ad->ad_id);
        $this->assertEquals(100, $doData_intermediate_ad->zone_id);
        $this->assertEquals(0, $doData_intermediate_ad->requests);
        $this->assertEquals(0, $doData_intermediate_ad->impressions);
        $this->assertEquals(0, $doData_intermediate_ad->clicks);
        $this->assertEquals(4, $doData_intermediate_ad->conversions);
        $this->assertEquals(35.67, $doData_intermediate_ad->total_basket_value);
        $this->assertEquals(3, $doData_intermediate_ad->total_num_items);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->ad_id = 601;
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(1, $rows);
        $doData_intermediate_ad->fetch();
        $this->assertEquals('2004-06-06 12:00:00', $doData_intermediate_ad->date_time);
        $this->assertEquals(60, $doData_intermediate_ad->operation_interval);
        $this->assertEquals(12, $doData_intermediate_ad->operation_interval_id);
        $this->assertEquals('2004-06-06 12:00:00', $doData_intermediate_ad->interval_start);
        $this->assertEquals('2004-06-06 12:59:59', $doData_intermediate_ad->interval_end);
        $this->assertEquals(601, $doData_intermediate_ad->ad_id);
        $this->assertEquals(101, $doData_intermediate_ad->zone_id);
        $this->assertEquals(0, $doData_intermediate_ad->requests);
        $this->assertEquals(0, $doData_intermediate_ad->impressions);
        $this->assertEquals(0, $doData_intermediate_ad->clicks);
        $this->assertEquals(1, $doData_intermediate_ad->conversions);
        $this->assertEquals(0, $doData_intermediate_ad->total_basket_value);
        $this->assertEquals(37, $doData_intermediate_ad->total_num_items);

        // Clean Up
        DataGenerator::cleanUp();

        // Re-insert a number of items variable tracker
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->purpose = 'num_items';
        $variableId4 = DataGenerator::generateOne($doVariables);

        // Test 4: Test with data that is inside the range to manage,
        //         with corresponding data_intermediate_ad rows

        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->server_raw_tracker_impression_id = 7;
        $doData_intermediate_ad_connection->server_raw_ip = 'singleDB';
        $doData_intermediate_ad_connection->tracker_date_time = '2004-06-06 12:15:00';
        $doData_intermediate_ad_connection->connection_date_time = '2004-06-06 12:10:00';
        $doData_intermediate_ad_connection->tracker_id = 501;
        $doData_intermediate_ad_connection->ad_id = 601;
        $doData_intermediate_ad_connection->zone_id = 101;
        $doData_intermediate_ad_connection->tracker_ip_address = '127.0.0.1';
        $doData_intermediate_ad_connection->connection_action = MAX_CONNECTION_AD_CLICK;
        $doData_intermediate_ad_connection->connection_window = 3600;
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
        $doData_intermediate_ad_connection->inside_window = 1;
        $connectionId7 = DataGenerator::generateOne($doData_intermediate_ad_connection);

        $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
        $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $connectionId7;
        $doData_intermediate_ad_variable_value->tracker_variable_id = $variableId4;
        $doData_intermediate_ad_variable_value->value = '3';
        DataGenerator::generateOne($doData_intermediate_ad_variable_value);

        $oStart = new Date('2004-06-06 12:00:00');
        $oEnd = new Date('2004-06-06 12:59:59');
        $oDalMaintenanceStatistics->manageConversions($oStart, $oEnd);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(2, $rows);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->ad_id = 600;
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(1, $rows);
        $doData_intermediate_ad->fetch();
        $this->assertEquals('2004-06-06 12:00:00', $doData_intermediate_ad->date_time);
        $this->assertEquals(60, $doData_intermediate_ad->operation_interval);
        $this->assertEquals(12, $doData_intermediate_ad->operation_interval_id);
        $this->assertEquals('2004-06-06 12:00:00', $doData_intermediate_ad->interval_start);
        $this->assertEquals('2004-06-06 12:59:59', $doData_intermediate_ad->interval_end);
        $this->assertEquals(600, $doData_intermediate_ad->ad_id);
        $this->assertEquals(100, $doData_intermediate_ad->zone_id);
        $this->assertEquals(0, $doData_intermediate_ad->requests);
        $this->assertEquals(0, $doData_intermediate_ad->impressions);
        $this->assertEquals(0, $doData_intermediate_ad->clicks);
        $this->assertEquals(4, $doData_intermediate_ad->conversions);
        $this->assertEquals(35.67, $doData_intermediate_ad->total_basket_value);
        $this->assertEquals(3, $doData_intermediate_ad->total_num_items);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->ad_id = 601;
        $doData_intermediate_ad->find();
        $rows = $doData_intermediate_ad->getRowCount();
        $this->assertEquals(1, $rows);
        $doData_intermediate_ad->fetch();
        $this->assertEquals('2004-06-06 12:00:00', $doData_intermediate_ad->date_time);
        $this->assertEquals(60, $doData_intermediate_ad->operation_interval);
        $this->assertEquals(12, $doData_intermediate_ad->operation_interval_id);
        $this->assertEquals('2004-06-06 12:00:00', $doData_intermediate_ad->interval_start);
        $this->assertEquals('2004-06-06 12:59:59', $doData_intermediate_ad->interval_end);
        $this->assertEquals(601, $doData_intermediate_ad->ad_id);
        $this->assertEquals(101, $doData_intermediate_ad->zone_id);
        $this->assertEquals(0, $doData_intermediate_ad->requests);
        $this->assertEquals(0, $doData_intermediate_ad->impressions);
        $this->assertEquals(0, $doData_intermediate_ad->clicks);
        $this->assertEquals(2, $doData_intermediate_ad->conversions);
        $this->assertEquals(0, $doData_intermediate_ad->total_basket_value);
        $this->assertEquals(40, $doData_intermediate_ad->total_num_items);

        // Clean Up
        DataGenerator::cleanUp();
    }

    /**
     * Test that out of range or invalid variable values do not overflow
     * the data_intermediate_ad columns.
     */
    public function testManageConversionsOverflow(): void
    {
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->purpose = 'basket_value';
        $basketVariableId = DataGenerator::generateOne($doVariables);

        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->purpose = 'num_items';
        $itemsVariableId = DataGenerator::generateOne($doVariables);

        $aConversions = [
            // ad_id, basket_value, num_items
            [700, '1000000', '1.5'],
            [700, 'abc', null],
            [701, null, '99999999999'],
            [701, null, '5'],
        ];
        foreach ($aConversions as $key => [$adId, $basketValue, $numItems]) {
            $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
            $doData_intermediate_ad_connection->server_raw_tracker_impression_id = $key + 1;
            $doData_intermediate_ad_connection->server_raw_ip = 'singleDB';
            $doData_intermediate_ad_connection->tracker_date_time = '2004-06-06 12:15:00';
            $doData_intermediate_ad_connection->connection_date_time = '2004-06-06 12:10:00';
            $doData_intermediate_ad_connection->tracker_id = 500;
            $doData_intermediate_ad_connection->ad_id = $adId;
            $doData_intermediate_ad_connection->zone_id = 100;
            $doData_intermediate_ad_connection->tracker_ip_address = '127.0.0.1';
            $doData_intermediate_ad_connection->connection_action = MAX_CONNECTION_AD_CLICK;
            $doData_intermediate_ad_connection->connection_window = 3600;
            $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
            $doData_intermediate_ad_connection->inside_window = 1;
            $connectionId = DataGenerator::generateOne($doData_intermediate_ad_connection);

            foreach ([$basketVariableId => $basketValue, $itemsVariableId => $numItems] as $variableId => $value) {
                if (null === $value) {
                    continue;
                }
                $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
                $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $connectionId;
                $doData_intermediate_ad_variable_value->tracker_variable_id = $variableId;
                $doData_intermediate_ad_variable_value->value = $value;
                DataGenerator::generateOne($doData_intermediate_ad_variable_value);
            }
        }

        $oFactory = new OX_Dal_Maintenance_Statistics_Factory();
        $oDalMaintenanceStatistics = $oFactory->factory();
        $oDalMaintenanceStatistics->manageConversions(new Date('2004-06-06 12:00:00'), new Date('2004-06-06 12:59:59'));

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->ad_id = 700;
        $this->assertEquals(1, $doData_intermediate_ad->find(true));
        $this->assertEquals(2, $doData_intermediate_ad->conversions);
        $this->assertEquals(999999.9999, $doData_intermediate_ad->total_basket_value);
        $this->assertEquals(2, $doData_intermediate_ad->total_num_items);

        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->ad_id = 701;
        $this->assertEquals(1, $doData_intermediate_ad->find(true));
        $this->assertEquals(2, $doData_intermediate_ad->conversions);
        $this->assertEquals(0, $doData_intermediate_ad->total_basket_value);
        $this->assertEquals(2147483647, $doData_intermediate_ad->total_num_items);

        DataGenerator::cleanUp();
    }
}
