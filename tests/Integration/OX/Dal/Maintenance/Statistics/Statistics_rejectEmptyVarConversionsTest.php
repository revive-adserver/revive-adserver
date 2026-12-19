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

namespace RV\Tests\Integration\OX\Dal\Maintenance\Statistics;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Dal_Maintenance_Statistics_Factory;
use Date;
use DataGenerator;
use OA_Dal;

require_once LIB_PATH . '/Dal/Maintenance/Statistics/Factory.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the rejectEmptyVarConversions() method of the
 * MySQL / PgSQL OX_Dal_Maintenance_Statistics classes.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Statistics_rejectEmptyVarConversionsTest extends TestCase
{
    /** @var \OX_Dal_Maintenance_Statistics */
    private $oDal;

    protected function setUp(): void
    {
        // Prepare the MSE DAL for use in the tests
        $oFactory = new OX_Dal_Maintenance_Statistics_Factory();
        $this->oDal = $oFactory->factory();

        parent::setUp();
    }

    /**********************************************************************/
    /* TESTS WHERE THERE ARE NO VARIABLE VALUES BEING TRACKED             */
    /**********************************************************************/

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With no conversions in the system.
     */
    public function testRejectEmptyVarConversions_1(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(0, $rows);
    }

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, but no tracked variable
     *   value(s) attached (or logged).
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_2(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $this->_insertDataIntermediateAdConnection($aData);

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**********************************************************************/
    /* TESTS WHERE THERE IS A VARIABLE VALUE BEING TRACKED THAT IS        */
    /* PERMITTED TO BE EMPTY                                              */
    /**********************************************************************/

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, a tracked variable value
     *   attached that may be empty, and where the value has not been
     *   logged.
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_3(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Prepare the variable value, which may be empty, that should
        // be tracked with Tracker ID 1
        $aData = [
            'trackerid' => 1,
            'name' => 'Empty Permitted Variable',
            'reject_if_empty' => 0,
        ];
        $this->_insertVariable($aData);

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $conversionId = $this->_insertDataIntermediateAdConnection($aData);

        // Do NOT insert any logged variable value - it has not been
        // tracked correctly in this test, for some reason

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, a tracked variable value
     *   attached that may be empty, and where the value logged is
     *   the NULL value.
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_4(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Prepare the variable value, which may be empty, that should
        // be tracked with Tracker ID 1
        $aData = [
            'trackerid' => 1,
            'name' => 'Empty Permitted Variable',
            'reject_if_empty' => 0,
        ];
        $this->_insertVariable($aData);

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $conversionId = $this->_insertDataIntermediateAdConnection($aData);

        // Insert the variable value for the conversion
        $aData = [
            'data_intermediate_ad_connection_id' => $conversionId,
            'tracker_variable_id' => 1,
            'value' => null,
        ];
        $this->_insertDataIntermediateAdVariableValue($aData);

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, a tracked variable value
     *   attached that may be empty, and where the value logged is
     *   the empty string value.
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_5(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Prepare the variable value, which may be empty, that should
        // be tracked with Tracker ID 1
        $aData = [
            'trackerid' => 1,
            'name' => 'Empty Permitted Variable',
            'reject_if_empty' => 0,
        ];
        $this->_insertVariable($aData);

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $conversionId = $this->_insertDataIntermediateAdConnection($aData);

        // Insert the variable value for the conversion
        $aData = [
            'data_intermediate_ad_connection_id' => $conversionId,
            'tracker_variable_id' => 1,
            'value' => '',
        ];
        $this->_insertDataIntermediateAdVariableValue($aData);

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, a tracked variable value
     *   attached that may be empty, and where the value logged is
     *   the a non-empty value.
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_6(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Prepare the variable value, which may be empty, that should
        // be tracked with Tracker ID 1
        $aData = [
            'trackerid' => 1,
            'name' => 'Empty Permitted Variable',
            'reject_if_empty' => 0,
        ];
        $this->_insertVariable($aData);

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $conversionId = $this->_insertDataIntermediateAdConnection($aData);

        // Insert the variable value for the conversion
        $aData = [
            'data_intermediate_ad_connection_id' => $conversionId,
            'tracker_variable_id' => 1,
            'value' => 'value',
        ];
        $this->_insertDataIntermediateAdVariableValue($aData);

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**********************************************************************/
    /* TESTS WHERE THERE IS A VARIABLE VALUE BEING TRACKED THAT IS        */
    /* NOT PERMITTED TO BE EMPTY                                          */
    /**********************************************************************/

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, a tracked variable value
     *   attached that may not be empty, and where the value has not
     *   been logged.
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_7(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Prepare the variable value, which may not be empty, that
        // should be tracked with Tracker ID 1
        $aData = [
            'trackerid' => 1,
            'name' => 'Empty Not Permitted Variable',
            'reject_if_empty' => 1,
        ];
        $this->_insertVariable($aData);

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $conversionId = $this->_insertDataIntermediateAdConnection($aData);

        // Do NOT insert any logged variable value - it has not been
        // tracked correctly in this test, for some reason

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(0, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsRejected();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, a tracked variable value
     *   attached that may not be empty, and where the value logged
     *   is the NULL value.
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_8(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Prepare the variable value, which may not be empty, that
        // should be tracked with Tracker ID 1
        $aData = [
            'trackerid' => 1,
            'name' => 'Empty Not Permitted Variable',
            'reject_if_empty' => 1,
        ];
        $this->_insertVariable($aData);

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $conversionId = $this->_insertDataIntermediateAdConnection($aData);

        // Insert the variable value for the conversion
        $aData = [
            'data_intermediate_ad_connection_id' => $conversionId,
            'tracker_variable_id' => 1,
            'value' => null,
        ];
        $this->_insertDataIntermediateAdVariableValue($aData);

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(0, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsRejected();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, a tracked variable value
     *   attached that may not be empty, and where the value logged
     *   is the empty string value.
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_9(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Prepare the variable value, which may not be empty, that
        // should be tracked with Tracker ID 1
        $aData = [
            'trackerid' => 1,
            'name' => 'Empty Not Permitted Variable',
            'reject_if_empty' => 1,
        ];
        $this->_insertVariable($aData);

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $conversionId = $this->_insertDataIntermediateAdConnection($aData);

        // Insert the variable value for the conversion
        $aData = [
            'data_intermediate_ad_connection_id' => $conversionId,
            'tracker_variable_id' => 1,
            'value' => '',
        ];
        $this->_insertDataIntermediateAdVariableValue($aData);

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(0, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsRejected();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**
     * A method to test the rejectEmptyVarConversions() method:
     *
     * - With a conversion in the system, a tracked variable value
     *   attached that may not be empty, and where the value logged
     *   is the a non-empty value.
     *
     * Tests to ensure the status remains as "approved".
     */
    public function testRejectEmptyVarConversions_10(): void
    {
        $oStartDate = new Date('2005-09-05 12:00:00');
        $oEndDate = new Date('2005-09-05 12:59:59');

        // Prepare the variable value, which may not be empty, that
        // should be tracked with Tracker ID 1
        $aData = [
            'trackerid' => 1,
            'name' => 'Empty Not Permitted Variable',
            'reject_if_empty' => 1,
        ];
        $this->_insertVariable($aData);

        // Insert a connection at 12:10:00, from a click on ad ID 5, zone ID 6, at 12:09
        $aData = [
            'server_raw_tracker_impression_id' => 1,
            'server_raw_ip' => 'singleDB',
            'tracker_id' => 1,
            'tracker_date_time' => '2005-09-05 12:10:00',
            'connection_date_time' => '2005-09-05 12:09:00',
            'ad_id' => 5,
            'zone_id' => 6,
            'connection_action' => MAX_CONNECTION_AD_CLICK,
            'connection_window' => 1209600,
            'connection_status' => MAX_CONNECTION_STATUS_APPROVED,
        ];
        $conversionId = $this->_insertDataIntermediateAdConnection($aData);

        // Insert the variable value for the conversion
        $aData = [
            'data_intermediate_ad_connection_id' => $conversionId,
            'tracker_variable_id' => 1,
            'value' => 'value',
        ];
        $this->_insertDataIntermediateAdVariableValue($aData);

        // De-duplicate
        $this->oDal->rejectEmptyVarConversions($oStartDate, $oEndDate);

        // Test the results
        $rows = $this->_countDataIntermediateAdConnections();
        $this->assertEquals(1, $rows);

        $rows = $this->_countDataIntermediateAdConnectionsApproved();
        $this->assertEquals(1, $rows);

        // Clean up
        DataGenerator::cleanUp();
    }

    /**********************************************************************/
    /* HELPER METHODS                                                     */
    /**********************************************************************/

    /**
     * A private method for the test class to count the number of
     * conversions in the data_intermediate_ad_connection table.
     *
     * @access private
     * @return integer The number of rows (in total) in the
     *                 data_intermediate_ad_connection table.
     */
    private function _countDataIntermediateAdConnections()
    {
        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->find();
        $rows = $doData_intermediate_ad_connection->getRowCount();
        return $rows;
    }

    /**
     * A private method for the test class to count the number of
     * "approved" conversions in the data_intermediate_ad_connection
     * table.
     *
     * @access private
     * @return integer The number of rows (in total) in the
     *                 data_intermediate_ad_connection table
     *                 where the status of the conversions are
     *                 "approved".
     */
    private function _countDataIntermediateAdConnectionsApproved()
    {
        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_APPROVED;
        $doData_intermediate_ad_connection->find();
        $rows = $doData_intermediate_ad_connection->getRowCount();
        return $rows;
    }

    /**
     * A private method for the test class to count the number of
     * "duplicate" conversions in the data_intermediate_ad_connection
     * table.
     *
     * @access private
     * @return integer The number of rows (in total) in the
     *                 data_intermediate_ad_connection table
     *                 where the status of the conversions are
     *                 "disapproved".
     */
    private function _countDataIntermediateAdConnectionsRejected()
    {
        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doData_intermediate_ad_connection->connection_status = MAX_CONNECTION_STATUS_DISAPPROVED;
        $doData_intermediate_ad_connection->find();
        $rows = $doData_intermediate_ad_connection->getRowCount();
        return $rows;
    }

    /**
     * A private method to insert a variable into the variables table,
     * so that the de-duplication process can determine what variables
     * should be associated with conversions, and how to handles them
     * with regards to de-duplication.
     *
     * @access private
     * @param array $aData An array continaing the values of the columns to insert,
     *                     indexed by column name.
     * @return integer The ID of the variable inserted.
     */
    private function _insertVariable($aData)
    {
        $doVariables = OA_Dal::factoryDO('variables');

        $doVariables->trackerid = $aData['trackerid'];
        $doVariables->name = $aData['name'];
        $doVariables->reject_if_empty = $aData['reject_if_empty'];

        return DataGenerator::generateOne($doVariables);
    }

    /**
     * A private method to insert conversions into the data_intermediate_ad_connection
     * table (via the DataGenerator) for testing.
     *
     * @access private
     * @param array $aData An array continaing the values of the columns to insert,
     *                     indexed by column name.
     * @return integer The ID of the conversion inserted.
     */
    private function _insertDataIntermediateAdConnection($aData)
    {
        $doData_intermediate_ad_connection = OA_Dal::factoryDO('data_intermediate_ad_connection');

        $doData_intermediate_ad_connection->server_raw_tracker_impression_id = $aData['server_raw_tracker_impression_id'];
        $doData_intermediate_ad_connection->server_raw_ip = $aData['server_raw_ip'];
        $doData_intermediate_ad_connection->tracker_id = $aData['tracker_id'];
        $doData_intermediate_ad_connection->tracker_date_time = $aData['tracker_date_time'];
        $doData_intermediate_ad_connection->connection_date_time = $aData['connection_date_time'];
        $doData_intermediate_ad_connection->ad_id = $aData['ad_id'];
        $doData_intermediate_ad_connection->zone_id = $aData['zone_id'];
        $doData_intermediate_ad_connection->connection_action = $aData['connection_action'];
        $doData_intermediate_ad_connection->connection_window = $aData['connection_window'];
        $doData_intermediate_ad_connection->connection_status = $aData['connection_status'];

        // The "inside_window" column is historically from raw, SQL-based
        // conversion tracking, and is always set to "1" with the new
        // cookie-based, bucket-logged conversion system
        $doData_intermediate_ad_connection->inside_window = 1;

        return DataGenerator::generateOne($doData_intermediate_ad_connection);
    }

    /**
     * A private method to insert recorded variable values for conversions into
     * the data_intermediate_ad_variable_value table (via the DataGenerator) for
     * testing.
     *
     * @access private
     * @param array $aData An array continaing the values of the columns to insert,
     *                     indexed by column name.
     * @return integer The ID of the conversion inserted.
     */
    public function _insertDataIntermediateAdVariableValue($aData)
    {
        $doData_intermediate_ad_variable_value = OA_Dal::factoryDO('data_intermediate_ad_variable_value');

        $doData_intermediate_ad_variable_value->data_intermediate_ad_connection_id = $aData['data_intermediate_ad_connection_id'];
        $doData_intermediate_ad_variable_value->tracker_variable_id = $aData['tracker_variable_id'];
        $doData_intermediate_ad_variable_value->value = $aData['value'];

        if (is_null($aData['value'])) {
            // Hack the DB_DataObject so that the DataGenerator will not override
            // the NULL value that should be inserted into the database with an
            // auto generated value...
            $doData_intermediate_ad_variable_value->defaultValues['value'] = OX_DATAOBJECT_NULL;
        }

        return DataGenerator::generateOne($doData_intermediate_ad_variable_value);
    }
}
