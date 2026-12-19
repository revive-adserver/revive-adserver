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

namespace RV\Tests\Integration\Max\Delivery;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Date;
use OX_OperationInterval;
use OA_DB_Table;
use TestEnv;
use OA_Dal;

require_once MAX_PATH . '/lib/max/Delivery/log.php';
require_once LIB_PATH . '/OperationInterval.php';
/**
 * A class for performing end-to-end integration testing of the delivery logging
 * function MAX_Delivery_log_logConversion().
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('del')]
class Log_aTest extends TestCase
{
    /**
     * A method to test the MAX_Delivery_log_logConversion() function.
     */
    public function test_MAX_Delivery_log_logConversion(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['maintenance']['operationInterval'] = 60;

        $GLOBALS['_MAX']['NOW'] = time();
        $oNowDate = new Date($GLOBALS['_MAX']['NOW']);
        $aDates = OX_OperationInterval::convertDateToOperationIntervalStartAndEndDates($oNowDate);
        $intervalStart = $aDates['start']->format('%Y-%m-%d %H:%M:%S');

        $oConversionDate = new Date();
        $oConversionDate->copy($oNowDate);
        $oConversionDate->subtractSeconds(60);

        $_SERVER['REMOTE_ADDR'] = '127.0.0.99';

        // Test to ensure that the openXDeliveryLog plugin's data bucket
        // table does not exist
        $oTable = new OA_DB_Table();
        $tableExists = $oTable->extistsTable($aConf['table']['prefix'] . 'data_bkt_a');
        $this->assertFalse((bool) $tableExists);

        // Test calling the main logging function without any plugins installed,
        // to ensure that this does not result in any kind of error
        $aConversion = [
            'action_type' => MAX_CONNECTION_AD_CLICK,
            'tracker_type' => MAX_CONNECTION_TYPE_SALE,
            'status' => MAX_CONNECTION_STATUS_APPROVED,
            'cid' => 2,
            'zid' => 3,
            'dt' => $GLOBALS['_MAX']['NOW'] - 60,
            'window' => 60,
        ];
        MAX_Delivery_log_logConversion(1, $aConversion);

        // Install the openXDeliveryLog plugin
        TestEnv::installPluginPackage('openXDeliveryLog', false);

        // Test to ensure that the openXDeliveryLog plugin's data bucket
        // table now does exist
        $tableExists = $oTable->extistsTable($aConf['table']['prefix'] . 'data_bkt_a');
        $this->assertTrue((bool) $tableExists);

        // Ensure that there are is nothing logged in the data bucket table
        $doData_bkt_a = OA_Dal::factoryDO('data_bkt_a');
        $doData_bkt_a->find();
        $rows = $doData_bkt_a->getRowCount();
        $this->assertEquals(0, $rows);

        // Call the conversion logging function
        $aConversionInfo = MAX_Delivery_log_logConversion(1, $aConversion);

        // Ensure that the data was logged correctly
        $doData_bkt_a = OA_Dal::factoryDO('data_bkt_a');
        $doData_bkt_a->find();
        $rows = $doData_bkt_a->getRowCount();
        $this->assertEquals(1, $rows);

        $doData_bkt_a = OA_Dal::factoryDO('data_bkt_a');
        $doData_bkt_a->server_conv_id = 1;
        $doData_bkt_a->find();
        $rows = $doData_bkt_a->getRowCount();
        $this->assertEquals(1, $rows);
        $doData_bkt_a->fetch();
        $this->assertEquals('singleDB', $doData_bkt_a->server_ip);
        $this->assertEquals(1, $doData_bkt_a->tracker_id);
        $this->assertEquals($doData_bkt_a->date_time, $oNowDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals($doData_bkt_a->action_date_time, $oConversionDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals(2, $doData_bkt_a->creative_id);
        $this->assertEquals(3, $doData_bkt_a->zone_id);
        $this->assertEquals('127.0.0.99', $doData_bkt_a->ip_address);
        $this->assertEquals(MAX_CONNECTION_AD_CLICK, $doData_bkt_a->action);
        $this->assertEquals(60, $doData_bkt_a->window);
        $this->assertEquals(MAX_CONNECTION_STATUS_APPROVED, $doData_bkt_a->status);

        $this->assertTrue(is_array($aConversionInfo));
        $this->assertTrue(is_array($aConversionInfo['deliveryLog:oxLogConversion:logConversion']));
        $this->assertEquals(1, $aConversionInfo['deliveryLog:oxLogConversion:logConversion']['server_conv_id']);
        $this->assertEquals('singleDB', $aConversionInfo['deliveryLog:oxLogConversion:logConversion']['server_raw_ip']);

        $aConversion['cid'] = 5;

        // Call the conversion logging function
        $aConversionInfo = MAX_Delivery_log_logConversion(1, $aConversion);

        // Ensure that the data was logged correctly
        $doData_bkt_a = OA_Dal::factoryDO('data_bkt_a');
        $doData_bkt_a->find();
        $rows = $doData_bkt_a->getRowCount();
        $this->assertEquals(2, $rows);

        $doData_bkt_a = OA_Dal::factoryDO('data_bkt_a');
        $doData_bkt_a->server_conv_id = 1;
        $doData_bkt_a->find();
        $rows = $doData_bkt_a->getRowCount();
        $this->assertEquals(1, $rows);
        $doData_bkt_a->fetch();
        $this->assertEquals('singleDB', $doData_bkt_a->server_ip);
        $this->assertEquals(1, $doData_bkt_a->tracker_id);
        $this->assertEquals($doData_bkt_a->date_time, $oNowDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals($doData_bkt_a->action_date_time, $oConversionDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals(2, $doData_bkt_a->creative_id);
        $this->assertEquals(3, $doData_bkt_a->zone_id);
        $this->assertEquals('127.0.0.99', $doData_bkt_a->ip_address);
        $this->assertEquals(MAX_CONNECTION_AD_CLICK, $doData_bkt_a->action);
        $this->assertEquals(60, $doData_bkt_a->window);
        $this->assertEquals(MAX_CONNECTION_STATUS_APPROVED, $doData_bkt_a->status);

        $doData_bkt_a = OA_Dal::factoryDO('data_bkt_a');
        $doData_bkt_a->server_conv_id = 2;
        $doData_bkt_a->find();
        $rows = $doData_bkt_a->getRowCount();
        $this->assertEquals(1, $rows);
        $doData_bkt_a->fetch();
        $this->assertEquals('singleDB', $doData_bkt_a->server_ip);
        $this->assertEquals(1, $doData_bkt_a->tracker_id);
        $this->assertEquals($doData_bkt_a->date_time, $oNowDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals($doData_bkt_a->action_date_time, $oConversionDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals(5, $doData_bkt_a->creative_id);
        $this->assertEquals(3, $doData_bkt_a->zone_id);
        $this->assertEquals('127.0.0.99', $doData_bkt_a->ip_address);
        $this->assertEquals(MAX_CONNECTION_AD_CLICK, $doData_bkt_a->action);
        $this->assertEquals(60, $doData_bkt_a->window);
        $this->assertEquals(MAX_CONNECTION_STATUS_APPROVED, $doData_bkt_a->status);

        $this->assertTrue(is_array($aConversionInfo));
        $this->assertTrue(is_array($aConversionInfo['deliveryLog:oxLogConversion:logConversion']));
        $this->assertEquals(2, $aConversionInfo['deliveryLog:oxLogConversion:logConversion']['server_conv_id']);
        $this->assertEquals('singleDB', $aConversionInfo['deliveryLog:oxLogConversion:logConversion']['server_raw_ip']);

        // Uninstall the openXDeliveryLog plugin
        TestEnv::uninstallPluginPackage('openXDeliveryLog', false);

        // Restore the test configuration file
        TestEnv::restoreConfig();
    }
}
