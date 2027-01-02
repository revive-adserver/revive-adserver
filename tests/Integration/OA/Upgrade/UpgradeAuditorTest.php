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

use OA_DB_Table;
use OA_DB_UpgradeAuditor;
use OA_UpgradeAuditor;
use OA_UpgradeLogger;
use PHPUnit\Framework\Attributes\Group;
use TestEnv;

require_once MAX_PATH . '/lib/OA/Upgrade/DB_UpgradeAuditor.php';
require_once MAX_PATH . '/lib/OA/Upgrade/UpgradeLogger.php';
require_once MAX_PATH . '/lib/OA/Upgrade/UpgradeAuditor.php';
/**
 * A class for testing the Openads_DB_Upgrade class.
 *
 * @package    OpenX Upgrade
 * @subpackage TestSuite
 */
#[Group('up')]
class UpgradeAuditorTest extends BaseUpgradeAuditorTest
{
    public $path;

    public $prefix;

    public $aDBAuditParams;

    public $tableBackupName;

    public $oDBAuditor;

    protected function setUp(): void
    {
        $this->path = MAX_PATH . '/lib/OA/Upgrade/tests/data/';
        // SimpleTest ran the tests on one instance, which kept the prefix test_init() set
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];

        $this->oDBAuditor = $this->createPartialMock(OA_DB_UpgradeAuditor::class, []);

        $this->aAuditParams[0] = ['description' => 'COMPLETE',
            'action' => UPGRADE_ACTION_UPGRADE_SUCCEEDED,

        ];
        $this->aAuditParams[1] = ['description' => 'COMPLETE',
            'action' => UPGRADE_ACTION_UPGRADE_SUCCEEDED,
            'confbackup' => '/etc/test_backupconffile.ini', // do not change, used in test_cleanAuditArtifacts
        ];

        $this->aDBAuditParams[0][0] = ['info1' => 'UPGRADE STARTED',
            'action' => DB_UPGRADE_ACTION_UPGRADE_STARTED,
        ];
        $this->aDBAuditParams[0][1] = ['info1' => 'BACKUP STARTED',
            'action' => DB_UPGRADE_ACTION_BACKUP_STARTED,
        ];

        // do not edit the index ; they are used in the test_cleanAuditArtifacts()
        $this->tableBackupName = 'z_test1';

        $this->aDBAuditParams[0][2] = ['info1' => 'copied table',
            'tablename' => 'test_table1',
            'tablename_backup' => $this->tableBackupName,
            'table_backup_schema' => serialize($this->_getFieldDefinitionArray(1)),
            'action' => DB_UPGRADE_ACTION_BACKUP_TABLE_COPIED,
        ];
        $this->aDBAuditParams[0][3] = ['info1' => 'BACKUP COMPLETE',
            'action' => DB_UPGRADE_ACTION_BACKUP_SUCCEEDED,
        ];
        $this->aDBAuditParams[0][4] = ['info1' => 'UPGRADE SUCCEEDED',
            'action' => DB_UPGRADE_ACTION_UPGRADE_SUCCEEDED,
        ];

        parent::setUp();

        $this->dropAuditTables();
    }

    protected function tearDown(): void
    {
        $this->dropAuditTables();
        $this->_setupLogFile(MAX_PATH . '/var/test/openads_upgrade_2.0.0.log');
    }

    /**
     * Each test starts without the audit tables and the backup table, as the
     * order of the tests may change. SimpleTest ran them in order, each one
     * using what the one before left.
     */
    private function dropAuditTables(): void
    {
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
        $oDBAuditor = $this->_getAuditObject('OA_DB_UpgradeAuditor');
        foreach ([$oAuditor->logTable, $oDBAuditor->logTable, $this->tableBackupName] as $table) {
            $this->_dropAuditTable($oAuditor->prefix . $table);
        }
    }

    /**
     * Logs the actions of two upgrades.
     */
    private function logUpgradeActions(OA_UpgradeAuditor $oAuditor): void
    {
        $oAuditor->setKeyParams($this->_getUpgradeAuditKeyParamsArray());
        $this->assertTrue((bool) $oAuditor->logAuditAction($this->aAuditParams[0]), '');
        $this->assertTrue((bool) $oAuditor->logAuditAction($this->aAuditParams[1]), '');
    }

    /**
     * Creates the audit tables and logs the actions of two upgrades.
     */
    private function getAuditorWithLoggedActions(): OA_UpgradeAuditor
    {
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
        $this->assertTrue((bool) $oAuditor->init($oAuditor->oDbh, ''), 'failed to initialise upgrade auditor');
        $this->logUpgradeActions($oAuditor);

        return $oAuditor;
    }

    public function test_constructor(): void
    {
        $oAuditor = new OA_UpgradeAuditor();
        $this->assertNotNull($oAuditor->logTable);
    }

    public function test_init(): void
    {
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
        $this->prefix = $oAuditor->prefix;

        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        $this->assertTrue((bool) $oAuditor->init($oAuditor->oDbh, '', $this->oDBAuditor), 'failed to initialise upgrade auditor');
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
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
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
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        $this->assertTrue((bool) $oAuditor->_createAuditTable(), 'failed to createAuditTable');
        $aDBTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue(in_array('oa_' . $oAuditor->logTable, $aDBTables));
        TestEnv::restoreConfig();
        TestEnv::restoreEnv();

        // Test 2
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'OA_';
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
        $this->_dropAuditTable($oAuditor->prefix . $oAuditor->logTable);
        $this->assertTrue((bool) $oAuditor->_createAuditTable(), 'failed to createAuditTable');
        $aDBTables = OA_DB_Table::listOATablesCaseSensitive();
        $this->assertTrue(in_array('OA_' . $oAuditor->logTable, $aDBTables));
        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }

    public function test_checkCreateAuditTable(): void
    {
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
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

    /**
     * The ID of each action is found out before adding it, from a value that
     * MySQL 8 caches for one day
     */
    public function testActionsAreUpdatedByTheirOwnId(): void
    {
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
        $this->assertTrue((bool) $oAuditor->init($oAuditor->oDbh, ''), 'failed to initialise upgrade auditor');

        $aNames = [1 => 'install', 2 => 'first_upgrade', 3 => 'second_upgrade'];
        foreach ($aNames as $id => $name) {
            $oAuditor->setUpgradeActionId();
            $this->assertEquals($id, $oAuditor->getUpgradeActionId(), $name);

            $oAuditor->setKeyParams(['upgrade_name' => $name] + $this->_getUpgradeAuditKeyParamsArray());
            $this->assertEquals($id, $oAuditor->logAuditAction(['description' => 'FAILED', 'action' => UPGRADE_ACTION_UPGRADE_FAILED]), $name);
            $this->assertTrue($oAuditor->updateAuditAction(['description' => 'UPGRADE_COMPLETE', 'action' => UPGRADE_ACTION_UPGRADE_SUCCEEDED]), $name);
        }

        $aResult = array_reverse($oAuditor->queryAuditAllDescending());
        $this->assertSame(array_values($aNames), array_column($aResult, 'upgrade_name'));
        $this->assertSame(array_fill(0, 3, 'UPGRADE_COMPLETE'), array_column($aResult, 'description'));
    }


    /**
     * main audit query method
     * return all columns from the upgrade_action table
     * along with a count of the backup table artifacts for each upgrade_action_id
     *
     * @return array
     */
    public function test_queryAuditAllDescending(): void
    {
        $oAuditor = $this->getAuditorWithLoggedActions();

        $aResult = $oAuditor->queryAuditAllDescending();

        $this->assertIsArray($aResult, 'not an array');
        $this->assertIsArray($aResult[0], 'subelement is not an array');
        $this->assertTrue($aResult[0]['backups'] >= 0, 'count <= 0');

        $this->assertTrue(
            $aResult[0]['upgrade_action_id'] > $aResult[1]['upgrade_action_id'],
            'the result set is not in descending order',
        );

        // check that the resulting aResultAfter is identical to what we've recorded
        $aAuditKeyParams = $this->_getUpgradeAuditKeyParamsArray();
        $aAuditParams = array_reverse($this->aAuditParams);

        foreach ($aResult as $k => $v) {
            $this->assertEquals($v['upgrade_name'], $aAuditKeyParams['upgrade_name'], 'wrong upgrade_name for audit query result ' . $k);
            $this->assertEquals($v['version_from'], $aAuditKeyParams['version_from'], 'wrong version_from for audit query result ' . $k);
            $this->assertEquals($v['version_to'], $aAuditKeyParams['version_to'], 'wrong version_to for audit query result ' . $k);
            $this->assertEquals($v['logfile'], $aAuditKeyParams['logfile'], 'wrong logfile for audit query result ' . $k);
            $this->assertEquals($v['description'], $aAuditParams[$k]['description'], 'wrong description for audit query result ' . $k);

            if (array_key_exists('confbackup', $aAuditParams[$k])) {
                $this->assertEquals($v['confbackup'], $aAuditParams[$k]['confbackup'], 'wrong confbackup for audit query result ' . $k);
            } else {
                $this->assertNull($v['confbackup'], 'confbackup should be null for audit query result ' . $k);
            }
        }
    }


    /**
     * return all columns from upgrade_action table for given upgrade_action_id
     *
     * @param integer $id
     * @return array
     */
    public function test_queryAuditByUpgradeId(): void
    {
        $oAuditor = $this->getAuditorWithLoggedActions();

        $aResult = $oAuditor->queryAuditByUpgradeId(1);
        $this->assertIsArray($aResult, 'audit table query result is not an array');
        $this->assertEquals(1, count($aResult), 'incorrect number of elements');
    }

    /**
     * return all columns from database_action table for given upgrade_action_id
     *
     * @param integer $id
     * @return array
     */
    public function test_queryAuditArtifactsByUpgradeId(): void
    {
        $mockDBAuditor = $this->createMock(OA_DB_UpgradeAuditor::class);

        $toTest = ['1', '2', '3'];
        $mockDBAuditor->method('queryAuditByUpgradeId')->with(1)->willReturn($toTest);


        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
        $oAuditor->oDBAuditor = $mockDBAuditor;

        $this->assertEquals(
            $toTest,
            $oAuditor->queryAuditArtifactsByUpgradeId(1),
            'input array is different from output array',
        );
    }

    /**
     * main backup tables query method
     *
     * @param integer $id
     * @return array
     */
    public function test_queryAuditBackupTablesByUpgradeId(): void
    {
        $aResult = ['1', '2'];

        $mockDBAuditor = $this->createMock(OA_DB_UpgradeAuditor::class);
        $toTest = [0 => ['tablename_backup' => 'upgrade_action']];
        $mockDBAuditor->method('queryAuditBackupTablesByUpgradeId')->with(1)->willReturn($toTest);

        $oMockAuditor = $this->createPartialMock(OA_UpgradeAuditor::class, ['getBackupTableStatus']);
        $oMockAuditor->method('getBackupTableStatus')->with($toTest)->willReturn($aResult);
        $oMockAuditor->oDBAuditor = $mockDBAuditor;

        $aResultFinal = $oMockAuditor->queryAuditBackupTablesByUpgradeId(1);


        $this->assertEquals(
            $aResultFinal,
            $aResult,
            'result is different for the main backup tables',
        );
    }

    /**
     * used by queryAuditBackupTablesByUpgradeId(0
     *
     * @param array $aTables
     * @return array
     */
    public function test_getBackupTableStatus(): void
    {
        $oAuditor = $this->getAuditorWithLoggedActions();

        $aResult = $oAuditor->getBackupTableStatus([0 => ['tablename_backup' => 'upgrade_action']]);
        $this->assertIsArray($aResult, 'not an array');
        $this->assertEquals(3, count($aResult[0]), 'incorrect number of elements');
        $this->assertTrue($aResult[0]['backup_size'] > 0, 'data length <= 0');
        $this->assertTrue($aResult[0]['backup_rows'] > 0, 'number of rows <= 0');
    }

    public function _setupLogFile($logFile)
    {
        if (is_dir(dirname($logFile))) {
            chmod(dirname($logFile), 0777);
        }
        if (is_file($logFile)) {
            chmod($logFile, 0777);
            unlink($logFile);
        }
        if (is_dir(dirname($logFile))) {
            rmdir(dirname($logFile));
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
        $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
        if (!$this->_tableExists('z_test1', $aExistingTables)) {
            $conf = &$GLOBALS['_MAX']['CONF'];
            //$conf['table']['prefix'] = '';
            $oTable = new OA_DB_Table();
            $oTable->init($this->path . 'schema_test_backups.xml');
            $this->assertTrue((bool) $oTable->createTable('z_test1'), 'error creating test table1');
            $aExistingTables = OA_DB_Table::listOATablesCaseSensitive();
            $this->assertTrue((bool) $this->_tableExists('z_test1', $aExistingTables), '_createTestTables');
            return $oTable->aDefinition;
        }
        return false;
    }


    /**
     * drops all backup artifacts for given upgrade_id
     * logs a reason
     *
     * @param integer $upgrade_id
     * @param string $reason
     * @return boolean
     */
    public function test_cleanAuditArtifacts(): void
    {
        // put some data with 2 different upgrade_id
        $oAuditor = $this->_getAuditObject('OA_UpgradeAuditor');
        $oLoggerMock = $this->createPartialMock(OA_UpgradeLogger::class, ['isPearError', 'logError']);

        $oAuditor->init($oAuditor->oDbh, $oLoggerMock);
        $this->logUpgradeActions($oAuditor);
        $this->_test_logDBAuditAction($oAuditor->oDBAuditor, $this->aDBAuditParams, $this->_getDBAuditKeyParamsArray());

        $this->_createTestTables($oAuditor->oDbh);

        // init data to be able to compare later
        $initData1 = $oAuditor->queryAuditByUpgradeId(1);
        $initDataBackup1 = $oAuditor->queryAuditBackupTablesByUpgradeId(1);
        $initDataAll = $oAuditor->queryAuditAllDescending();

        // delete one upgrade_id that doesn't exist, it shouldn't delete anything
        $aResult = $oAuditor->cleanAuditArtifacts(11);
        $this->assertEquals($initDataAll, $oAuditor->queryAuditAllDescending());

        // the log file of the upgrade_id = 0 is "openads_upgrade_2.0.0.log"
        // the confbackup file of the upgrade_id = 0 is "/etc/test_backupconffile.ini"
        $prefixLogFile = MAX_PATH . '/var/';
        $suffixLogFile = "test/openads_upgrade_2.0.0.log";
        $logFile = $prefixLogFile . $suffixLogFile;
        $backupFile = '/etc/test_backupconffile.ini';

        // setup
        $this->_setupLogFile($logFile);

        // delete one with existing logfile but no write permission => false
        mkdir(dirname($logFile));
        touch($logFile);
        chmod($logFile, 0444);
        chmod(dirname($logFile), 0555); //You need execution permission to traverse a directory.

        if (function_exists('posix_getuid') && posix_getuid()) {
            // The following assertions fail when running the test as root
            $this->assertEquals(false, $oAuditor->cleanAuditArtifacts(1));
            $logResult = $oAuditor->queryAuditByUpgradeId(1);
            $logResult = $logResult[0]['logfile'];
            $this->assertEquals($suffixLogFile, $logResult);
        }

        // setup
        $this->_setupLogFile($logFile);
        $this->_createTestTables($oAuditor->oDbh);

        // delete one with existing logfile and rights => true
        mkdir(dirname($logFile));
        touch($logFile);
        chmod($logFile, 0777);
        $this->assertEquals(true, $oAuditor->cleanAuditArtifacts(1));

        // setup
        $this->_setupLogFile($logFile);
        $this->_createTestTables($oAuditor->oDbh);

        // delete one with non existing logfile => true
        $oAuditor->setKeyParams($this->_getUpgradeAuditKeyParamsArray());
        $this->assertTrue((bool) $oAuditor->logAuditAction($this->aAuditParams[0]), '');
        // we use the previous logfile = "cleaned record" because the logfile field was set to "cleaned by user"
        $this->assertEquals(true, $oAuditor->cleanAuditArtifacts(1));
    }

    /**
     * replace the backup conf column with reason for deletion
     *
     * @param integer $upgrade_action_id
     * @param string $reason
     * @return boolean
     */
    public function test_updateAuditBackupConfDroppedById(): void
    {
        $upgrade_id = 1;
        $reason = "hey that was a super log msg";

        $oAuditor = $this->getAuditorWithLoggedActions();

        $this->assertTrue((bool) $oAuditor->updateAuditBackupConfDroppedById($upgrade_id, $reason));

        $table = $oAuditor->getLogTablename();
        $result = $oAuditor->oDbh->queryRow("SELECT confbackup
							FROM {$table}
							WHERE upgrade_action_id='{$upgrade_id}'");

        $this->assertEquals($reason, $result['confbackup'], "the message '$reason' has not been correctly set '{$result['confbackup']}'");
    }

    /**
     * replace the logfile column with reason for deletion
     *
     * @param integer $upgrade_action_id
     * @param string $reason
     * @return boolean
     */
    public function test_updateAuditBackupLogDroppedById(): void
    {
        $upgrade_id = 1;
        $reason = "hey that was a super log msg22243235";

        $oAuditor = $this->getAuditorWithLoggedActions();

        $this->assertTrue((bool) $oAuditor->updateAuditBackupLogDroppedById($upgrade_id, $reason));
        $table = $oAuditor->getLogTablename();
        $result = $oAuditor->oDbh->queryRow("SELECT logfile
							FROM {$table}
							WHERE upgrade_action_id='{$upgrade_id}'");

        $this->assertEquals($reason, $result['logfile'], "the message '$reason' has not been correctly set : '{$result['logfile']}'");
    }

    public function _createAuditData($classToTest)
    {
        $oAuditor = $this->_getAuditObject($classToTest);


        $oAuditor->setKeyParams($this->_getUpgradeAuditKeyParamsArray());

        $this->assertTrue((bool) $oAuditor->logAuditAction($this->aAuditParams[0][0]), '');

        $oAuditor->setKeyParams($this->_getUpgradeAuditKeyParamsArray());
        $this->assertTrue((bool) $oAuditor->logAuditAction($this->aAuditParams[1][0]), '');
    }
}
