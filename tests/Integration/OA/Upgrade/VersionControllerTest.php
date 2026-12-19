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

namespace RV\Tests\Integration\OA\Upgrade;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Version_Controller;
use OA_DB;
use OA_Dal;
use DataGenerator;

require_once MAX_PATH . '/lib/OA/Upgrade/VersionController.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the Openads_DB_Upgrade class.
 *
 * @package    OpenX Upgrade
 * @subpackage TestSuite
 */
#[Group('up')]
class VersionControllerTest extends TestCase
{
    public function test_constructor(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function test_getSchemaVersion(): void
    {
        $this->_createTestRecord('tables_test', 1001);
        $oVerCtrl = new OA_Version_Controller();
        $oVerCtrl->init(OA_DB::singleton(OA_DB::getDsn()));
        $this->assertEquals(1001, $oVerCtrl->getSchemaVersion('tables_test'), 'wrong schema version retrieved');
        $this->_deleteTestRecord('tables_test');
    }

    public function test_putSchemaVersion(): void
    {
        $oVerCtrl = new OA_Version_Controller();
        $oVerCtrl->init(OA_DB::singleton(OA_DB::getDsn()));
        $this->assertEquals(1001, $oVerCtrl->putSchemaVersion('tables_test', 1001), 'error inserting schema version');
        $this->assertEquals(1002, $oVerCtrl->putSchemaVersion('tables_test', 1002), 'error updating schema version');
        $this->assertNotEquals(1001, $oVerCtrl->getSchemaVersion('tables_test'), 'wrong schema version retrieved');
        $this->_deleteTestRecord('tables_test');
    }

    public function test_getApplicationVersion(): void
    {
        $this->_createTestRecord('oa_version', 1001);
        $oVerCtrl = new OA_Version_Controller();
        $oVerCtrl->init(OA_DB::singleton(OA_DB::getDsn()));
        $this->assertEquals(1001, $oVerCtrl->getApplicationVersion(), 'wrong application version retrieved');
        $this->_deleteTestRecord('oa_version');
    }

    public function test_getApplicationVersionMax(): void
    {
        $this->_createTestRecord('max_version', 1001);
        $oVerCtrl = new OA_Version_Controller();
        $oVerCtrl->init(OA_DB::singleton(OA_DB::getDsn()));
        $this->assertEquals(1001, $oVerCtrl->getApplicationVersion('max'), 'wrong application version retrieved');
        $this->_deleteTestRecord('max_version');
    }

    public function test_putApplicationVersion(): void
    {
        $oVerCtrl = new OA_Version_Controller();
        $oVerCtrl->init(OA_DB::singleton(OA_DB::getDsn()));
        $this->assertEquals(1001, $oVerCtrl->putApplicationVersion(1001), 'error inserting application version');
        $this->assertEquals(1002, $oVerCtrl->putApplicationVersion(1002), 'error updating application version');
        $this->assertNotEquals(1001, $oVerCtrl->getApplicationVersion(), 'wrong application version retrieved');
        $this->_deleteTestRecord('oa_version');
    }

    public function test_getComponentGroupVersion(): void
    {
        $this->_createTestRecord('plugin_test', 1001);
        $oVerCtrl = new OA_Version_Controller();
        $oVerCtrl->init(OA_DB::singleton(OA_DB::getDsn()));
        $this->assertEquals(1001, $oVerCtrl->getSchemaVersion('plugin_test'), 'wrong plugin version retrieved');
        $this->_deleteTestRecord('plugin_test');
    }

    public function test_putComponentGroupVersion(): void
    {
        $oVerCtrl = new OA_Version_Controller();
        $oVerCtrl->init(OA_DB::singleton(OA_DB::getDsn()));
        $this->assertEquals(1001, $oVerCtrl->putComponentGroupVersion('plugin_test', 1001), 'error inserting plugin version');
        $this->assertEquals(1002, $oVerCtrl->putComponentGroupVersion('plugin_test', 1002), 'error updating plugin version');
        $this->assertNotEquals(1001, $oVerCtrl->getComponentGroupVersion('plugin_test'), 'wrong plugin version retrieved');
        $this->_deleteTestRecord('plugin_test');
    }

    public function _createTestRecord($name, $value)
    {
        $doApplicationVariable = OA_Dal::factoryDO('application_variable');
        $doApplicationVariable->name = $name;
        $doApplicationVariable->value = $value;
        $doApplicationVariable->delete();
        $appVar = DataGenerator::generateOne($doApplicationVariable);
        $this->assertTrue((bool) $appVar, 'Failed to create test record: ' . $name . ' = ' . $value);
        return $appVar;
    }

    public function _deleteTestRecord($name)
    {
        $doApplicationVariable = OA_Dal::factoryDO('application_variable');
        $doApplicationVariable->name = $name;
        $this->assertTrue((bool) $doApplicationVariable->delete(), 'Failed to delete test record: ' . $name);
    }
}
