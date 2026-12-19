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

namespace RV\Tests\Integration\Etc\Changes;

use MDB2_Driver_Common;
use OA_DB;
use OA_DB_Table;
use OA_DB_Upgrade;
use OA_DB_UpgradeAuditor;
use OA_UpgradeLogger;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/DB/Sql.php';
require_once MAX_PATH . '/lib/OA/DB/Table.php';
require_once MAX_PATH . '/lib/OA/Upgrade/UpgradeLogger.php';
require_once MAX_PATH . '/lib/OA/Upgrade/DB_Upgrade.php';
require_once MAX_PATH . '/lib/OA/Upgrade/DB_UpgradeAuditor.php';

/**
 * A base class for testing the database migrations, from a given schema
 * version
 */
abstract class MigrationTestCase extends TestCase
{
    protected MDB2_Driver_Common $oDbh;

    protected ?OA_DB_Table $oaTable = null;

    protected ?OA_DB_Upgrade $oDBUpgrader = null;

    protected function setUp(): void
    {
        $this->oDbh = OA_DB::singleton();
    }

    protected function tearDown(): void
    {
        if (isset($this->oaTable)) {
            $this->oaTable->dropAllTables();
            $this->dropAllBackupTables();
        }
    }

    /**
     * Initialises the database at a given schema version, so that upgrades
     * can be tested, creating only the tables needed
     *
     * @param int $schemaVersion The database schema version
     * @param list<string> $aTables The table names (no prefix) to create
     * @return bool True on success, false otherwise
     */
    protected function initDatabase(int $schemaVersion, array $aTables): bool
    {
        $prefix = $this->getPrefix();
        $this->oaTable = new OA_DB_Table();
        $this->oaTable->init(MAX_PATH . "/etc/changes/schema_tables_core_{$schemaVersion}.xml");

        $aExistingTables = $this->oDbh->manager->listTables();

        foreach ($aTables as $table) {
            if (in_array($prefix . $table, $aExistingTables) && !$this->oaTable->dropTable($prefix . $table)) {
                return false;
            }
            if (!$this->oaTable->createTable($table)) {
                return false;
            }
            if (!$this->oaTable->truncateTable($prefix . $table)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Runs the constructive, then the destructive, database upgrade actions
     * of a schema version
     */
    protected function upgradeToVersion(int $version): void
    {
        $oLogger = $this->createPartialMock(OA_UpgradeLogger::class, ['logOnly', 'logError', 'log']);
        $oLogger->method('logOnly')->willReturn(true);
        $oLogger->method('logError')->willReturn(true);
        $oLogger->method('log')->willReturn(true);

        $this->oDBUpgrader = new OA_DB_Upgrade($oLogger);
        $this->oDBUpgrader->logFile = MAX_PATH . '/var/DB_Upgrade.test.log';
        $this->oDBUpgrader->initMDB2Schema();
        $auditor = new OA_DB_UpgradeAuditor();
        $this->oDBUpgrader->oAuditor = $auditor;
        $this->assertTrue($auditor->init($this->oDBUpgrader->oSchema->db), 'error initialising upgrade auditor, probable error creating database action table');

        $this->oDBUpgrader->init('constructive', 'tables_core', $version);
        $this->oDBUpgrader->doBackups = false;
        $this->assertTrue($this->oDBUpgrader->upgrade(), 'constructive');
        // Same changeset, switching the timing only to run the destructive actions
        $this->oDBUpgrader->init('destructive', 'tables_core', $version, true);
        $this->assertTrue($this->oDBUpgrader->upgrade(), 'destructive');
    }

    protected function getPrefix(): string
    {
        return $GLOBALS['_MAX']['CONF']['table']['prefix'];
    }

    private function dropAllBackupTables(): void
    {
        if (isset($this->oDBUpgrader)) {
            foreach ($this->oDBUpgrader->_listTables('z_') as $table) {
                $this->oDBUpgrader->_dropBackup($table);
            }
        }
    }
}
