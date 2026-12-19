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
use OA_DB_Table;
use TestEnv;
use OA_Dal;

require_once MAX_PATH . '/lib/max/Delivery/log.php';
require_once LIB_PATH . '/OperationInterval.php';
/**
 * A class for performing end-to-end integration testing of the delivery logging
 * function MAX_Delivery_log_logVariableValues().
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('del')]
class Log_a_varTest extends TestCase
{
    /**
     * A method to test the MAX_Delivery_log_logVariableValues() function.
     */
    public function test_MAX_Delivery_log_logVariableValues(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['maintenance']['operationInterval'] = 60;

        $GLOBALS['_MAX']['NOW'] = time();
        $oNowDate = new Date($GLOBALS['_MAX']['NOW']);

        // Test to ensure that the openXDeliveryLog plugin's data bucket
        // table does not exist
        $oTable = new OA_DB_Table();
        $tableExists = $oTable->extistsTable($aConf['table']['prefix'] . 'data_bkt_a_var');
        $this->assertFalse((bool) $tableExists);

        // Test calling the main logging function without any plugins installed,
        // to ensure that this does not result in any kind of error
        $aVariables = [
            55 => [
                'variable_id' => 55,
                'tracker_id' => 1,
                'name' => 'fooVar',
                'type' => 'string',
                'variablecode' => '',
            ],
            66 => [
                'variable_id' => 66,
                'tracker_id' => 1,
                'name' => 'barVar',
                'type' => 'string',
                'variablecode' => '',
            ],
            77 => [
                'variable_id' => 77,
                'tracker_id' => 1,
                'name' => 'bazVar',
                'type' => 'numeric',
                'variablecode' => '',
            ],
            88 => [
                'variable_id' => 88,
                'tracker_id' => 1,
                'name' => 'quxVar',
                'type' => 'numeric',
                'variablecode' => '',
            ],
        ];
        $_GET['fooVar'] = 'foo';
        $_GET['barVar'] = 'bar';
        // Overflows to INF when cast to float: must not be logged
        $_GET['bazVar'] = str_repeat('9', 400);
        // Currency and thousand separators are stripped
        $_GET['quxVar'] = '$1,234.50';
        MAX_Delivery_log_logVariableValues($aVariables, 1, 1, 'singleDB');

        // Install the openXDeliveryLog plugin
        TestEnv::installPluginPackage('openXDeliveryLog', false);

        // Test to ensure that the openXDeliveryLog plugin's data bucket
        // table now does exist
        $tableExists = $oTable->extistsTable($aConf['table']['prefix'] . 'data_bkt_a_var');
        $this->assertTrue((bool) $tableExists);

        // Ensure that there are is nothing logged in the data bucket table
        $doData_bkt_a_var = OA_Dal::factoryDO('data_bkt_a_var');
        $doData_bkt_a_var->find();
        $rows = $doData_bkt_a_var->getRowCount();
        $this->assertEquals(0, $rows);

        $aConversion = [
            'action_type' => MAX_CONNECTION_AD_CLICK,
            'tracker_type' => MAX_CONNECTION_TYPE_SALE,
            'status' => MAX_CONNECTION_STATUS_APPROVED,
            'cid' => 2,
            'zid' => 3,
            'dt' => $GLOBALS['_MAX']['NOW'] - 60,
            'window' => 60,
        ];
        $previousRemoteAddr = $_SERVER['REMOTE_ADDR'] ?? null;
        $_SERVER['REMOTE_ADDR'] = '127.0.0.99';
        $aConversionInfo = MAX_Delivery_log_logConversion(1, $aConversion);
        $this->assertTrue(is_array($aConversionInfo));
        $serverConvId = $aConversionInfo['deliveryLog:oxLogConversion:logConversion']['server_conv_id'];

        // A variable request for another tracker cannot attach to this conversion.
        MAX_Delivery_log_logVariableValues($aVariables, 2, $serverConvId, 'singleDB');
        $doData_bkt_a_var = OA_Dal::factoryDO('data_bkt_a_var');
        $doData_bkt_a_var->find();
        $this->assertEquals(0, $doData_bkt_a_var->getRowCount());

        // Call the variable value logging function
        MAX_Delivery_log_logVariableValues($aVariables, 1, $serverConvId, 'singleDB');

        // Ensure that the data was logged correctly
        $doData_bkt_a_var = OA_Dal::factoryDO('data_bkt_a_var');
        $doData_bkt_a_var->find();
        $rows = $doData_bkt_a_var->getRowCount();
        $this->assertEquals(3, $rows);

        $doData_bkt_a_var = OA_Dal::factoryDO('data_bkt_a_var');
        $doData_bkt_a_var->server_conv_id = $serverConvId;
        $doData_bkt_a_var->server_raw_ip = 'singleDB';
        $doData_bkt_a_var->tracker_variable_id = 55;
        $doData_bkt_a_var->find();
        $rows = $doData_bkt_a_var->getRowCount();
        $this->assertEquals(1, $rows);
        $doData_bkt_a_var->fetch();
        $this->assertEquals('foo', $doData_bkt_a_var->value);
        $this->assertEquals($doData_bkt_a_var->date_time, $oNowDate->format('%Y-%m-%d %H:%M:%S'));

        $doData_bkt_a_var = OA_Dal::factoryDO('data_bkt_a_var');
        $doData_bkt_a_var->server_conv_id = $serverConvId;
        $doData_bkt_a_var->tracker_variable_id = 77;
        $this->assertEquals(0, $doData_bkt_a_var->find());

        $doData_bkt_a_var = OA_Dal::factoryDO('data_bkt_a_var');
        $doData_bkt_a_var->server_conv_id = $serverConvId;
        $doData_bkt_a_var->tracker_variable_id = 88;
        $this->assertEquals(1, $doData_bkt_a_var->find(true));
        $this->assertEquals('1234.5', $doData_bkt_a_var->value);

        unset($_GET['fooVar'], $_GET['barVar'], $_GET['bazVar'], $_GET['quxVar']);

        // Uninstall the openXDeliveryLog plugin
        TestEnv::uninstallPluginPackage('openXDeliveryLog', false);

        // Restore the test configuration file
        TestEnv::restoreConfig();
        if ($previousRemoteAddr === null) {
            unset($_SERVER['REMOTE_ADDR']);
        } else {
            $_SERVER['REMOTE_ADDR'] = $previousRemoteAddr;
        }
    }
}
