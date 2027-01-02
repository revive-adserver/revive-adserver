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

use OA_DB_Upgrade;
use OA_DB_UpgradeAuditor;
use PEAR;
use PHPUnit\Framework\Attributes\Group;
use postscript_tables_core_2;
use prescript_tables_core_2;
use ReflectionClass;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/DB.php';
require_once MAX_PATH . '/lib/OA/DB/Table.php';
require_once MAX_PATH . '/lib/OA/Upgrade/DB_Upgrade.php';
require_once(MAX_PATH . '/lib/OA/Upgrade/DB_UpgradeAuditor.php');
/**
 * A class for testing the Openads_DB_Upgrade class.
 *
 * @package    OpenX Upgrade
 * @subpackage TestSuite
 */
#[Group('up')]
class DB_UpgradeScriptsTest extends TestCase
{
    public function testFailedFieldAndIndexMigrationHooks(): void
    {
        $upgrade = (new ReflectionClass(OA_DB_Upgrade::class))->newInstanceWithoutConstructor();
        $upgrade->timingStr = 'constructive';
        $upgrade->oMigrator = new class () {
            public function fail()
            {
                return false;
            }

            public function succeed()
            {
                return true;
            }
        };
        $upgrade->aChanges['hooks']['constructive']['tables']['example'] = [
            'fields' => ['field' => ['beforeAddField' => 'fail']],
            'indexes' => ['idx' => ['beforeAddIndex' => 'fail']],
        ];
        $this->assertTrue((bool) PEAR::isError($upgrade->_executeMigrationMethodField('example', 'field', 'beforeAddField')));
        $this->assertTrue((bool) PEAR::isError($upgrade->_executeMigrationMethodIndex('example', 'idx', 'beforeAddIndex')));
        $this->assertFalse((bool) $upgrade->_executeMigrationMethodField('example', 'missing', 'beforeAddField'));
        $this->assertFalse((bool) $upgrade->_executeMigrationMethodIndex('example', 'missing', 'beforeAddIndex'));

        $upgrade->aChanges['hooks']['constructive']['tables']['example'] = [
            'fields' => ['field' => ['beforeAddField' => 'succeed']],
            'indexes' => ['idx' => ['beforeAddIndex' => 'succeed']],
        ];
        $this->assertSame(true, $upgrade->_executeMigrationMethodField('example', 'field', 'beforeAddField'));
        $this->assertSame(true, $upgrade->_executeMigrationMethodIndex('example', 'idx', 'beforeAddIndex'));
    }

    public function testFailedHooksHaltBeforeChangingSchema(): void
    {
        foreach (['field', 'index'] as $kind) {
            $upgrade = $this->createPartialMock(OA_DB_Upgrade::class, [
                '_listIndexes', '_listConstraints',
            ]);
            $upgrade->method('_listIndexes')->willReturn([]);
            $upgrade->method('_listConstraints')->willReturn([]);
            $upgrade->prefix = '';
            $upgrade->timingStr = 'constructive';
            $upgrade->continue = true;
            $upgrade->oMigrator = new class () {
                public function fail()
                {
                    return false;
                }
            };
            $upgrade->aChanges['hooks']['constructive']['tables']['example'] = [
                'fields' => ['field' => ['beforeAddField' => 'fail']],
                'indexes' => ['idx' => ['beforeAddIndex' => 'fail']],
            ];
            $manager = new class () {
                public $changes = [];

                public function alterTable($table, $changes, $check)
                {
                    $this->changes[] = 'alterTable';
                    return true;
                }

                public function createIndex($table, $index, $definition)
                {
                    $this->changes[] = 'createIndex';
                    return true;
                }
            };
            $upgrade->oSchema = (object) ['db' => (object) ['manager' => $manager]];
            $upgrade->oTable = new class () {
                public function _generateIndexName($table, $index)
                {
                    return $index;
                }
            };

            if ($kind === 'field') {
                $upgrade->aTaskList['fields']['add'] = [['name' => 'example', 'field' => 'field', 'cargo' => []]];
                $this->assertFalse((bool) $upgrade->_executeTasksTablesAlter());
            } else {
                $this->assertFalse((bool) $upgrade->_createAllIndexes(['indexes' => ['idx' => ['fields' => []]]], 'example'));
            }
            $this->assertFalse((bool) $upgrade->continue);
            $this->assertEquals([], $manager->changes);
        }
    }

    public function test_prepPreScript(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $this->assertTrue((bool) $oDB_Upgrade->prepPreScript(MAX_PATH . '/lib/OA/Upgrade/tests/data/prescript_tables_core_2.php'));
        $this->assertInstanceOf(prescript_tables_core_2::class, $oDB_Upgrade->oPreScript, 'prescript class instance error');
    }

    public function test_runPreScript(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $this->assertTrue((bool) $oDB_Upgrade->prepPreScript(MAX_PATH . '/lib/OA/Upgrade/tests/data/prescript_tables_core_2.php'));
        $oDB_Upgrade->_setTiming('', DB_UPGRADE_TIMING_CONSTRUCTIVE_DEFAULT);
        $this->assertEquals('constructive', $oDB_Upgrade->timingStr);
        $this->assertEquals('returned constructive prescript_tables_core_2', $oDB_Upgrade->runPreScript(['sent prescript_tables_core_2']), 'prescript execution error');
        $oDB_Upgrade->_setTiming('', DB_UPGRADE_TIMING_DESTRUCTIVE_DEFAULT);
        $this->assertEquals('destructive', $oDB_Upgrade->timingStr);
        $this->assertEquals('returned destructive prescript_tables_core_2', $oDB_Upgrade->runPreScript(['sent prescript_tables_core_2']), 'prescript execution error');
    }

    public function test_prepPostScript(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $this->assertTrue((bool) $oDB_Upgrade->prepPostScript(MAX_PATH . '/lib/OA/Upgrade/tests/data/postscript_tables_core_2.php'));
        $this->assertInstanceOf(postscript_tables_core_2::class, $oDB_Upgrade->oPostScript, 'postscript class instance error');
    }

    public function test_runPostScript(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $this->assertTrue((bool) $oDB_Upgrade->prepPostScript(MAX_PATH . '/lib/OA/Upgrade/tests/data/postscript_tables_core_2.php'));
        $oDB_Upgrade->_setTiming('', DB_UPGRADE_TIMING_CONSTRUCTIVE_DEFAULT);
        $this->assertEquals('constructive', $oDB_Upgrade->timingStr);
        $this->assertEquals('returned constructive postscript_tables_core_2', $oDB_Upgrade->runPostScript(['sent postscript_tables_core_2']), 'postscript execution error');
        $oDB_Upgrade->_setTiming('', DB_UPGRADE_TIMING_DESTRUCTIVE_DEFAULT);
        $this->assertEquals('destructive', $oDB_Upgrade->timingStr);
        $this->assertEquals('returned destructive postscript_tables_core_2', $oDB_Upgrade->runPostScript(['sent postscript_tables_core_2']), 'ppstscript execution error');
    }

    /**
     * a problem with mdb2_schema is that field definitions are held in arrays that are not ordered
     * this is a problem when it comes to creating a multi-key index that must be ordered properly
     * mdb2_schema will be patched to define an 'order' key for an index field definition
     * this method sorts the fields into the right order
     *
     */
    public function test_sortIndexFields(): void
    {
        $fields = 'B_field1, E_field2, A_field3, D_field4, C_field5';
        $aFields = explode(',', $fields);
        $aResult = ['fields' => [
            $aFields[3] => ['order' => '4', 'sorting' => 'ascending'],
            $aFields[1] => ['order' => '2', 'sorting' => 'ascending'],
            $aFields[4] => ['order' => '5', 'sorting' => 'ascending'],
            $aFields[2] => ['order' => '3', 'sorting' => 'ascending'],
            $aFields[0] => ['order' => '1', 'sorting' => 'ascending'],
        ],
        ];
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $aResult = $oDB_Upgrade->_sortIndexFields($aResult);
        $i = 0;
        foreach ($aResult['fields'] as $field_name => $field_def) {
            $this->assertEquals($field_name, $aFields[$i], 'field in wrong position');
            $i++;
        }
    }

    public function test_getPreviousTablename(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile(MAX_PATH . '/lib/OA/Upgrade/tests/data/changes_test_rename.xml');
        $this->assertEquals('table1', $oDB_Upgrade->_getPreviousTablename('table1_renamed'), 'wrong previous table name');
    }

    public function test_getPreviousFieldname(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();
        $oDB_Upgrade->aChanges = $oDB_Upgrade->oSchema->parseChangesetDefinitionFile(MAX_PATH . '/lib/OA/Upgrade/tests/data/changes_test_rename.xml');
        $this->assertEquals('b_id_field', $oDB_Upgrade->_getPreviousFieldname('table1', 'b_id_field_renamed'), 'wrong previous field name');
    }

    public function _newDBUpgradeObject($timing = 'constructive')
    {
        $oDB_Upgrade = new OA_DB_Upgrade();
        $oDB_Upgrade->initMDB2Schema();
        $oDB_Upgrade->timingStr = $timing;
        $oDB_Upgrade->timingInt = ($timing ? 0 : 1);
        $oDB_Upgrade->schema = 'tables_core';
        $oDB_Upgrade->prefix = '';
        $oDB_Upgrade->versionTo = 2;
        $oDB_Upgrade->logFile = MAX_PATH . "/var/DB_Upgrade.test.log";
        return $oDB_Upgrade;
    }

    public function test_prepRollbackByAuditId(): void
    {
        $oDB_Upgrade = $this->createPartialMock(OA_DB_Upgrade::class, ['_listTables']);

        $oDB_Upgrade->initMDB2Schema();
        $oDB_Upgrade->timingStr = '';
        $oDB_Upgrade->timingInt = 0;
        $oDB_Upgrade->schema = 'tables_core';
        $oDB_Upgrade->prefix = '';
        $oDB_Upgrade->versionTo = 2;
        $oDB_Upgrade->logFile = MAX_PATH . "/var/DB_Upgrade.test.log";

        $aDBTables = [0 => $oDB_Upgrade->prefix . 'z_table1_bak1',
            1 => $oDB_Upgrade->prefix . 'z_table1_bak2',
            2 => $oDB_Upgrade->prefix . 'z_table1_bak3',
            3 => $oDB_Upgrade->prefix . 'table2',
            4 => $oDB_Upgrade->prefix . 'table3',
        ];
        $oDB_Upgrade->expects($this->once())->method('_listTables')->willReturn($aDBTables);
        $oDB_Upgrade->oAuditor = $this->createPartialMock(OA_DB_UpgradeAuditor::class, ['queryAuditBackupTablesByUpgradeId',
            'queryAuditAddedTablesByUpgradeId',
            'queryAuditUpgradeStartedByUpgradeId',
        ]);

        $aBackups = [
            0 => [
                'database_action_id' => 1,
                'upgrade_action_id' => 1,
                'schema_name' => 'tables_core',
                'version' => '900',
                'timing' => 0,
                'tablename' => 'table1',
                'tablename_backup' => 'z_table1_bak1',
                'table_backup_schema' => '',
            ],
            1 => [
                'database_action_id' => 2,
                'upgrade_action_id' => 1,
                'schema_name' => 'tables_core',
                'version' => '900',
                'timing' => 1,
                'tablename' => 'table1',
                'tablename_backup' => 'z_table1_bak2',
                'table_backup_schema' => '',
            ],
            2 => [
                'database_action_id' => 3,
                'upgrade_action_id' => 1,
                'schema_name' => 'tables_core',
                'version' => '901',
                'timing' => 0,
                'tablename' => 'table1',
                'tablename_backup' => 'z_table1_bak3',
                'table_backup_schema' => '',
            ],
        ];
        $oDB_Upgrade->oAuditor->expects($this->once())->method('queryAuditBackupTablesByUpgradeId')->willReturn($aBackups);

        $aAdded = [
            0 => [
                'database_action_id' => 10,
                'upgrade_action_id' => 1,
                'schema_name' => 'tables_core',
                'version' => '910',
                'timing' => 0,
                'tablename' => 'table2',
                'tablename_backup' => '',
                'table_backup_schema' => '',
            ],
            1 => [
                'database_action_id' => 11,
                'upgrade_action_id' => 1,
                'schema_name' => 'tables_core',
                'version' => '910',
                'timing' => 0,
                'tablename' => 'table3',
                'tablename_backup' => '',
                'table_backup_schema' => '',
            ],
        ];

        $oDB_Upgrade->oAuditor->expects($this->once())->method('queryAuditAddedTablesByUpgradeId')->willReturn($aAdded);

        $aSchemaInfo = [0 => ['schema_name' => 'test_schema',
            'info2' => 999,
        ],
        ];
        $oDB_Upgrade->oAuditor->expects($this->once())->method('queryAuditUpgradeStartedByUpgradeId')->willReturn($aSchemaInfo);

        $version = $schema = null;

        $this->assertTrue((bool) $oDB_Upgrade->prepRollbackByAuditId(1, $version, $schema));

        $this->assertEquals($version, $aSchemaInfo[0]['info2'], 'wrong schema version returned');
        $this->assertEquals($schema, $aSchemaInfo[0]['schema_name'], 'wrong schema version returned');

        $this->assertEquals('1', count($oDB_Upgrade->aRestoreTables), 'wrong count tables restore array');
        $this->assertTrue(isset($oDB_Upgrade->aRestoreTables['tables_core']), 'schema not found in restore array');
        $this->assertTrue(isset($oDB_Upgrade->aRestoreTables['tables_core']['900']), 'version not found in restore array');
        $this->assertTrue(isset($oDB_Upgrade->aRestoreTables['tables_core']['900']['table1']), 'table not found in restore array');
        $this->assertTrue(isset($oDB_Upgrade->aRestoreTables['tables_core']['900']['table1'][0]), 'timing not found in restore array');
        $aDiff = array_diff_assoc($oDB_Upgrade->aRestoreTables['tables_core']['900']['table1'][0], $aBackups[0]);
        $this->assertEquals(0, count($aDiff), 'array mismatch');
        $this->assertTrue(isset($oDB_Upgrade->aRestoreTables['tables_core']['900']['table1'][1]), 'timing not found in restore array');
        $aDiff = array_diff_assoc($oDB_Upgrade->aRestoreTables['tables_core']['900']['table1'][1], $aBackups[1]);
        $this->assertEquals(0, count($aDiff), 'array mismatch');
        $this->assertTrue(isset($oDB_Upgrade->aRestoreTables['tables_core']['901']), 'version not found in restore array');
        $this->assertTrue(isset($oDB_Upgrade->aRestoreTables['tables_core']['901']['table1']), 'table not found in restore array');
        $this->assertTrue(isset($oDB_Upgrade->aRestoreTables['tables_core']['901']['table1'][0]), 'timing not found in restore array');
        $aDiff = array_diff_assoc($oDB_Upgrade->aRestoreTables['tables_core']['901']['table1'][0], $aBackups[2]);
        $this->assertEquals(0, count($aDiff), 'array mismatch');

        $this->assertEquals('1', count($oDB_Upgrade->aAddedTables), 'wrong count tables added array');
        $this->assertTrue(isset($oDB_Upgrade->aAddedTables['tables_core']), 'schema not found in added array');
        $this->assertTrue(isset($oDB_Upgrade->aAddedTables['tables_core']['910']), 'version not found in added array');
        $this->assertTrue(isset($oDB_Upgrade->aAddedTables['tables_core']['910']['table2']), 'table not found in added array');
        $aDiff = array_diff_assoc($oDB_Upgrade->aAddedTables['tables_core']['910']['table2'], $aAdded[0]);
        $this->assertEquals(0, count($aDiff), 'array mismatch');
        $aDiff = array_diff_assoc($oDB_Upgrade->aAddedTables['tables_core']['910']['table3'], $aAdded[1]);
        $this->assertEquals(0, count($aDiff), 'array mismatch');
    }


    public function testCheckPotentialUpgradeProblems(): void
    {
        $oDB_Upgrade = $this->_newDBUpgradeObject();

        $oDB_Upgrade->aMessages = [];
        $this->assertTrue((bool) $oDB_Upgrade->checkPotentialUpgradeProblems());
        $this->assertEquals(0, count($oDB_Upgrade->aMessages));

        $prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];

        $oDB_Upgrade->aMessages = [];
        $oDB_Upgrade->oSchema->db->exec("INSERT INTO {$prefix}campaigns (revenue_type, views, clicks, conversions) VALUES (" . MAX_FINANCE_CPM . ", 1, -1, -1)");
        $this->assertTrue((bool) $oDB_Upgrade->checkPotentialUpgradeProblems());
        $this->assertEquals(0, count($oDB_Upgrade->aMessages));

        $oDB_Upgrade->aMessages = [];
        $oDB_Upgrade->oSchema->db->exec("INSERT INTO {$prefix}campaigns (revenue_type, views, clicks, conversions) VALUES (" . MAX_FINANCE_CPM . ", -1, 1, -1)");
        $this->assertTrue((bool) $oDB_Upgrade->checkPotentialUpgradeProblems());
        $this->assertEquals(2, count($oDB_Upgrade->aMessages)); // Warning + 1 detail row

        $oDB_Upgrade->aMessages = [];
        $oDB_Upgrade->oSchema->db->exec("INSERT INTO {$prefix}campaigns (revenue_type, views, clicks, conversions) VALUES (" . MAX_FINANCE_CPM . ", -1, -1, 1)");
        $this->assertTrue((bool) $oDB_Upgrade->checkPotentialUpgradeProblems());
        $this->assertEquals(3, count($oDB_Upgrade->aMessages)); // Warning + 2 detail rows

        $oDB_Upgrade->aMessages = [];
        $oDB_Upgrade->oSchema->db->exec("INSERT INTO {$prefix}campaigns (revenue_type, views, clicks, conversions) VALUES (" . MAX_FINANCE_CPC . ", 1, 1, -1)");
        $this->assertTrue((bool) $oDB_Upgrade->checkPotentialUpgradeProblems());
        $this->assertEquals(3, count($oDB_Upgrade->aMessages)); // Warning + 2 detail rows

        $oDB_Upgrade->aMessages = [];
        $oDB_Upgrade->oSchema->db->exec("INSERT INTO {$prefix}campaigns (revenue_type, views, clicks, conversions) VALUES (" . MAX_FINANCE_CPC . ", -1, -1, 1)");
        $this->assertTrue((bool) $oDB_Upgrade->checkPotentialUpgradeProblems());
        $this->assertEquals(4, count($oDB_Upgrade->aMessages)); // Warning + 3 detail rows

        $oDB_Upgrade->aMessages = [];
        $oDB_Upgrade->oSchema->db->exec("INSERT INTO {$prefix}campaigns (revenue_type, views, clicks, conversions) VALUES (" . MAX_FINANCE_CPA . ", 1, 1, 1)");
        $this->assertTrue((bool) $oDB_Upgrade->checkPotentialUpgradeProblems());
        $this->assertEquals(4, count($oDB_Upgrade->aMessages)); // Warning + 3 detail rows

        $oDB_Upgrade->oSchema->db->exec("DELETE FROM {$prefix}campaigns");
    }
}
