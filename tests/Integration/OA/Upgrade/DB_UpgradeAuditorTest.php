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
use OA_DB_UpgradeAuditor;
use OA_DB_Table;
use TestEnv;

require_once MAX_PATH . '/lib/OA/Upgrade/DB_UpgradeAuditor.php';
/**
 * A class for testing the Openads_DB_Upgrade class.
 *
 * @package    OpenX Upgrade
 * @subpackage TestSuite
 */
#[Group('up')]
class DB_UpgradeAuditorTest extends BaseUpgradeAuditorTest
{
    public $path;

    protected function setUp(): void
    {
        $this->path = MAX_PATH . '/lib/OA/Upgrade/tests/data/';


        $this->aAuditParams[0][0] = ['info1' => 'UPGRADE STARTED',
            'action' => DB_UPGRADE_ACTION_UPGRADE_STARTED,
        ];
        $this->aAuditParams[0][1] = ['info1' => 'BACKUP STARTED',
            'action' => DB_UPGRADE_ACTION_BACKUP_STARTED,
        ];
        $this->aAuditParams[0][2] = ['info1' => 'copied table',
            'tablename' => 'test_table1',
            'tablename_backup' => 'test_table_bak1',
            'table_backup_schema' => serialize($this->_getFieldDefinitionArray(1)),
            'action' => DB_UPGRADE_ACTION_BACKUP_TABLE_COPIED,
        ];
        $this->aAuditParams[0][3] = ['info1' => 'BACKUP COMPLETE',
            'action' => DB_UPGRADE_ACTION_BACKUP_SUCCEEDED,
        ];
        $this->aAuditParams[0][4] = ['info1' => 'UPGRADE SUCCEEDED',
            'action' => DB_UPGRADE_ACTION_UPGRADE_SUCCEEDED,
        ];

        $this->aAuditParams[1][0] = ['info1' => 'UPGRADE STARTED',
            'action' => DB_UPGRADE_ACTION_UPGRADE_STARTED,
        ];
        $this->aAuditParams[1][1] = ['info1' => 'BACKUP STARTED',
            'action' => DB_UPGRADE_ACTION_BACKUP_STARTED,
        ];
        $this->aAuditParams[1][2] = ['info1' => 'copied table',
            'tablename' => 'test_table2',
            'tablename_backup' => 'test_table_bak2',
            'table_backup_schema' => serialize($this->_getFieldDefinitionArray(2)),
            'action' => DB_UPGRADE_ACTION_BACKUP_TABLE_COPIED,
        ];
        $this->aAuditParams[1][3] = ['info1' => 'BACKUP COMPLETE',
            'action' => DB_UPGRADE_ACTION_BACKUP_SUCCEEDED,
        ];
        $this->aAuditParams[1][4] = ['info1' => 'UPGRADE SUCCEEDED',
            'action' => DB_UPGRADE_ACTION_UPGRADE_SUCCEEDED,
        ];

        parent::setUp();

        $this->dropAuditTables();
    }

    protected function tearDown(): void
    {
        $this->dropAuditTables();
    }

    /**
     * Each test starts without the audit table and the backup tables, as the
     * order of the tests may change. SimpleTest ran them in order, each one
     * using what the one before left.
     */
    private function dropAuditTables(): void
    {
        $oAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        foreach ([$oAuditor->logTable, 'z_test1', 'z_test2', 'z_test3'] as $table) {
            $this->_dropAuditTable($oAuditor->prefix . $table);
        }
    }

    /**
     * Creates the audit table and logs the actions of two upgrades.
     */
    private function getAuditorWithLoggedActions(): OA_DB_UpgradeAuditor
    {
        $oAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        $this->assertTrue((bool) $oAuditor->init($oAuditor->oDbh), 'failed to initialise upgrade auditor');
        $this->_test_logDBAuditAction($oAuditor);

        return $oAuditor;
    }

    public function test_constructor(): void
    {
        $oAuditor = new OA_DB_UpgradeAuditor();
        $this->assertNotNull($oAuditor->logTable);
    }

    public function test_init(): void
    {
        $oAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        $this->assertTrue((bool) $oAuditor->init($oAuditor->oDbh), 'failed to initialise upgrade auditor');
        $aDBTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue(in_array($oAuditor->prefix . $oAuditor->logTable, $aDBTables));
    }

    /**
     * test that param array is set
     * test that param values are quoted
     *
     */
    public function test_setKeyParams(): void
    {
        $oAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        $oAuditor->setKeyParams(
            [
                'string' => 'test_tables',
                'integer' => 10,
                'escape' => "openad's value",
            ],
        );
        $this->assertEquals('\'test_tables\'', $oAuditor->aParams['string'], 'wrong param value: string');
        $this->assertEquals(10, $oAuditor->aParams['integer'], 'wrong param value: integer');
        if ($oAuditor->oDbh->dbsyntax == 'pgsql') {
            $this->assertEquals("'openad''s value'", $oAuditor->aParams['escape'], 'wrong param value: escape');
        } else {
            $this->assertEquals("'openad\'s value'", $oAuditor->aParams['escape'], 'wrong param value: escape');
        }
    }

    /**
     * Test 1: with lowercase prefix
     * Test 2: with uppercase prefix
     */
    public function test_createAuditTable(): void
    {
        // Test 1
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'oa_';
        $oAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        $this->assertTrue((bool) $oAuditor->_createAuditTable(), 'failed to createAuditTable');
        $aDBTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue(in_array($oAuditor->prefix . $oAuditor->logTable, $aDBTables));
        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        TestEnv::restoreConfig();
        //TestEnv::restoreEnv();

        // Test 2
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'OA_';
        $oAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        $this->assertTrue((bool) $oAuditor->_createAuditTable(), 'failed to createAuditTable');
        $aDBTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue(in_array($oAuditor->prefix . $oAuditor->logTable, $aDBTables));
        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        TestEnv::restoreConfig();
        //TestEnv::restoreEnv();
    }

    public function test_checkCreateAuditTable(): void
    {
        $oAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        // test1 : table does not exist, should create table
        $this->assertTrue((bool) $oAuditor->_checkCreateAuditTable(), 'failed to createAuditTable');
        $aDBTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue(in_array($oAuditor->prefix . $oAuditor->logTable, $aDBTables));
        // test2 : table does exist, should return true
        $this->assertTrue((bool) $oAuditor->_checkCreateAuditTable(), '');
    }


    public function test_logAuditAction(): void
    {
        $this->getAuditorWithLoggedActions();
    }

    public function test_queryAuditByDBUpgradeId(): void
    {
        $oAuditor = $this->getAuditorWithLoggedActions();

        $aResult = $oAuditor->queryAuditByDBUpgradeId(1);
        $this->assertIsArray($aResult, 'not an array');
        $this->assertEquals(1, count($aResult), 'incorrect number of elements');
    }

    public function test_queryAuditByUpgradeId(): void
    {
        $oAuditor = $this->getAuditorWithLoggedActions();

        $aResult = $oAuditor->queryAuditByUpgradeId(1);
        $this->assertIsArray($aResult, 'not an array');
        $this->assertEquals(5, count($aResult), 'incorrect number of elements');
        $aAuditKeyParams = $this->_getDBAuditKeyParamsArray();
        $aAuditParams = $this->aAuditParams[0];
        foreach ($aResult as $k => $v) {
            $this->assertEquals($v['schema_name'], $aAuditKeyParams['schema_name'], 'wrong schema name for audit query result ' . $k);
            $this->assertEquals($v['version'], $aAuditKeyParams['version'], 'wrong version for audit query result ' . $k);
            $this->assertEquals($v['timing'], $aAuditKeyParams['timing'], 'wrong timing for audit query result ' . $k);
            $this->assertEquals($v['action'], $aAuditParams[$k]['action'], 'wrong action for audit query result ' . $k);
            $this->assertEquals($v['info1'], $aAuditParams[$k]['info1'], 'wrong info1 for audit query result ' . $k);
            $this->assertTrue((bool) strtotime($v['updated']), 'timestamp', 'invalid timestamp for audit query result ' . $k);
            $aDate = getdate(strtotime($v['updated']));
            $aNow = getdate(strtotime(date('Y-m-d')));
            $this->assertEquals($aDate['year'], $aNow['year'], 'wrong year in updated field for audit query result ' . $k);
            $this->assertEquals($aDate['mon'], $aNow['mon'], 'wrong month in updated field for audit query result ' . $k);
            $this->assertEquals($aDate['mday'], $aNow['mday'], 'wrong day in updated field for audit query result ' . $k);
            if (array_key_exists('info2', $aAuditParams[$k])) {
                $this->assertEquals($v['info2'], $aAuditParams[$k]['info2'], 'wrong info2 for audit query result ' . $k);
            } else {
                $this->assertNull($v['info2'], 'info2 should be null for audit query result ' . $k);
            }
            if (array_key_exists('tablename', $aAuditParams[$k])) {
                $this->assertEquals($v['tablename'], $aAuditParams[$k]['tablename'], 'wrong tablename for audit query result ' . $k);
            } else {
                $this->assertNull($v['tablename'], 'tablename should be null for audit query result ' . $k);
            }
            if (array_key_exists('tablename_backup', $aAuditParams[$k])) {
                $this->assertEquals($v['tablename_backup'], $aAuditParams[$k]['tablename_backup'], 'wrong tablename_backup for audit query result ' . $k);
            } else {
                $this->assertNull($v['tablename_backup'], 'tablename_backup should be null for audit query result ' . $k);
            }
            if (array_key_exists('table_backup_schema', $aAuditParams[$k])) {
                $aExpected = $this->_getFieldDefinitionArray(1);
                $aActual = unserialize($v['table_backup_schema']);
                $this->assertEquals($v['table_backup_schema'], $aAuditParams[$k]['table_backup_schema'], 'wrong table_backup_schema for audit query result ' . $k);
                $this->assertTrue(isset($aActual['test_table1']), 'test table definition not found in unserialised table_backup_schema for audit query result ' . $k);
                $this->assertTrue(isset($aActual['test_table1']['fields']), 'test table definition fields not found in unserialised table_backup_schema for audit query result ' . $k);
                $this->assertEquals($aExpected['test_table1']['fields']['test_field1']['type'], $aActual['test_table1']['fields']['test_field1']['type'], 'test table definition field type incorrect unserialised table_backup_schema for audit query result ' . $k);
                $this->assertEquals($aExpected['test_table1']['fields']['test_field1']['length'], $aActual['test_table1']['fields']['test_field1']['length'], 'test table definition field type incorrect unserialised table_backup_schema for audit query result ' . $k);
                $this->assertTrue(isset($aActual['test_table1']['indexes']), 'test table definition fields not found in unserialised table_backup_schema for audit query result ' . $k);
                $this->assertEquals($aExpected['test_table1']['indexes']['test_index1']['primary'], $aActual['test_table1']['indexes']['test_index1']['primary'], 'test table definition field type incorrect unserialised table_backup_schema for audit query result ' . $k);
            } else {
                $this->assertNull($v['table_backup_schema'], 'table_backup_schema should be null for audit query result ' . $k);
            }
        }
    }

    public function test_queryAuditBackupTablesByUpgradeId(): void
    {
        $oAuditor = $this->getAuditorWithLoggedActions();

        $aResult = $oAuditor->queryAuditBackupTablesByUpgradeId(1);
        $this->assertIsArray($aResult, 'audit table query result is not an array');
        $this->assertEquals(1, count($aResult), 'incorrect number of elements');
    }

    public function test_updateAuditBackupDroppedById(): void
    {
        $oAuditor = $this->getAuditorWithLoggedActions();
        $this->assertTrue((bool) $oAuditor->updateAuditBackupDroppedById(3, 'dropped by test'), 'error updating backup table (dropped) audit record');
        $aResult = $oAuditor->queryAuditBackupTablesByUpgradeId(1);
        $this->assertIsArray($aResult, 'not an array');
        $this->assertEquals(0, count($aResult), 'incorrect number of elements');
        $aResult = $oAuditor->queryAuditByDBUpgradeId(3);
        $this->assertEquals(DB_UPGRADE_ACTION_BACKUP_TABLE_COPIED, $aResult[0]['action'], 'wrong action');
        $this->assertEquals(1, $aResult[0]['upgrade_action_id'], 'wrong audit id');
        $this->assertEquals(3, $aResult[0]['database_action_id'], 'wrong db audit id');
        $this->assertEquals('test_table1', $aResult[0]['tablename'], 'wrong tablename_backup for audit query result');
        $this->assertEquals('test_table_bak1', $aResult[0]['tablename_backup'], 'wrong tablename_backup for audit query result');
        $this->assertEquals('dropped by test', $aResult[0]['info2'], 'wrong reason');
    }

    public function test_getTableStatus(): void
    {
        $oAuditor = $this->getAuditorWithLoggedActions();

        //  analyze now takes place in the pgsql mdb2 manager driver
        //        if ($oAuditor->oDbh->dbsyntax == 'pgsql') {
        //            // We need to ANALYZE the table if we want a meaningful result
        //            $table = $oAuditor->oDbh->quoteIdentifier($aConf['table']['prefix'].'database_action',true);
        //            $oAuditor->oDbh->exec("ANALYZE {$table}");
        //        }

        $aResult = $oAuditor->getTableStatus('database_action');
        $this->assertIsArray($aResult, 'not an array');
        $this->assertEquals(1, count($aResult), 'incorrect number of elements');
        $this->assertEquals('10', $aResult[0]['rows'], 'incorrect rows');
        $this->assertEquals('11', $aResult[0]['auto_increment'], 'incorrect auto_increment value');
        $this->assertTrue((bool) $aResult[0]['data_length'], 'incorrect data length');
    }


    /*
    seems to be a problem with LIKE in an MDB2 query
    works in phpMyAdmin on MySQL 5.0.22 but not via this routine
    */
    public function test_listBackups(): void
    {
        $oAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        $this->assertTrue((bool) $oAuditor->init($oAuditor->oDbh), 'failed to initialise upgrade auditor');
        $oTable = new OA_DB_Table();
        $oTable->init($this->path . 'schema_test_backups.xml');
        $this->assertTrue((bool) $oTable->createTable('z_test1'), 'error creating test backup z_test1');
        $this->assertTrue((bool) $oTable->createTable('z_test2'), 'error creating test backup z_test2');
        $this->assertTrue((bool) $oTable->createTable('z_test3'), 'error creating test backup z_test3');
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue(in_array($oAuditor->prefix . 'z_test1', $aExistingTables), '_listBackups');
        $this->assertTrue(in_array($oAuditor->prefix . 'z_test2', $aExistingTables), '_listBackups');
        $this->assertTrue(in_array($oAuditor->prefix . 'z_test3', $aExistingTables), '_listBackups');

        $aBackupTables = $oAuditor->_listBackups();
        $this->assertIsArray($aBackupTables, 'backup array not an array');
        $this->assertEquals(3, count($aBackupTables), 'wrong number of backups found in database: expected 3 got ' . count($aBackupTables));
    }
}
