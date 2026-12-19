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
use OA_DB_Upgrade;
use MDB2_Schema;
use MDB2_Driver_Common;
use TestEnv;
use OA_DB_Table;
use OA_DB;
use OA_DB_UpgradeAuditor;
use OA_DB_Table_Core;
use PEAR;

require_once MAX_PATH . '/lib/OA/DB.php';
require_once MAX_PATH . '/lib/OA/DB/Table.php';
require_once MAX_PATH . '/lib/OA/DB/Table/Core.php';
require_once(MAX_PATH . '/lib/OA/Upgrade/DB_UpgradeAuditor.php');
require_once MAX_PATH . '/lib/OA/Upgrade/DB_Upgrade.php';
require_once MAX_PATH . '/lib/OA/Upgrade/Migration.php';
/**
 * A class for testing the Openads_DB_Upgrade class.
 *
 * @package    OpenX Upgrade
 * @subpackage TestSuite
 */
#[Group('up')]
class DB_UpgradeTest extends TestCase
{
    public $path;

    public $aChangesVars;
    public $aOptions;
    public $prefix;

    protected function setUp(): void
    {
        $this->aChangesVars['version'] = '2';
        $this->aChangesVars['name'] = 'changes_test';
        $this->aChangesVars['comments'] = '';
        $this->aOptions['split'] = true;
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test.xml';
        $this->aOptions['xsl_file'] = "";
        $this->aOptions['output_mode'] = 'file';
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        // SimpleTest ran the tests on one instance, which kept the path the first test set
        $this->path = MAX_PATH . '/lib/OA/Upgrade/tests/data/';

        parent::setUp();

        $this->dropTablesTheTestsCreate();
    }

    protected function tearDown(): void
    {
        $this->dropTablesTheTestsCreate();
    }

    /**
     * Drops every table but the core ones: the audit table, the test tables
     * and their backups. Each test starts without them, as the order of the
     * tests may change. SimpleTest ran them in order, each one using what the
     * one before left.
     */
    private function dropTablesTheTestsCreate(): void
    {
        $aCoreTables = [];
        foreach (array_keys(OA_DB_Table_Core::singleton()->aDefinition['tables']) as $table) {
            $aCoreTables[] = $GLOBALS['_MAX']['CONF']['table']['prefix'] . $table;
        }
        $oDbh = OA_DB::singleton();
        OA_DB::setCaseSensitive();
        foreach ($oDbh->manager->listTables() as $table) {
            if (!in_array($table, $aCoreTables)) {
                $result = $oDbh->manager->dropTable($table);
                $this->assertFalse(PEAR::isError($result), 'error dropping ' . $table);
            }
        }
        OA_DB::disableCaseSensitive();
    }

    public function test_constructor(): void
    {
        $this->path = MAX_PATH . '/lib/OA/Upgrade/tests/data/';
        $oDB_Upgrade = new OA_DB_Upgrade();
        $this->assertInstanceOf(OA_DB_Upgrade::class, $oDB_Upgrade, 'OA_DB_Upgrade not instantiated');
    }

    public function test_initMDB2Schema(): void
    {
        $this->path = MAX_PATH . '/lib/OA/Upgrade/tests/data/';
        $oDB_Upgrade = new OA_DB_Upgrade();
        $oDB_Upgrade->initMDB2Schema();
        $this->assertInstanceOf(MDB2_Schema::class, $oDB_Upgrade->oSchema, 'MDB2 Schema not instantiated');
        $this->assertInstanceOf(MDB2_Driver_Common::class, $oDB_Upgrade->oSchema->db, 'MDB2 Driver not instantiated');
    }

    public function test_listTables(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $this->_dropTestTables($oDB_Upgrade->oSchema->db);
        $prefixOld = $this->prefix;
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'xyz_';
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        $oDB_Upgrade->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        $this->_createTestTables($oDB_Upgrade->oSchema->db);
        $aDbTables = $oDB_Upgrade->_listTables();

        $this->assertEquals(2, count($aDbTables), '');
        $this->assertEquals('xyz_table1', $aDbTables[0], '');
        $this->assertEquals('xyz_table2', $aDbTables[1], '');
        $this->_dropTestTables($oDB_Upgrade->oSchema->db);
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = $prefixOld;
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
    }

    /**
     * Test 1: Set a random prefix
     * Test 2: Set an uppercase prefix
     */
    public function test_stripPrefixesFromDatabaseDefinition(): void
    {
        // Test 1
        $conf = &$GLOBALS['_MAX']['CONF'];
        $defaultPrefix = $this->prefix;

        // Set a random prefix
        $conf['table']['prefix'] = $this->prefix = 'oaxyz_';

        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $aDefinition['tables'][$this->prefix . 'table1'] = [];
        $aDefinition['tables'][$this->prefix . 'table1']['indexes'][$this->prefix . 'table1_pkey'] = [];
        $aDefinition['tables'][$this->prefix . 'table1']['indexes'][$this->prefix . 'table1_pkey']['primary'] = true;
        $aDefinition['tables'][$this->prefix . 'table1']['indexes'][$this->prefix . 'table1_index'] = [];

        $aDefinition['prefixedTblNames'] = true;
        $aDefinition['prefixedIdxNames'] = true;
        $aDefinition['expandedIdxNames'] = true;

        $aDefStripped = $oDB_Upgrade->_stripPrefixesFromDatabaseDefinition($aDefinition);

        $this->assertFalse(isset($aDefStripped['tables'][$this->prefix . 'table1']), 'unstripped tablename found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']), 'stripped tablename not found in definition');

        $this->assertFalse(isset($aDefStripped['tables']['table1']['indexes'][$this->prefix . 'table1_pkey']), 'unstripped indexname found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']['indexes']['table1_pkey']), 'stripped indexname not found in definition');
        $this->assertFalse(isset($aDefStripped['tables']['table1']['indexes']['table1_index']), 'unstripped indexname found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']['indexes']['index']), 'stripped indexname not found in definition');

        // Test 2
        $conf['table']['prefix'] = $this->prefix = 'OAXYZ_';

        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $aDefinition = [];
        $aDefinition['tables'][$this->prefix . 'table1'] = [];
        $aDefinition['tables'][$this->prefix . 'table1']['indexes'][$this->prefix . 'table1_pkey'] = [];
        $aDefinition['tables'][$this->prefix . 'table1']['indexes'][$this->prefix . 'table1_pkey']['primary'] = true;
        $aDefinition['tables'][$this->prefix . 'table1']['indexes'][$this->prefix . 'table1_index'] = [];

        $aDefinition['prefixedTblNames'] = true;
        $aDefinition['prefixedIdxNames'] = true;
        $aDefinition['expandedIdxNames'] = true;

        $aDefStripped = $oDB_Upgrade->_stripPrefixesFromDatabaseDefinition($aDefinition);

        $this->assertFalse(isset($aDefStripped['tables'][$this->prefix . 'table1']), 'unstripped tablename found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']), 'stripped tablename not found in definition');

        $this->assertFalse(isset($aDefStripped['tables']['table1']['indexes'][$this->prefix . 'table1_pkey']), 'unstripped constraint name found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']['indexes']['table1_pkey']), 'stripped constraint name not found in definition');
        $this->assertFalse(isset($aDefStripped['tables']['table1']['indexes']['table1_index']), 'unstripped indexname found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']['indexes']['index']), 'stripped indexname not found in definition');

        // Test 3
        $conf['table']['prefix'] = $this->prefix = 'table1_';

        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $aDefinition = [];
        $aDefinition['tables']['table1'] = [];
        $aDefinition['tables']['table1']['indexes']['table1_pkey'] = [];
        $aDefinition['tables']['table1']['indexes']['table1_pkey']['primary'] = true;
        $aDefinition['tables']['table1']['indexes']['table1_index'] = [];

        $aDefinition['prefixedTblNames'] = false;
        $aDefinition['prefixedIdxNames'] = false;
        $aDefinition['expandedIdxNames'] = true;

        $aDefStripped = $oDB_Upgrade->_stripPrefixesFromDatabaseDefinition($aDefinition);

        $this->assertFalse(isset($aDefStripped['tables'][$this->prefix . 'table1']), 'unstripped tablename found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']), 'stripped tablename not found in definition');

        $this->assertFalse(isset($aDefStripped['tables']['table1']['indexes'][$this->prefix . 'table1_pkey']), 'unstripped indexname found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']['indexes']['table1_pkey']), 'stripped indexname not found in definition');
        $this->assertFalse(isset($aDefStripped['tables']['table1']['indexes']['table1_index']), 'unstripped indexname found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['table1']['indexes']['index']), 'stripped indexname not found in definition');

        // Test 4
        // the tablename is my_table1
        // the prefix is my_
        // which means the table is my_my_table1
        $conf['table']['prefix'] = $this->prefix = 'my_';

        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $aDefinition = [];
        $aDefinition['tables']['my_my_table1'] = [];
        $aDefinition['tables']['my_my_table1']['indexes']['my_my_table1_pkey'] = [];
        $aDefinition['tables']['my_my_table1']['indexes']['my_my_table1_pkey']['primary'] = true;
        $aDefinition['tables']['my_my_table1']['indexes']['my_my_table1_index'] = [];

        $aDefinition['prefixedTblNames'] = true;
        $aDefinition['prefixedIdxNames'] = true;
        $aDefinition['expandedIdxNames'] = true;

        $aDefStripped = $oDB_Upgrade->_stripPrefixesFromDatabaseDefinition($aDefinition);

        $this->assertFalse(isset($aDefStripped['tables']['my_my_table1']), 'unstripped tablename found in definition');
        $this->assertFalse(isset($aDefStripped['tables']['my_table1']['indexes']['my_my_table1_pkey']), 'unstripped indexname found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['my_table1']['indexes']['my_table1_pkey']), 'stripped indexname not found in definition');
        $this->assertFalse(isset($aDefStripped['tables']['my_table1']['indexes']['my_my_table1_index']), 'unstripped indexname found in definition');
        $this->assertFalse(isset($aDefStripped['tables']['my_table1']['indexes']['my_table1_index']), 'unstripped indexname found in definition');
        $this->assertFalse(isset($aDefStripped['tables']['my_table1']['indexes']['table1_index']), 'unstripped indexname found in definition');
        $this->assertTrue(isset($aDefStripped['tables']['my_table1']['indexes']['index']), 'stripped indexname not found in definition');

        TestEnv::restoreConfig();

        $this->prefix = $defaultPrefix;
    }

    /**
     * Test 1: get definition from table with lowercase prefix
     *
     */
    public function test_getDefinitionFromDatabase1(): void
    {
        if ('pgsql' === $GLOBALS['_MAX']['CONF']['database']['type']) {
            $this->markTestSkipped('The test does not apply to PostgreSQL');
        }

        TestEnv::teardownDB();
        TestEnv::setupDB();

        $prefixOld = $this->prefix;
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'xyz_';
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];

        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $aDefOrig = $this->_createTestTables($oDB_Upgrade->oSchema->db);
        $aDefOrig['prefixedIdxNames'] = true;
        $aDefOrig['expandedIdxNames'] = true;
        $aDefStripped = $oDB_Upgrade->_stripPrefixesFromDatabaseDefinition($aDefOrig);
        $aDefNew = $oDB_Upgrade->_getDefinitionFromDatabase();
        $aDiff = $oDB_Upgrade->oSchema->compareDefinitions($aDefNew, $aDefStripped);
        $this->assertEquals(['tables' => ['add' => ['database_action' => true]]], $aDiff);
        $this->_dropTestTables($oDB_Upgrade->oSchema->db);
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = $prefixOld;
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }
    /**
     * Test 2: get definition from table with uppercase prefix
     *
     */
    public function test_getDefinitionFromDatabase2(): void
    {
        if ('pgsql' === $GLOBALS['_MAX']['CONF']['database']['type']) {
            $this->markTestSkipped('The test does not apply to PostgreSQL');
        }

        TestEnv::teardownDB();
        TestEnv::setupDB();

        $prefixOld = $this->prefix;
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'XYZ_';
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];

        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $aDefOrig = $this->_createTestTables($oDB_Upgrade->oSchema->db);
        $aDefOrig['prefixedIdxNames'] = true;
        $aDefOrig['expandedIdxNames'] = true;
        $aDefStripped = $oDB_Upgrade->_stripPrefixesFromDatabaseDefinition($aDefOrig);
        $aDefNew = $oDB_Upgrade->_getDefinitionFromDatabase();
        $aDiff = $oDB_Upgrade->oSchema->compareDefinitions($aDefNew, $aDefStripped);
        $this->assertEquals(['tables' => ['add' => ['database_action' => true]]], $aDiff);
        $this->_dropTestTables($oDB_Upgrade->oSchema->db);
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = $prefixOld;
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }

    /**
     * Test 3: get definition from table with no prefix
     *
     */
    public function test_getDefinitionFromDatabase3(): void
    {
        if ('pgsql' === $GLOBALS['_MAX']['CONF']['database']['type']) {
            $this->markTestSkipped('The test does not apply to PostgreSQL');
        }

        TestEnv::teardownDB();
        TestEnv::setupDB();

        $prefixOld = $this->prefix;
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = '';
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];

        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $aDefOrig = $this->_createTestTables($oDB_Upgrade->oSchema->db);
        $aDefOrig['prefixedIdxNames'] = true;
        $aDefOrig['expandedIdxNames'] = true;
        $aDefStripped = $oDB_Upgrade->_stripPrefixesFromDatabaseDefinition($aDefOrig);
        $aDefNew = $oDB_Upgrade->_getDefinitionFromDatabase();
        $aDiff = $oDB_Upgrade->oSchema->compareDefinitions($aDefNew, $aDefStripped);
        $this->assertEquals(['tables' => ['add' => ['database_action' => true]]], $aDiff);
        $this->_dropTestTables($oDB_Upgrade->oSchema->db);
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = $prefixOld;
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }

    public function test_checkSchemaIntegrity(): void
    {
        TestEnv::recreateDatabaseAsLatin1OnMysql();

        $this->path = MAX_PATH . '/lib/OA/Upgrade/tests/data/';

        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $oTable = new OA_DB_Table();
        $oTable->init(MAX_PATH . '/etc/tables_core.xml');
        $oTable->dropAllTables();

        $prefixOld = $this->prefix;

        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'oA_';
        $oDB_Upgrade->prefix = 'oA_';
        $this->prefix = 'oA_';
        // new tables table1 and table2
        $this->_createTestTables($oDB_Upgrade->oSchema->db);

        // get the current definition
        $oTable->init($this->path . 'schema_test_tables_core2.xml');
        $oDB_Upgrade->aDefinitionNew = $oTable->aDefinition;
        //$oTable->dropAllTables();

        // get a changed definition and implement it
        $oTable->init($this->path . 'schema_test_tables_core1.xml');
        $oTable->createAllTables();

        // now the following have changed
        // to *imitate* a broken/tweaked database
        // missing password_recovery table
        // new column preference.user_custom_field1
        // missing column preference.updates_enabled
        // changed column zones.cost from dec 10,4 to dec 12,2
        $this->assertTrue((bool) $oDB_Upgrade->checkSchemaIntegrity(MAX_PATH . '/var/changes_tables_core2'), '');

        $aConstructive = $oDB_Upgrade->aChanges['constructive']['tables'];
        $aDestructive = $oDB_Upgrade->aChanges['destructive']['tables'];

        $this->assertTrue(isset($aConstructive['add']), 'array of add tables not found');
        $this->assertTrue(isset($aConstructive['add']['password_recovery']), 'password_recovery not found in array of add tables');

        $this->assertTrue(isset($aConstructive['change']), 'change tables not found');
        $this->assertTrue(isset($aConstructive['change']['zones']), 'zones table not found in change array');
        $this->assertTrue(isset($aConstructive['change']['zones']['change']['fields']['cost']['length']), 'zones field changes not found in change array');
        $this->assertTrue(isset($aConstructive['change']['preference']), 'preference table not found in change array');
        $this->assertTrue(isset($aConstructive['change']['preference']['add']['fields']['updates_enabled']), 'preference field changes not found in change array');

        $this->assertTrue(isset($aDestructive['remove']), 'remove tables not found');
        $this->assertTrue(isset($aDestructive['remove']['table1']), 'table1 not found in remove tables array');
        $this->assertTrue(isset($aDestructive['remove']['table2']), 'table2 not found in remove tables array');

        $this->assertTrue(isset($aDestructive['change']), 'change tables not found');
        $this->assertTrue(isset($aDestructive['change']['preference']), 'preference table not found in change array');
        $this->assertTrue(isset($aDestructive['change']['preference']['remove']['user_custom_field1']), 'preference field changes not found in change array');
        if (file_exists(MAX_PATH . '/var/changes_tables_core2')) {
            unlink(MAX_PATH . '/var/changes_tables_core2');
        }
        $oTable->dropAllTables();
        $this->prefix = $prefixOld;
        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }

    public function test_UpgradeWithNoBackups(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $oDB_Upgrade->doBackups = false;
        $oDB_Upgrade->aChanges['affected_tables']['constructive'] = ['table1'];

        $this->assertTrue((bool) $oDB_Upgrade->_backup(), '_backup failed');

        $aAuditRec = $oDB_Upgrade->oAuditor->queryAuditByDBUpgradeId(1);

        $this->assertIsArray($aAuditRec, 'aAuditRec not an array');
        $this->assertEquals(1, count($aAuditRec), 'wrong number of audit records');
        $this->assertEquals(DB_UPGRADE_ACTION_BACKUP_IGNORED, $aAuditRec[0]['action'], 'wrong audit code');

        $this->assertIsArray($oDB_Upgrade->aRestoreTables, 'aRestoreTables not an array');
        $this->assertEquals(0, count($oDB_Upgrade->aRestoreTables), 'aRestoreTables should be empty');

        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }

    public function test_restoreFromBackup(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    /**
     * backing up up tables that are affected by an upgrade
     *
     */
    public function test_backup(): void
    {
        $this->backUpTestTables();
    }

    /**
     * Backs up the test tables, which test_rollback() restores.
     */
    private function backUpTestTables(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $oDB_Upgrade->oAuditor->auditId = 1;
        $oDB_Upgrade->oAuditor->setKeyParams(
            ['schema_name' => 'tables_core',
                'version' => '900',
                'timing' => 0,
            ],
        );
        $oDB_Upgrade->aChanges['affected_tables']['constructive'] = ['table1', 'table2'];

        $this->assertTrue((bool) $oDB_Upgrade->_backup(), '_backup failed');

        $aResult = $oDB_Upgrade->oAuditor->queryAuditBackupTablesByUpgradeId(1);

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists($aResult[0]['tablename_backup'], $oDB_Upgrade->aDBTables), 'backup table not created');
        $this->assertTrue((bool) $this->_tableExists($aResult[1]['tablename_backup'], $oDB_Upgrade->aDBTables), 'backup table not created');
        //        TestEnv::restoreConfig();
        //        TestEnv::restoreEnv();
    }


    public function test_rollback(): void
    {
        $this->backUpTestTables();

        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $oDB_Upgrade->oAuditor->auditId = 2;
        $oDB_Upgrade->oAuditor->setKeyParams(
            ['schema_name' => 'tables_core',
                'version' => '900',
                'timing' => 0,
            ],
        );

        // The version and schema name are returned through the parameters
        $version = $schema = null;
        $this->assertTrue((bool) $oDB_Upgrade->prepRollbackByAuditId(1, $version, $schema), 'prep rollback failed');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();

        $table_bak = $oDB_Upgrade->aRestoreTables['tables_core']['900']['table1'][0]['tablename_backup'];
        $this->assertTrue((bool) $this->_tableExists($table_bak, $oDB_Upgrade->aDBTables), 'backup table not found in database');

        $this->assertTrue((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'source table not found in database');

        OA_DB::setCaseSensitive();
        $aTbl_def_orig = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . 'table1']);
        $aTbl_def_bak = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . $table_bak]);
        OA_DB::disableCaseSensitive();

        $aTbl_def_orig = $aTbl_def_orig['tables'][$this->prefix . 'table1'];
        $aTbl_def_bak = $aTbl_def_bak['tables'][$this->prefix . $table_bak];

        foreach ($aTbl_def_orig['fields'] as $name => $aType) {
            $this->assertTrue(array_key_exists($name, $aTbl_def_bak['fields']), 'field missing from backup table');
        }

        $oDB_Upgrade->oSchema->db->manager->dropTable($this->prefix . 'table1');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertFalse((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'could not drop test table');

        $this->assertTrue((bool) $oDB_Upgrade->rollback(), 'rollback failed');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'test table was not restored');

        OA_DB::setCaseSensitive();
        $aTbl_def_rest = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . 'table1']);
        $aTbl_def_rest = $aTbl_def_rest['tables'][$this->prefix . 'table1'];
        OA_DB::disableCaseSensitive();

        // also test field definition properties?
        foreach ($aTbl_def_orig['fields'] as $field => $aDef) {
            $this->assertTrue(array_key_exists($field, $aTbl_def_rest['fields']), 'field missing from restored table');
        }

        // test field order?  (tho the field sort method is tested above so should be covered)
        foreach ($aTbl_def_orig['indexes'] as $index => $aDef) {
            $this->assertTrue(array_key_exists($index, $aTbl_def_rest['indexes']), 'index missing from restored table');
            if (array_key_exists('primary', $aDef)) {
                $this->assertTrue(array_key_exists('primary', $aTbl_def_rest['indexes'][$index]), 'primary flag missing from restored index');
            }
            if (array_key_exists('unique', $aDef)) {
                $this->assertTrue(array_key_exists('unique', $aTbl_def_rest['indexes'][$index]), 'unique flag missing from restored index');
            }
            foreach ($aDef['fields'] as $field => $aField) {
                $this->assertTrue(array_key_exists($field, $aTbl_def_rest['indexes'][$index]['fields']), 'index field missing from restored table');
            }
        }
    }

    /**
     * this test emulates an addTable event then executes rollback
     * added table should be dropped during rollback
     *
     */
    public function test_rollbackAddedTables(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $oDB_Upgrade->oAuditor->auditId = 3;
        $oDB_Upgrade->oAuditor->setKeyParams(
            ['schema_name' => 'tables_core',
                'version' => '910',
                'timing' => 0,
            ],
        );

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table2', $oDB_Upgrade->aDBTables), 'source table not found in database');

        $oDB_Upgrade->aAddedTables['tables_core']['910']['table2'] = [
            'database_action_id' => 10,
            'upgrade_action_id' => 1,
            'schema_name' => 'tables_core',
            'version' => '910',
            'timing' => 0,
            'tablename' => 'table2',
            'tablename_backup' => '',
            'table_backup_schema' => '',
        ];
        $this->assertTrue((bool) $oDB_Upgrade->rollback(), 'rollback failed');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertFalse((bool) $this->_tableExists('table2', $oDB_Upgrade->aDBTables), 'table2 was not dropped');

        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }

    /**
     * this test emulates a removeTable event then executes rollback
     * *dropped* table should be restored during rollback
     *
     */
    public function test_BackupAndRollbackDroppedTables(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject('destructive');
        $oDB_Upgrade->oAuditor->auditId = 4;
        $oDB_Upgrade->oAuditor->setKeyParams(
            ['schema_name' => 'tables_core',
                'version' => '910',
                'timing' => 1,
            ],
        );

        $oDB_Upgrade->aChanges['affected_tables']['destructive'] = ['table1'];

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();

        $this->assertTrue((bool) $oDB_Upgrade->_backup(), 'backup failed');

        $this->_dropTestTables($oDB_Upgrade->oSchema->db);

        // The version and schema name are returned through the parameters
        $version = $schema = null;
        $this->assertTrue((bool) $oDB_Upgrade->prepRollbackByAuditId(4, $version, $schema), 'prep rollback failed');

        $this->assertTrue((bool) $oDB_Upgrade->rollback(), 'rollback failed');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'table1 was not restored');

        $this->assertFalse((bool) $this->_tableExists(
            $oDB_Upgrade->aRestoreTables['tables_core'][910]['table1'][1]['tablename_backup'],
            $oDB_Upgrade->aDBTables,
        ), 'test table was not restored');

        TestEnv::restoreConfig();
    }

    /**
     * this test calls backup method then immediately rollsback
     * emulating an upgrade error without interrupt (can recover in same session)
     *
     */
    public function test_BackupAndRollback_restoreAutoIncrement(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $oDB_Upgrade->oAuditor->auditId = 5;
        $oDB_Upgrade->oAuditor->setKeyParams(
            ['schema_name' => 'tables_core',
                'version' => '920',
                'timing' => 0,
            ],
        );

        $this->_createTestTableAutoInc($oDB_Upgrade->oSchema->db);

        $oDB_Upgrade->aChanges['affected_tables']['constructive'] = ['table1_autoinc'];

        OA_DB::setCaseSensitive();
        $aTbl_def_orig = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . 'table1_autoinc']);
        OA_DB::disableCaseSensitive();

        $this->assertTrue((bool) $oDB_Upgrade->_backup(), '_backup failed');

        // The version and schema name are returned through the parameters
        $version = $schema = null;
        $this->assertTrue((bool) $oDB_Upgrade->prepRollbackByAuditId(5, $version, $schema), 'prep rollback failed');

        $this->assertIsArray($oDB_Upgrade->aRestoreTables, 'aRestoreTables not an array');

        $this->assertTrue(array_key_exists('table1_autoinc', $oDB_Upgrade->aRestoreTables['tables_core']['920']), 'table not found in aRestoreTables');
        $this->assertTrue(array_key_exists('tablename_backup', $oDB_Upgrade->aRestoreTables['tables_core']['920']['table1_autoinc'][0]), 'backup table name not found for table1_autoinc');
        $this->assertTrue(array_key_exists('table_backup_schema', $oDB_Upgrade->aRestoreTables['tables_core']['920']['table1_autoinc'][0]), 'definition array not found for table1_autoinc');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();

        $table_bak = $oDB_Upgrade->aRestoreTables['tables_core']['920']['table1_autoinc'][0]['tablename_backup'];
        $this->assertTrue((bool) $this->_tableExists($table_bak, $oDB_Upgrade->aDBTables), 'backup table not found in database');

        //OA_DB::setQuoteIdentifier();
        OA_DB::setCaseSensitive();
        $aTbl_def_bak = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . $table_bak]);
        OA_DB::disableCaseSensitive();
        //OA_DB::disabledQuoteIdentifier();

        $aTbl_def_orig = $aTbl_def_orig['tables'][$this->prefix . 'table1_autoinc'];
        $aTbl_def_bak = $aTbl_def_bak['tables'][$this->prefix . $table_bak];

        foreach ($aTbl_def_orig['fields'] as $name => $aType) {
            $this->assertTrue(array_key_exists($name, $aTbl_def_bak['fields']), 'field missing from backup table');
        }

        $oDB_Upgrade->oSchema->db->manager->dropTable($this->prefix . 'table1_autoinc');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertFalse((bool) $this->_tableExists('table1_autoinc', $oDB_Upgrade->aDBTables), 'could not drop test table');

        $this->assertTrue((bool) $oDB_Upgrade->rollback(), 'rollback failed');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table1_autoinc', $oDB_Upgrade->aDBTables), 'test table was not restored');

        OA_DB::setCaseSensitive();
        $aTbl_def_rest = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . 'table1_autoinc']);
        OA_DB::disableCaseSensitive();

        $aTbl_def_rest = $aTbl_def_rest['tables'][$this->prefix . 'table1_autoinc'];

        // also test field definition properties?

        $aDiffs = $oDB_Upgrade->oSchema->compareDefinitions($aTbl_def_orig, $aTbl_def_rest);
        $this->assertEquals('differences found in restored table', count($aDiffs) == 0);

        $this->assertFalse((bool) $this->_tableExists($table_bak, $oDB_Upgrade->aDBTables), 'backup table was not removed');

        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }

    /**
     * _verify methods look at the changeset and compile a tasklist
     * some verification of the tasks take place, eg, checking for existence of objects to be changed
     *
     */

    public function test_verifyTasksIndexesRemove(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_indexRemove.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_indexRemove.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksIndexesRemove(), 'failed _verifyTasksIndexesRemove');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['indexes']['remove']), 'failed creating task list: indexes remove');
        $this->assertEquals(1, count($aTaskList['indexes']['remove']), 'incorrect elements in task list: indexes remove');
        $this->assertEquals('index2', $aTaskList['indexes']['remove'][0]['name'], 'wrong index name');
        $this->assertEquals('table1', $aTaskList['indexes']['remove'][0]['table'], 'wrong table name');
        if (file_exists(MAX_PATH . '/var/changes_test_indexRemove.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_indexRemove.xml');
        }
    }

    /**
     * tests verification of adding an index as well as a primary and unique constraint
     *
     */
    public function test_verifyTasksIndexesAdd(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_indexAdd.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_indexAdd.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksIndexesAdd(), 'failed _verifyTasksIndexesAdd');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['indexes']['add']), 'failed creating task list: indexes add');
        $this->assertEquals(3, count($aTaskList['indexes']['add']), 'incorrect elements in task list: indexes add');

        $this->assertEquals('table2_pkey', $aTaskList['indexes']['add'][0]['name'], 'wrong index name');
        $this->assertEquals('table2', $aTaskList['indexes']['add'][0]['table'], 'wrong table name');
        $this->assertEquals(1, count($aTaskList['indexes']['add'][0]['cargo']), 'incorrect number of add index tasks in task list');
        $this->assertTrue(isset($aTaskList['indexes']['add'][0]['cargo']['indexes']), 'indexes cargo array not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][0]['cargo']['indexes']['table2_pkey']), 'index definition not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][0]['cargo']['indexes']['table2_pkey']['primary']), 'index primary not found in task add array');
        $this->assertFalse(isset($aTaskList['indexes']['add'][0]['cargo']['indexes']['table2_pkey']['unique']), 'index unique found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][0]['cargo']['indexes']['table2_pkey']['fields']), 'index fields not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][0]['cargo']['indexes']['table2_pkey']['fields']['b_id_field2']), 'index field not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][0]['cargo']['indexes']['table2_pkey']['fields']['b_id_field2']['sorting']), 'sorting not defined for field in task add array');

        $this->assertEquals('index_unique', $aTaskList['indexes']['add'][1]['name'], 'wrong index name');
        $this->assertEquals('table2', $aTaskList['indexes']['add'][1]['table'], 'wrong table name');
        $this->assertEquals(1, count($aTaskList['indexes']['add'][1]['cargo']), 'incorrect number of add index tasks in task list');
        $this->assertTrue(isset($aTaskList['indexes']['add'][1]['cargo']['indexes']), 'indexes cargo array not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][1]['cargo']['indexes']['index_unique']), 'index definition not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][1]['cargo']['indexes']['index_unique']['unique']), 'index unique not found in task add array');
        $this->assertFalse(isset($aTaskList['indexes']['add'][1]['cargo']['indexes']['index_unique']['primary']), 'index primary found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][1]['cargo']['indexes']['index_unique']['fields']), 'index fields not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][1]['cargo']['indexes']['index_unique']['fields']['b_id_field2']), 'index field not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][1]['cargo']['indexes']['index_unique']['fields']['b_id_field2']['sorting']), 'sorting not defined for field in task add array');

        $this->assertEquals('index_new', $aTaskList['indexes']['add'][2]['name'], 'wrong index name');
        $this->assertEquals('table2', $aTaskList['indexes']['add'][2]['table'], 'wrong table name');
        $this->assertEquals(1, count($aTaskList['indexes']['add'][2]['cargo']), 'incorrect number of add index tasks in task list');
        $this->assertTrue(isset($aTaskList['indexes']['add'][2]['cargo']['indexes']), 'indexes cargo array not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][2]['cargo']['indexes']['index_new']), 'index definition not found in task add array');
        $this->assertFalse(isset($aTaskList['indexes']['add'][2]['cargo']['indexes']['index_new']['unique']), 'index unique found in task add array');
        $this->assertFalse(isset($aTaskList['indexes']['add'][2]['cargo']['indexes']['index_new']['primary']), 'index primary found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][2]['cargo']['indexes']['index_new']['fields']), 'index fields not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][2]['cargo']['indexes']['index_new']['fields']['b_id_field2']), 'index field not found in task add array');
        $this->assertTrue(isset($aTaskList['indexes']['add'][2]['cargo']['indexes']['index_new']['fields']['b_id_field2']['sorting']), 'sorting not defined for field in task add array');
        if (file_exists(MAX_PATH . '/var/changes_test_indexAdd.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_indexAdd.xml');
        }
    }

    public function test_verifyTasksTablesAdd(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAdd.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAdd.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAdd(), 'failed _verifyTasksTablesAdd');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['tables']['add']), 'failed creating task list: tables add');
        $this->assertEquals(1, count($aTaskList['tables']['add']), 'incorrect elements in task list: tables add');
        $this->assertEquals('table_new', $aTaskList['tables']['add'][0]['name'], 'wrong table name');
        $this->assertEquals(2, count($aTaskList['tables']['add'][0]['cargo']), 'incorrect number of add table tasks in task list');
        $this->assertTrue(isset($aTaskList['tables']['add'][0]['cargo']['a_text_field_new']), 'a_text_field_new field not found in task add array');
        $this->assertTrue(isset($aTaskList['tables']['add'][0]['cargo']['b_id_field_new']), 'b_id_field_new field not found in task add array');
        $this->assertEquals(2, count($aTaskList['tables']['add'][0]['indexes']), 'incorrect number of add table indexes in task list');
        $this->assertEquals('table_new_pkey', $aTaskList['tables']['add'][0]['indexes'][0]['name'], 'index1_new not found in task index array');
        $this->assertEquals('table_new', $aTaskList['tables']['add'][0]['indexes'][0]['table'], 'wrong table in task index array');
        $this->assertEquals('index2_new', $aTaskList['tables']['add'][0]['indexes'][1]['name'], 'index2_new not found in task index array');
        $this->assertEquals('table_new', $aTaskList['tables']['add'][0]['indexes'][1]['table'], 'wrong table in task index array');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAdd.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAdd.xml');
        }
    }

    public function test_verifyTasksTablesRemove(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject('destructive');

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableRemove.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableRemove.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesRemove(), 'failed _verifyTasksTablesRemove');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['tables']['remove']), 'failed creating task list: tables remove');
        $this->assertEquals(1, count($aTaskList['tables']['remove']), 'incorrect elements in task list: tables remove');
        $this->assertEquals('table2', $aTaskList['tables']['remove'][0]['name'], 'wrong table name');
        if (file_exists(MAX_PATH . '/var/changes_test_tableRemove.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableRemove.xml');
        }
    }

    public function test_verifyTasksTablesRename(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableRename.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableRename.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);

        $this->_editChangesetTableRename($oDB_Upgrade, 'table1_rename', 'table1');

        $this->aOptions['split'] = false; // this is a rewrite of a previously split changeset, don't split it again
        $this->aOptions['rewrite'] = true; // this is a rewrite of a previously split changeset, don't split it again
        $result = $oDB_Upgrade->oSchema->dumpChangeset($oDB_Upgrade->aChanges, $this->aOptions);
        $this->aOptions['rewrite'] = false; // reset this var
        $this->aOptions['split'] = true; // reset this var
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesRename(), 'failed test_verifyTasksTablesRename');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['tables']['rename']), 'failed creating task list: tables rename');
        $this->assertEquals(1, count($aTaskList['tables']['rename']), 'incorrect elements in task list: tables rename');
        $this->assertEquals('table1_rename', $aTaskList['tables']['rename'][0]['name'], 'wrong new table name');
        $this->assertEquals('table1', $aTaskList['tables']['rename'][0]['cargo']['was'], 'wrong old table name');
        if (file_exists(MAX_PATH . '/var/changes_test_tableRename.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableRename.xml');
        }
    }

    /**
     * tests the verification of a variety of possible table alterations
     *
     */
    public function test_verifyTasksTablesAlter(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');

        // Test 1 : add field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter1.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter1.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: add field');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['fields']['add']), 'failed creating task list: fields add');
        $this->assertEquals(1, count($aTaskList['fields']['add']), 'incorrect elements in task list: fields add');
        $this->assertEquals('table1', $aTaskList['fields']['add'][0]['name'], 'wrong table name');
        $this->assertEquals('c_date_field_new', $aTaskList['fields']['add'][0]['field'], 'wrong field name');
        $this->assertEquals(1, count($aTaskList['fields']['add'][0]['cargo']), 'incorrect number of add fields tasks in task list');
        $this->assertTrue(isset($aTaskList['fields']['add'][0]['cargo']['add']['c_date_field_new']), 'c_date_field_new field not found in task add array');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter1.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter1.xml');
        }

        // Test 2 : change field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter2.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter2.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: change field');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['fields']['change']), 'failed creating task list: fields change');
        $this->assertEquals(1, count($aTaskList['fields']['change']), 'incorrect elements in task list: fields change');
        $this->assertEquals('table1', $aTaskList['fields']['change'][0]['name'], 'wrong table name');
        $this->assertEquals('a_text_field', $aTaskList['fields']['change'][0]['field'], 'wrong field name');
        $this->assertEquals(1, count($aTaskList['fields']['change'][0]['cargo']), 'incorrect number of change fields tasks in task list');
        $this->assertTrue(isset($aTaskList['fields']['change'][0]['cargo']['change']['a_text_field']), 'a_text_field field not found in task change array');
        $this->assertEquals('foo', $aTaskList['fields']['change'][0]['cargo']['change']['a_text_field']['definition']['default'], 'a_text_field default property not set in task change array');
        $this->assertEquals(64, $aTaskList['fields']['change'][0]['cargo']['change']['a_text_field']['definition']['length'], 'a_text_field length property not set in task change array');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter2.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter2.xml');
        }

        // Test 5 : change primary key field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter5.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter5.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: change field');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['fields']['change']), 'failed creating task list: fields change');
        $this->assertEquals(1, count($aTaskList['fields']['change']), 'incorrect elements in task list: fields change');
        $this->assertEquals('table1', $aTaskList['fields']['change'][0]['name'], 'wrong table name');
        $this->assertEquals('b_id_field', $aTaskList['fields']['change'][0]['field'], 'wrong field name');
        $this->assertEquals(1, count($aTaskList['fields']['change'][0]['cargo']), 'incorrect number of change fields tasks in task list');
        $this->assertTrue(isset($aTaskList['fields']['change'][0]['cargo']['change']['b_id_field']), 'b_id_field field not found in task change array');
        $this->assertTrue((bool) $aTaskList['fields']['change'][0]['cargo']['change']['b_id_field']['definition']['autoincrement'], 'b_id_field autoincrement property not set in task change array');
        $this->assertEquals(11, $aTaskList['fields']['change'][0]['cargo']['change']['b_id_field']['definition']['length'], 'b_id_field length property not set in task change array');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter5.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter5.xml');
        }

        // Test 4 : rename field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter4.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter4.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);

        $this->_editChangesetFieldRename($oDB_Upgrade, 'table1', 'b_id_field_renamed', 'b_id_field');

        $this->aOptions['split'] = false; // this is a rewrite of a previously split changeset, don't split it again
        $this->aOptions['rewrite'] = true; // this is a rewrite of a previously split changeset, don't split it again
        $result = $oDB_Upgrade->oSchema->dumpChangeset($oDB_Upgrade->aChanges, $this->aOptions);
        $this->aOptions['rewrite'] = false; // reset this var
        $this->aOptions['split'] = true; // reset this var
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: rename field');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['fields']['rename']), 'failed creating task list: fields rename');
        $this->assertEquals(1, count($aTaskList['fields']['rename']), 'incorrect elements in task list: fields rename');
        $this->assertEquals('table1', $aTaskList['fields']['rename'][0]['name'], 'wrong table name');
        $this->assertEquals('b_id_field', $aTaskList['fields']['rename'][0]['field'], 'wrong field name');
        $this->assertEquals(1, count($aTaskList['fields']['rename'][0]['cargo']['rename']), 'incorrect number of rename fields tasks in task list');
        $this->assertTrue(isset($aTaskList['fields']['rename'][0]['cargo']['rename']['b_id_field']), 'b_id_field field not found in task change array');
        $this->assertEquals('b_id_field_renamed', $aTaskList['fields']['rename'][0]['cargo']['rename']['b_id_field']['name'], 'b_id_field wrong value in task change array');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter4.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter4.xml');
        }

        // Test 6 : add primary key field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter6.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter6.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: add primary key field');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['fields']['add']), 'failed creating task list: fields add');
        $this->assertEquals(1, count($aTaskList['fields']['add']), 'incorrect elements in task list: fields add');
        $this->assertEquals('table2', $aTaskList['fields']['add'][0]['name'], 'wrong table name');
        $this->assertEquals('b_id_field_pk', $aTaskList['fields']['add'][0]['field'], 'wrong field name');
        $this->assertEquals(1, count($aTaskList['fields']['add'][0]['cargo']), 'incorrect number of add fields tasks in task list');
        $this->assertTrue(isset($aTaskList['fields']['add'][0]['cargo']['add']['b_id_field_pk']), 'b_id_field_pk field not found in task add array');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter6.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter6.xml');
        }

        // Test 3 : remove field
        $oDB_Upgrade = $this->_newDBUpgradeObject('destructive');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter3.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter3.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: remove field');
        $aTaskList = $oDB_Upgrade->aTaskList;
        $this->assertTrue(isset($aTaskList['fields']['remove']), 'failed creating task list: fields remove');
        $this->assertEquals(1, count($aTaskList['fields']['remove']), 'incorrect elements in task list: fields remove');
        $this->assertEquals('table1', $aTaskList['fields']['remove'][0]['name'], 'wrong table name');
        $this->assertEquals('a_text_field', $aTaskList['fields']['remove'][0]['field'], 'wrong field name');
        $this->assertEquals(1, count($aTaskList['fields']['remove'][0]['cargo']['remove']), 'incorrect number of remove fields tasks in task list');
        $this->assertTrue(isset($aTaskList['fields']['remove'][0]['cargo']['remove']['a_text_field']), 'a_text_field field not found in task change array');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter3.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter3.xml');
        }
    }

    /**
     * _execute methods look items in the tasklist and execute them
     * the external migration calls are mocked
     *
     */
    public function test_executeTasksIndexesRemove(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_indexRemove.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_indexRemove.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksIndexesRemove(), 'failed _verifyTasksIndexesRemove');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, [
            'beforeRemoveIndex__table1__index2',
            'afterRemoveIndex__table1__index2',
        ]);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeRemoveIndex__table1__index2')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterRemoveIndex__table1__index2')->willReturn(true);

        OA_DB::setCaseSensitive();
        $aConstraints = $oDB_Upgrade->oSchema->db->manager->listTableConstraints($this->prefix . 'table1');
        OA_DB::disableCaseSensitive();

        $this->assertTrue(in_array($this->prefix . 'table1_index2', $aConstraints), 'index2 not found');

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksIndexesRemove(), 'failed _executeTasksIndexesRemove');

        OA_DB::setCaseSensitive();
        $aConstraints = $oDB_Upgrade->oSchema->db->manager->listTableConstraints($this->prefix . 'table1');
        OA_DB::disableCaseSensitive();

        $this->assertFalse(in_array($this->prefix . 'table1_index2', $aConstraints), 'index2 found');
        if (file_exists(MAX_PATH . '/var/changes_test_indexRemove.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_indexRemove.xml');
        }
        if (file_exists(MAX_PATH . '/var/changes_test_indexRemove.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_indexRemove.xml');
        }
    }

    /**
     * tests execution of adding an index as well as a primary and unique constraint
     *
     */
    public function test_executeTasksIndexesAdd(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_indexAdd.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_indexAdd.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksIndexesAdd(), 'failed _verifyTasksIndexesAdd');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, [
            'beforeAddIndex__table2__table2_pkey',
            'afterAddIndex__table2__table2_pkey',
            'beforeAddIndex__table2__index_unique',
            'afterAddIndex__table2__index_unique',
            'beforeAddIndex__table2__index_new',
            'afterAddIndex__table2__index_new',
        ]);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeAddIndex__table2__table2_pkey')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterAddIndex__table2__table2_pkey')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeAddIndex__table2__index_unique')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterAddIndex__table2__index_unique')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeAddIndex__table2__index_new')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterAddIndex__table2__index_new')->willReturn(true);

        OA_DB::setCaseSensitive();
        $aConstraints = $oDB_Upgrade->oSchema->db->manager->listTableConstraints($this->prefix . 'table2');
        OA_DB::disableCaseSensitive();

        $this->assertFalse(in_array($this->prefix . 'table2_pkey', $aConstraints), 'table2_pkey found');
        $this->assertFalse(in_array('index_unique', $aConstraints), 'index_unique found');

        OA_DB::setCaseSensitive();
        $aIndexes = $oDB_Upgrade->oSchema->db->manager->listTableIndexes($this->prefix . 'table2');
        OA_DB::disableCaseSensitive();

        $this->assertFalse(in_array('index_new', $aIndexes), 'index_new found');

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksIndexesAdd(), 'failed _executeTasksIndexesAdd');

        OA_DB::setCaseSensitive();
        $aConstraints = $oDB_Upgrade->oSchema->db->manager->listTableConstraints($this->prefix . 'table2');
        OA_DB::disableCaseSensitive();

        $this->assertTrue(in_array($this->prefix . 'table2_pkey', $aConstraints), 'table2_pkey not found');
        $this->assertTrue(in_array($this->prefix . 'table2_index_unique', $aConstraints), 'index_unique not found');

        OA_DB::setCaseSensitive();
        $aIndexes = $oDB_Upgrade->oSchema->db->manager->listTableIndexes($this->prefix . 'table2');
        OA_DB::disableCaseSensitive();

        $this->assertTrue(in_array($this->prefix . 'table2_index_new', $aIndexes), 'index_new not found');
        if (file_exists(MAX_PATH . '/var/changes_test_indexAdd.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_indexAdd.xml');
        }
    }

    public function test_executeTasksTablesAdd(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $oDB_Upgrade->aChanges['affected_tables']['constructive'] = ['table2'];

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAdd.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAdd.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAdd(), 'failed _verifyTasksTablesAdd');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeAddTable__table_new', 'afterAddTable__table_new']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeAddTable__table_new')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterAddTable__table_new')->willReturn(true);

        $oDB_Upgrade->oTable->init($this->path . 'schema_test_tableAdd.xml');
        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesAdd(), 'failed _executeTasksTablesAdd');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table_new', $oDB_Upgrade->aDBTables), 'table_new not found');
        //$this->assertTrue(in_array($oDB_Upgrade->prefix.'table_new', $oDB_Upgrade->aDBTables),'table_new not found');
        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table_new');
        $this->assertTrue(in_array('b_id_field_new', $aDBFields), 'b_id_field_new not found in table_new');
        $this->assertTrue(in_array('a_text_field_new', $aDBFields), 'a_text_field_new not found in table_new');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAdd.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAdd.xml');
        }
    }

    public function test_executeTasksTablesRemove(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject('destructive');

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableRemove.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableRemove.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesRemove(), 'failed _verifyTasksTablesRemove');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeRemoveTable__table2', 'afterRemoveTable__table2']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeRemoveTable__table2')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterRemoveTable__table2')->willReturn(true);

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table2', $oDB_Upgrade->aDBTables), 'table2 not found');

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesRemove(), 'failed _executeTasksTablesRemove');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertFalse((bool) $this->_tableExists('table2', $oDB_Upgrade->aDBTables), 'table2 found');
        if (file_exists(MAX_PATH . '/var/changes_test_tableRemove.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableRemove.xml');
        }
    }

    public function test_executeTasksTablesRename(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableRename.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);

        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableRename.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);

        $this->_editChangesetTableRename($oDB_Upgrade, 'table1_rename', 'table1');

        $this->aOptions['split'] = false; // this is a rewrite of a previously split changeset, don't split it again
        $this->aOptions['rewrite'] = true; // this is a rewrite of a previously split changeset, don't split it again
        $result = $oDB_Upgrade->oSchema->dumpChangeset($oDB_Upgrade->aChanges, $this->aOptions);
        $this->aOptions['rewrite'] = false; // reset this var
        $this->aOptions['split'] = true; // reset this var
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesRename(), 'failed test_verifyTasksTablesRename');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertFalse((bool) $this->_tableExists('table1_rename', $oDB_Upgrade->aDBTables), 'table1_rename found');
        $this->assertTrue((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'table1 not found');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeRenameTable__table1_rename', 'afterRenameTable__table1_rename']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeRenameTable__table1_rename')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterRenameTable__table1_rename')->willReturn(true);

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesRename(), 'failed _executeTasksTablesRename');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table1_rename', $oDB_Upgrade->aDBTables), 'table1_rename not found');
        $this->assertFalse((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'table1 found');

        $oTable = new OA_DB_Table();
        $this->assertTrue((bool) $oTable->dropTable($this->prefix . 'table1_rename'), 'error dropping table1_rename');

        if (file_exists(MAX_PATH . '/var/changes_test_tableRename.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableRename.xml');
        }
    }

    /**
     * test the execution of a variety of table alterations
     *
     */
    public function test_executeTasksTablesAlter(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $aPrev_definition = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_original.xml');

        // Test 1 : add field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter1.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter1.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: add field');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'table1 not found');
        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table1');
        $this->assertFalse(in_array('c_date_field_new', $aDBFields), 'c_date_field_new found in table1');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeAddField__table1__c_date_field_new', 'afterAddField__table1__c_date_field_new']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeAddField__table1__c_date_field_new')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterAddField__table1__c_date_field_new')->willReturn(true);

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesAlter(), 'failed _executeTasksTablesAlter: add field');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'table1 not found');
        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table1');
        $this->assertTrue(in_array('c_date_field_new', $aDBFields), 'c_date_field_new not found in table1');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter1.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter1.xml');
        }

        // Test 2 : change field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter2.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter2.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: change field');

        OA_DB::setCaseSensitive();
        $aDef = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . 'table1']);
        OA_DB::disableCaseSensitive();

        $this->assertEquals('', $aDef['tables'][$this->prefix . 'table1']['fields']['a_text_field']['default'], 'wrong original default value');
        $this->assertEquals(32, $aDef['tables'][$this->prefix . 'table1']['fields']['a_text_field']['length'], 'wrong original length value');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeAlterField__table1__a_text_field', 'afterAlterField__table1__a_text_field']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeAlterField__table1__a_text_field')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterAlterField__table1__a_text_field')->willReturn(true);

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesAlter(), 'failed _executeTasksTablesAlter: change field');

        OA_DB::setCaseSensitive();
        $aDef = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . 'table1']);
        OA_DB::disableCaseSensitive();

        $this->assertEquals('foo', $aDef['tables'][$this->prefix . 'table1']['fields']['a_text_field']['default'], 'wrong assigned default value');
        $this->assertEquals(64, $aDef['tables'][$this->prefix . 'table1']['fields']['a_text_field']['length'], 'wrong assigned length value');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter2.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter2.xml');
        }

        // Test 5 : change primary key field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter5.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter5.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: change field');

        OA_DB::setCaseSensitive();
        $aDef = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . 'table1']);
        OA_DB::disableCaseSensitive();

        $this->assertFalse(isset($aDef['tables'][$this->prefix . 'table1']['fields']['b_id_field']['autoincrement']), 'wrong original autoincrement value');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeAlterField__table1__b_id_field', 'afterAlterField__table1__b_id_field']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeAlterField__table1__b_id_field')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterAlterField__table1__b_id_field')->willReturn(true);

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesAlter(), 'failed _executeTasksTablesAlter: change field');

        OA_DB::setCaseSensitive();
        $aDef = $oDB_Upgrade->oSchema->getDefinitionFromDatabase([$this->prefix . 'table1']);
        OA_DB::disableCaseSensitive();

        $this->assertTrue((bool) $aDef['tables'][$this->prefix . 'table1']['fields']['b_id_field']['autoincrement'], 'wrong assigned autoincrement value');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter5.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter5.xml');
        }

        // MySQL-only
        //$this->assertEqual($aDef['tables'][$this->prefix.'table1']['fields']['b_id_field']['length'],11,'wrong assigned length value');

        // Test 4 : rename field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter4.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter4.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);

        $this->_editChangesetFieldRename($oDB_Upgrade, 'table1', 'b_id_field_renamed', 'b_id_field');

        $this->aOptions['split'] = false; // this is a rewrite of a previously split changeset, don't split it again
        $this->aOptions['rewrite'] = true; // this is a rewrite of a previously split changeset, don't split it again
        $result = $oDB_Upgrade->oSchema->dumpChangeset($oDB_Upgrade->aChanges, $this->aOptions);
        $this->aOptions['rewrite'] = false; // reset this var
        $this->aOptions['split'] = true; // reset this var
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: rename field');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'table1 not found');
        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table1');
        $this->assertTrue(in_array('b_id_field', $aDBFields), 'b_id_field not found in table1');
        $this->assertFalse(in_array('b_id_field_renamed', $aDBFields), 'b_id_field_renamed found in table1');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeRenameField__table1__b_id_field_renamed', 'afterRenameField__table1__b_id_field_renamed']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeRenameField__table1__b_id_field_renamed')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterRenameField__table1__b_id_field_renamed')->willReturn(true);

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesAlter(), 'failed _executeTasksTablesAlter: rename field');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table1', $oDB_Upgrade->aDBTables), 'table1 not found');
        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table1');
        $this->assertFalse(in_array('b_id_field', $aDBFields), 'b_id_field found in table1');
        $this->assertTrue(in_array('b_id_field_renamed', $aDBFields), 'b_id_field_renamed not found in table1');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter4.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter4.xml');
        }

        // Test 6 : add primary key field
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter6.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter6.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: add primary key field');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table2', $oDB_Upgrade->aDBTables), 'table2 not found');
        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table2');
        $this->assertFalse(in_array('b_id_field_pk', $aDBFields), 'b_id_field_pk found in table2');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeAddField__table2__b_id_field_pk', 'afterAddField__table2__b_id_field_pk']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeAddField__table2__b_id_field_pk')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterAddField__table2__b_id_field_pk')->willReturn(true);

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesAlter(), 'failed _executeTasksTablesAlter: add primary key field');

        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $this->assertTrue((bool) $this->_tableExists('table2', $oDB_Upgrade->aDBTables), 'table2 not found');
        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table2');
        $this->assertTrue(in_array('b_id_field_pk', $aDBFields), 'b_id_field_pk not found in table1');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter6.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter6.xml');
        }

        // Test 3 : remove field
        $oDB_Upgrade = $this->_newDBUpgradeObject('destructive');
        $oDB_Upgrade->aDefinitionNew = $oDB_Upgrade->oSchema->parseDatabaseDefinitionFile($this->path . 'schema_test_tableAlter3.xml');
        $aChanges_write = $oDB_Upgrade->oSchema->compareDefinitions($oDB_Upgrade->aDefinitionNew, $aPrev_definition);
        $this->aOptions['output'] = MAX_PATH . '/var/changes_test_tableAlter3.xml';
        $result = $oDB_Upgrade->oSchema->dumpChangeset($aChanges_write, $this->aOptions);
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile($this->aOptions['output']);
        $oDB_Upgrade->aDBTables = $oDB_Upgrade->_listTables();
        $oDB_Upgrade->aTaskList = [];
        $this->assertTrue((bool) $oDB_Upgrade->_verifyTasksTablesAlter(), 'failed _verifyTasksTablesAlter: remove field');

        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table1');
        $this->assertTrue(in_array('a_text_field', $aDBFields), 'a_text_field not found in table1');

        $oDB_Upgrade->oMigrator = $this->createPartialMock(DB_Upgrade_Test_Migration::class, ['beforeRemoveField__table1__a_text_field', 'afterRemoveField__table1__a_text_field']);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('beforeRemoveField__table1__a_text_field')->willReturn(true);
        $oDB_Upgrade->oMigrator->expects($this->once())->method('afterRemoveField__table1__a_text_field')->willReturn(true);

        $this->assertTrue((bool) $oDB_Upgrade->_executeTasksTablesAlter(), 'failed _executeTasksTablesAlter: remove field');

        $aDBFields = $oDB_Upgrade->oSchema->db->manager->listTableFields($this->prefix . 'table1');
        $this->assertFalse(in_array('a_text_field', $aDBFields), 'a_text_field found in table1');
        if (file_exists(MAX_PATH . '/var/changes_test_tableAlter3.xml')) {
            @unlink(MAX_PATH . '/var/changes_test_tableAlter3.xml');
        }
    }

    public function _tableExists($tablename, $aExistingTables)
    {
        return in_array($this->prefix . $tablename, $aExistingTables);
    }

    /**
     * internal function to set up some test tables
     *
     * @param mdb2 connection $oDbh
     */
    public function _createTestTables($oDbh)
    {
        $this->_dropTestTables($oDbh);
        $conf = &$GLOBALS['_MAX']['CONF'];
        $conf['table']['split'] = false;
        $oTable = new OA_DB_Table();
        $oTable->init($this->path . 'schema_test_original.xml');
        $this->assertTrue((bool) $oTable->createTable('table1'), 'error creating test table1');
        $this->assertTrue((bool) $oTable->createTable('table2'), 'error creating test table2');
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue((bool) $this->_tableExists('table1', $aExistingTables), '_createTestTables');
        $this->assertTrue((bool) $this->_tableExists('table2', $aExistingTables), '_createTestTables');
        return $oTable->aDefinition;
    }

    public function _dropTestTables($oDbh)
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $conf['table']['split'] = false;
        $oTable = new OA_DB_Table();
        $oTable->init($this->path . 'schema_test_original.xml');
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        OA_DB::setCaseSensitive();
        if ($this->_tableExists('table1', $aExistingTables)) {
            $this->assertTrue((bool) $oTable->dropTable($this->prefix . 'table1'), 'error dropping test table1');
        }
        if ($this->_tableExists('table2', $aExistingTables)) {
            $this->assertTrue((bool) $oTable->dropTable($this->prefix . 'table2'), 'error dropping test table2');
        }

        OA_DB::disableCaseSensitive();
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertFalse((bool) $this->_tableExists('table1', $aExistingTables), '_dropTestTables');
        $this->assertFalse((bool) $this->_tableExists('table2', $aExistingTables), '_dropTestTables');
    }

    /**
     * internal function to set up some a test table with an autoincrement field
     *
     * @param mdb2 connection $oDbh
     */
    public function _createTestTableAutoInc($oDbh)
    {
        $this->_dropTestTables($oDbh);
        $conf = &$GLOBALS['_MAX']['CONF'];
        $conf['table']['split'] = false;
        $oTable = new OA_DB_Table();
        $oTable->init($this->path . 'schema_test_autoinc.xml');
        $this->assertTrue((bool) $oTable->createTable('table1_autoinc'), 'error creating test table1_autoinc');
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue((bool) $this->_tableExists('table1_autoinc', $aExistingTables), '_createTestTableAutoInc');
    }

    public function _dropTestTableAutoInc($oDbh)
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $conf['table']['split'] = false;
        $oTable = new OA_DB_Table();
        $oTable->init($this->path . 'schema_test_autoinc.xml');
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        if ($this->_tableExists('table1_autoinc', $aExistingTables)) {
            $this->assertTrue((bool) $oTable->dropTable($this->prefix . 'table1_autoinc'), 'error dropping test table1_autoinc');
        }
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertFalse((bool) $this->_tableExists('table1_autoinc', $aExistingTables), '_dropTestTableAutoInc');
    }
    /**
     * internal function to return an initialised db_upgrade object for testing
     *
     * @param string $timing
     * @return object
     */
    public function _newDBUpgradeObject($timing = 'constructive')
    {
        $oDB_Upgrade = new OA_DB_Upgrade();
        $oDB_Upgrade->initMDB2Schema();
        $oDB_Upgrade->timingStr = $timing;
        $oDB_Upgrade->timingInt = ($timing ? 0 : 1);
        $oDB_Upgrade->prefix = $this->prefix;
        $oDB_Upgrade->schema = 'tables_core';
        $oDB_Upgrade->versionTo = 2;
        $this->_createTestTables($oDB_Upgrade->oSchema->db);
        $oDB_Upgrade->logFile = MAX_PATH . "/var/DB_Upgrade.test.log";

        $oDBAuditor = new OA_DB_UpgradeAuditor();
        $this->assertTrue((bool) $oDBAuditor->init($oDB_Upgrade->oSchema->db), 'error initialising upgrade auditor, probable error creating database action table');
        $oDBAuditor->setKeyParams(['schema_name' => $oDB_Upgrade->schema,
            'version' => $oDB_Upgrade->versionTo,
            'timing' => $oDB_Upgrade->timingInt,
        ]);
        $oDB_Upgrade->oAuditor = &$oDBAuditor;
        return $oDB_Upgrade;
    }

    /**
     * internal
     * emulates work done by oSchema when dev edits a changest
     * this modifies a changeset array for renaming tables
     */
    public function _editChangesetTableRename(&$oDB_Upgrade, $table_name, $table_name_was)
    {
        if (isset($oDB_Upgrade->aChanges['constructive']['tables']['add'][$table_name])) {
            unset($oDB_Upgrade->aChanges['constructive']['tables']['add'][$table_name]);
            if (empty($oDB_Upgrade->aChanges['constructive']['tables']['add'])) {
                unset($oDB_Upgrade->aChanges['constructive']['tables']['add']);
            }
            $oDB_Upgrade->aChanges['constructive']['tables']['rename'][$table_name]['was'] = $table_name_was;
            if (isset($oDB_Upgrade->aChanges['destructive']['tables']['remove'][$table_name_was])) {
                unset($oDB_Upgrade->aChanges['destructive']['tables']['remove'][$table_name_was]);
                if (empty($oDB_Upgrade->aChanges['destructive']['tables']['remove'])) {
                    unset($oDB_Upgrade->aChanges['destructive']['tables']['remove']);
                }
            }
        }
    }

    /**
     * internal
     * emulates work done by oSchema when dev edits a changest
     * this modifies a changeset array for renaming fields
     */
    public function _editChangesetFieldRename(&$oDB_Upgrade, $table_name, $field_name, $field_name_was)
    {
        $oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name]['rename']['fields'][$field_name]['was'] = $field_name_was;
        if (isset($oDB_Upgrade->aChanges['destructive']['tables']['change'][$table_name]['remove'][$field_name_was])) {
            unset($oDB_Upgrade->aChanges['destructive']['tables']['change'][$table_name]['remove'][$field_name_was]);
            if (empty($oDB_Upgrade->aChanges['destructive']['tables']['change'][$table_name]['remove'])) {
                unset($oDB_Upgrade->aChanges['destructive']['tables']['change'][$table_name]['remove']);
            }
            if (empty($oDB_Upgrade->aChanges['destructive']['tables']['change'][$table_name])) {
                unset($oDB_Upgrade->aChanges['destructive']['tables']['change'][$table_name]);
            }
            if (empty($oDB_Upgrade->aChanges['destructive']['tables']['change'])) {
                unset($oDB_Upgrade->aChanges['destructive']['tables']['change']);
            }
        }
        if (isset($oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name]['add']['fields'][$field_name])) {
            unset($oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name]['add']['fields'][$field_name]);
            if (empty($oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name]['add']['fields'])) {
                unset($oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name]['add']['fields']);
            }
            if (empty($oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name]['add'])) {
                unset($oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name]['add']);
            }
            if (empty($oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name])) {
                unset($oDB_Upgrade->aChanges['constructive']['tables']['change'][$table_name]);
            }
            if (empty($oDB_Upgrade->aChanges['constructive']['tables']['change'])) {
                unset($oDB_Upgrade->aChanges['constructive']['tables']['change']);
            }
        }
    }
}
