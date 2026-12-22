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
require_once RV_PATH . '/lib/RV.php';

require_once MAX_PATH . '/lib/max/Dal/DataObjects/DB_DataObjectCommon.php';

require_once MAX_PATH . '/lib/OA.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/DB.php';
require_once MAX_PATH . '/lib/OA/DB/Table/Core.php';
require_once MAX_PATH . '/lib/OA/DB/Table/Priority.php';
require_once MAX_PATH . '/lib/OA/DB/Table/Statistics.php';
require_once MAX_PATH . '/lib/OA/ServiceLocator.php';
require_once MAX_PATH . '/lib/wact/db/db.inc.php';
require_once LIB_PATH . '/Plugin/PluginManager.php';
require_once MAX_PATH . '/tests/data/DefaultData.php';

/**
 * A class for setting up and tearing down the testing environment.
 *
 * @package    Max
 * @subpackage TestSuite
 */
class TestEnv
{
    /** @var array<string, bool> The packages installed by installPluginPackage(), with their $noDb */
    private static $aInstalledPackages = [];

    /** @var array{key: string, template?: string, tables?: list<string>}|null The snapshot of the database with the core tables */
    private static $aSchemaSnapshot = null;

    /** @var string|null The PostgreSQL template database this process made */
    private static $snapshotTemplate = null;

    /**
     * A method for setting up a test database.
     *
     * @param bool $ignore_errors True if setup errors should be ignored.
     */
    public static function setupDB($ignore_errors = false)
    {
        $oDbh = OA_DB::singleton();
        if (PEAR::isError($oDbh)) {
            $aConf = $GLOBALS['_MAX']['CONF'];
            $result = OA_DB::createDatabase($aConf['database']['name']);
            if (PEAR::isError($result) && !$ignore_errors) {
                PEAR::raiseError(
                    "TestEnv unable to create the {$aConf['database']['name']} test database."
                    . $result->getUserInfo(),
                    PEAR_LOG_ERR,
                );
                die(1);
            }
            $result = OA_DB::createFunctions();
            if (PEAR::isError($result) && !$ignore_errors) {
                PEAR::raiseError("TestEnv unable to create the required functions."
                    . $result->getUserInfo(), PEAR_LOG_ERR);
                die(1);
            }
        }
    }

    /**
     * A method for setting up the core OpenX tables in the test database.
     */
    public static function setupCoreTables()
    {
        OA_DB_Table_Core::destroy();
        $oTable = OA_DB_Table_Core::singleton();
        $oTable->createAllTables();
    }

    /**
     * A method for setting up the default data set for testing.
     */
    public static function setupDefaultData()
    {
        DefaultData::insertDefaultData();
    }

    public static function getPluginPackageManager($mock)
    {
        if ($mock) {
            // A plugin manager that leaves the database alone, for both the
            // SimpleTest and PHPUnit runners
            $oPkgMgr = new class extends OX_PluginManager {
                // install tasks
                public function _auditInit()
                {
                    return true;
                }

                public function _auditSetKeys($aParams, $dbAuditor = false)
                {
                    return true;
                }

                public function _auditStart($aParams, $dbAuditor = false)
                {
                    return true;
                }

                public function _auditUpdate($aParams)
                {
                    return true;
                }

                public function _auditSetID() {}

                public function _checkDatabaseEnvironment($name, $aDbms)
                {
                    return true;
                }

                public function _registerSchema($name, $aSchema)
                {
                    return true;
                }

                public function _registerPreferences($name, $aPreferences = null)
                {
                    return true;
                }

                public function _registerPluginVersion($name, $version)
                {
                    return true;
                }

                public function _runExtensionTasks($event) {}

                // uninstall tasks
                public function _unregisterPluginVersion($name)
                {
                    return true;
                }

                public function _unregisterPreferences($name, $aPreferences)
                {
                    return true;
                }

                public function _unregisterSchema($name, $aSchema)
                {
                    return true;
                }
            };
        } else {
            $oPkgMgr = new OX_PluginManager();
        }
        $oPkgMgr->init();
        return $oPkgMgr;
    }

    public static function installPluginPackage($pkgName, $noDb = true)
    {
        $_POST['token'] = phpAds_SessionGetToken();

        $result = false;
        $aFile['name']      = $pkgName . '.zip';
        $aFile['tmp_name']  = MAX_PATH . '/var/' . $aFile['name'];

        $aPaths = explode('|', $GLOBALS['_MAX']['CONF']['pluginPaths']['repo']);
        foreach ($aPaths as $i => $path) {
            // Relative paths are relative to the tests directory, where SimpleTest runs
            if (!str_starts_with($path, '/')) {
                $path = MAX_PATH . '/tests/' . $path;
            }
            if (file_exists($path . $aFile['name'])) {
                $file = $path . $aFile['name'];
                break;
            }
        }
        if (!$file) {
            PEAR::raiseError('TestEnv unable to find plugin ' . $aFile['name'], PEAR_LOG_ERR);
            die(1);
        }

        file_put_contents($aFile['tmp_name'], file_get_contents($file));
        if (file_exists($aFile['tmp_name'])) {
            $oPkgMgr = TestEnv::getPluginPackageManager($noDb);
            $result = $oPkgMgr->installPackage($aFile);
            if (!$result) {
                $errormsg = 'TestEnv unable to install plugin from ' . $aFile['name'];
                foreach ($oPkgMgr->aErrors as $i => $msg) {
                    $errormsg .= '</br>' . $msg;
                }
                PEAR::raiseError($errormsg, PEAR_LOG_ERR);
                die(1);
            }
            $oPkgMgr->enablePackage($pkgName);
            @unlink($aFile['tmp_name']);
            self::$aInstalledPackages[$pkgName] = $noDb;
            self::forgetPluginCaches();
        }
        return $result;
    }

    /**
     * Uninstalls the packages installed by installPluginPackage() and not
     * uninstalled yet, such as when a test fails before uninstalling them.
     */
    public static function uninstallPluginPackages()
    {
        foreach (array_reverse(self::$aInstalledPackages, true) as $pkgName => $noDb) {
            TestEnv::uninstallPluginPackage($pkgName, $noDb);
        }
    }

    /**
     * Forgets the lists of installed plugins the code caches in statics, as
     * the installed plugins change between test classes sharing a process.
     */
    public static function forgetPluginCaches()
    {
        if (class_exists('OA_Maintenance_Priority_DeliveryLimitation_Factory', false)) {
            OA_Maintenance_Priority_DeliveryLimitation_Factory::$aPlugins = null;
        }

        // The plugin manager rewrites the DataObject schema and links files,
        // which DB_DataObject only reads once
        unset($GLOBALS['_DB_DATAOBJECT']['INI'], $GLOBALS['_DB_DATAOBJECT']['LINKS']);

        // _includeDeliveryPluginFile() marks a plugin file it looked for even
        // when the file was missing, so that it never looks again: forget the
        // files it didn't include, which a package installed now may provide
        $aIncluded = array_flip(get_included_files());
        foreach (array_keys($GLOBALS['_MAX']['FILES'] ?? []) as $fileName) {
            if (str_starts_with($fileName, '/') && !isset($aIncluded[MAX_PATH . $fileName])) {
                unset($GLOBALS['_MAX']['FILES'][$fileName]);
            }
        }
    }

    public static function uninstallPluginPackage($pkgName, $noDb = true)
    {
        $_POST['token'] = phpAds_SessionGetToken();

        $oPkgMgr = TestEnv::getPluginPackageManager($noDb);

        $result = $oPkgMgr->uninstallPackage($pkgName, true);
        unset(self::$aInstalledPackages[$pkgName]);
        self::forgetPluginCaches();
        /*if (!$result)
        {
            $errormsg = 'TestEnv unable to uninstall plugins in '.$pkgName;
            foreach ($oPkgMgr->aErrors AS $i => $msg)
            {
                $errormsg.= '</br>'.$msg;
            }
            PEAR::raiseError($errormsg, PEAR_LOG_WARNING);
        }*/
        return true;
    }

    /**
     * remove menu cache files
     * they will be rebuilt on next log in
     *
     */
    public static function clearMenuCache()
    {
        @unlink(MAX_PATH . '/var/cache/cache_ADMIN_Menu');
        @unlink(MAX_PATH . '/var/cache/cache_MANAGER_Menu');
        @unlink(MAX_PATH . '/var/cache/cache_ADVERTISER_Menu');
        @unlink(MAX_PATH . '/var/cache/cache_TRAFFICKER_Menu');
    }

    /**
     * use children of the OA_Test_Data class
     * to load a dataset using either dataobjects or mdb2_schema
     *
     * @param string $source : file identifier
     * @param string $type : type identifier : 'dataobjects' or 'mdb2schema'
     * @return array $aIds : array of inserted entity ids
     */
    public static function loadData($source, $type = 'dataobjects')
    {
        $file = MAX_PATH . '/tests/datasets/' . $type . '/test_' . $source . '.php';
        if (file_exists($file)) {
            $classname = 'OA_Test_Data_' . str_replace('.', '_', $source);
            require_once($file);
            if (class_exists($classname)) {
                $obj = new $classname();
                if (!$obj->generateTestData()) {
                    MAX::raiseError('loadData error: generating Test Data ' . $classname);
                }
                return $obj->aIds;
            }
            MAX::raiseError('loadData error: unable to find classname ' . $classname);
        }
        MAX::raiseError('loadData error: unable to find data source file ' . $file);
        return false;
    }

    /**
     * A method for tearing down (dropping) the test database.
     */
    public static function teardownDB()
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        OA_DB::dropDatabase($aConf['database']['name']);
        TestEnv::closeConnections();
    }

    /**
     * Closes the connections to the test database, and forgets the objects
     * that would reconnect: a connection left open keeps PostgreSQL from
     * dropping the database, until it gives up after 5 seconds.
     */
    public static function closeConnections()
    {
        if (isset($GLOBALS['_OA']['CONNECTIONS'])) {
            OA_DB::disconnectAll();
        }
        unset($GLOBALS['_OA']['CONNECTIONS']);
        $GLOBALS['_MDB2_databases'] = [];
        // The cached table classes, WACT and delivery connections keep the
        // connection, and the temporary tables flagged as created are gone
        // with it
        unset(
            $GLOBALS['_OA']['TABLES'],
            $GLOBALS['_OA']['DB_TABLES'],
            $GLOBALS['DatabaseConnectionObj'],
            $GLOBALS['_MAX']['ADMIN_DB_LINK'],
            $GLOBALS['_MAX']['RAW_DB_LINK'],
        );
    }

    /**
     * A method for re-parsing the testing environment configuration
     * file, to restore it in the event it needed to be changed
     * during a test.
     *
     * @todo Remove the audit hack
     */
    public static function restoreConfig()
    {
        // Destroy cached table classes
        OA_DB_Table_Core::destroy();
        // Restore and Re-parse the config file
        $backupConfigFilename = $GLOBALS['_MAX']['TEST']['backupConfigFilename'];
        if (!empty($backupConfigFilename) && is_readable($backupConfigFilename)) {
            $configFile = TestEnv::getConfigFilename();
            copy($backupConfigFilename, $configFile);
        } else {
            OA::debug("Could not restore config file from backup: {$backupConfigFilename}");
        }
        $newConf = TestEnv::parseConfigFile();
        foreach ($newConf as $configGroup => $configGroupSettings) {
            foreach ($configGroupSettings as $confName => $confValue) {
                $GLOBALS['_MAX']['CONF'][$configGroup][$confName] = $confValue;
            }
        }

        // Switch off audit
        $GLOBALS['_MAX']['CONF']['audit']['enabled'] = false;
    }

    /**
     * @todo The way we are importing test.conf.php has to be rethink. Now
     * it is included in init-parse.php file and here. It should be defined only in one place.
     *
     * @return array Return parsed config ini file
     */
    public static function parseConfigFile()
    {
        $configFile = TestEnv::getConfigFilename();
        if (file_exists($configFile)) {
            return @parse_ini_file($configFile, true);
        }
    }

    public static function getConfigFilename()
    {
        if (isset($_SERVER['SERVER_NAME'])) {
            // If test runs from web-client first check if host test config exists
            // This could be used to have different tests for different configurations
            $host = OX_getHostName();
            $testFilePath = MAX_PATH . '/var/' . $host . '.test.conf.php';
            if (file_exists($testFilePath)) {
                return $testFilePath;
            }
        }
        // Look into default location
        $testFilePath = MAX_PATH . '/var/test.conf.php';
        if (file_exists($testFilePath)) {
            return $testFilePath;
        }
    }

    /**
     * A method to set up the environment based on
     * the layer the test/s is/are in.
     *
     * @param string $layer The layer the test/s is/are in.
     * @param bool $keepDatabase True if the dabase needs to be preserved.
     */
    public static function setupEnv($layer, $keepDatabase = false)
    {
        $layer ??= $GLOBALS['_MAX']['TEST']['layerEnv'] ?? $_GET['layer'];
        $type = $GLOBALS['_MAX']['TEST']['test_type'];
        $envType = $GLOBALS['_MAX']['TEST'][$type . '_layers'][$layer][1];
        // Ensure the config file is fresh
        TestEnv::restoreConfig();
        $withTables = $envType == DB_WITH_TABLES || $envType == DB_WITH_DATA;
        // A new database with the core tables comes from the snapshot of the
        // first one, when there is one
        $restored = !$keepDatabase && $withTables && TestEnv::restoreSchemaSnapshot();
        // Tear down the database, if needed
        if (!$keepDatabase && !$restored) {
            TestEnv::teardownDB();
        }
        TestEnv::backupPluginSchemaFiles();
        // Setup the database, if needed
        if ($envType == DB_NO_TABLES) {
            TestEnv::setupDB($keepDatabase);
        } elseif ($withTables && !$restored) {
            TestEnv::setupDB($keepDatabase);
            TestEnv::setupCoreTables();
            if (!$keepDatabase) {
                TestEnv::takeSchemaSnapshot();
            }
        }
        if ($envType == DB_WITH_DATA) {
            TestEnv::setupDefaultData();
        }
        if ($envType == DB_WITH_TABLES || $envType == DB_WITH_DATA) {
            // The application variables cached for the previous database
            require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
            OA_Dal_ApplicationVariables::cleanCache();
            // The owning accounts and linked records DB_DataObjectCommon
            // caches by row ID
            OA_Dal::factoryDO('accounts')->getOwningAccountIds(true);
            DB_DataObjectCommon::clearCachedLinks();
            // The tables DataGenerator::cleanUp() would empty, and the ids it
            // keeps, belong to the previous database
            DataGenerator::forget();
        }
        // Store the layer in a global variable, so the environment
        // can be completely re-built during tests using the
        // TestEnv::restoreEnv() method
        $GLOBALS['_MAX']['TEST']['layerEnv'] = $layer;
    }

    /**
     * Keeps what it takes to create the test database with the core tables
     * again quickly: creating the tables one by one, with their indexes,
     * takes most of the time of setting up a test class.
     *
     * PostgreSQL copies a template database made from it, which this process
     * drops when it ends. MySQL runs the CREATE TABLE statements it reports
     * for each table, with the indexes in them.
     */
    public static function takeSchemaSnapshot()
    {
        self::$aSchemaSnapshot = null;
        $oDbh = OA_DB::singleton();
        if (PEAR::isError($oDbh)) {
            return;
        }
        $aSnapshot = ['key' => self::getSchemaSnapshotKey()];
        if ($oDbh->dsn['phptype'] === 'pgsql') {
            $name = $GLOBALS['_MAX']['CONF']['database']['name'];
            // Each process has its own: the tests that run in a separate
            // process take a snapshot there too
            $template = $name . '_tpl' . getmypid();
            // PostgreSQL copies only a database nobody is connected to
            TestEnv::closeConnections();
            $oServer = OA_DB::singleton(OA_DB::_getDefaultDsn());
            if (PEAR::isError($oServer)) {
                return;
            }
            $oServer->standaloneQuery('DROP DATABASE IF EXISTS ' . $oServer->quoteIdentifier($template, true), null, true);
            $result = $oServer->standaloneQuery('CREATE DATABASE ' . $oServer->quoteIdentifier($template, true)
                . ' TEMPLATE ' . $oServer->quoteIdentifier($name, true), null, true);
            if (PEAR::isError($result)) {
                return;
            }
            if (self::$snapshotTemplate === null) {
                register_shutdown_function(static function (): void {
                    if (self::$snapshotTemplate !== null) {
                        TestEnv::closeConnections();
                        $oServer = OA_DB::singleton(OA_DB::_getDefaultDsn());
                        if (!PEAR::isError($oServer)) {
                            $oServer->standaloneQuery('DROP DATABASE IF EXISTS ' . $oServer->quoteIdentifier(self::$snapshotTemplate, true), null, true);
                        }
                    }
                });
            }
            self::$snapshotTemplate = $template;
            $aSnapshot['template'] = $template;
        } elseif (in_array($oDbh->dsn['phptype'], ['mysql', 'mysqli'], true)) {
            $aSnapshot['tables'] = [];
            foreach ($oDbh->queryCol('SHOW TABLES') as $table) {
                $aRow = $oDbh->queryRow('SHOW CREATE TABLE ' . $oDbh->quoteIdentifier($table, true), null, MDB2_FETCHMODE_ORDERED);
                if (PEAR::isError($aRow)) {
                    return;
                }
                $aSnapshot['tables'][] = $aRow[1];
            }
        } else {
            return;
        }
        self::$aSchemaSnapshot = $aSnapshot;
    }

    /**
     * Creates the test database again with the core tables, from the snapshot
     * takeSchemaSnapshot() took with the same database configuration.
     *
     * @return bool False when there is no snapshot to restore, or it failed
     */
    public static function restoreSchemaSnapshot()
    {
        $aSnapshot = self::$aSchemaSnapshot;
        if ($aSnapshot === null || $aSnapshot['key'] !== self::getSchemaSnapshotKey()) {
            return false;
        }
        TestEnv::teardownDB();
        if (isset($aSnapshot['template'])) {
            $oServer = OA_DB::singleton(OA_DB::_getDefaultDsn());
            $result = PEAR::isError($oServer) ? $oServer : $oServer->standaloneQuery(
                'CREATE DATABASE ' . $oServer->quoteIdentifier($GLOBALS['_MAX']['CONF']['database']['name'], true)
                . ' TEMPLATE ' . $oServer->quoteIdentifier($aSnapshot['template'], true),
                null,
                true,
            );
        } else {
            TestEnv::setupDB();
            $oDbh = OA_DB::singleton();
            $result = $oDbh;
            foreach ($aSnapshot['tables'] as $query) {
                $result = $oDbh->exec($query);
                if (PEAR::isError($result)) {
                    break;
                }
            }
        }
        if (PEAR::isError($result)) {
            // Set up the database the slow way, and take a new snapshot
            self::$aSchemaSnapshot = null;
            TestEnv::teardownDB();

            return false;
        }
        // Set up the core tables class as creating them did: some code relies
        // on the MDB2 modules its schema loads on the connection
        OA_DB_Table_Core::destroy();
        OA_DB_Table_Core::singleton();

        return true;
    }

    /**
     * The configuration a snapshot of the database is valid for.
     */
    private static function getSchemaSnapshotKey(): string
    {
        $aConf = $GLOBALS['_MAX']['CONF'];

        return md5(serialize(array_map(
            static fn(string $section): mixed => $aConf[$section] ?? null,
            ['database', 'databaseCharset', 'databaseMysql', 'databasePgsql', 'table'],
        )));
    }

    /**
     * A method to tear down the environment based on
     * the layer the test/s is/are in.
     *
     * @param string $layer The layer the test/s is/are in.
     */
    public static function teardownEnv($layer)
    {
        $type = $GLOBALS['_MAX']['TEST']['test_type'];
        $envType = $GLOBALS['_MAX']['TEST'][$type . '_layers'][$layer][1];
        if ($envType != NO_DB) {
            // Don't tear down the DB, it will be dropped at the next test execution
            //TestEnv::teardownDB();
            TestEnv::restorePluginSchemaFiles();
        }
    }

    /**
     * A method for restoring the testing environment database setup.
     * This method can normaly be avoided by using transactions to
     * rollback database changes during testing, but sometimes a
     * DROP TEMPORARY TABLE (for example) is used during testing,
     * causing any transaction to be committed. In this case, this
     * method is needed to re-set the testing database.
     */
    public static function restoreEnv($dropTmpTables = 'false')
    {
        $oDbh = OA_DB::singleton();
        // Rollback any transactions that have not been closed
        // (Naughty, naughty test!)
        while ($oDbh->inTransaction(true) || $oDbh->inTransaction()) {
            TestEnv::rollbackTransaction();
        }
        if ($dropTmpTables) {
            TestEnv::dropTempTables();
        }
        // Truncate all known core tables
        $oTable = OA_DB_Table_Core::singleton();
        $oTable->truncateAllTables();
        // Reset all database sequences
        $oTable->resetAllSequences();
        // Destroy the service locator
        $oServiceLocator = OA_ServiceLocator::instance();
        unset($oServiceLocator->aService);
        // Re-set up the test environment
        TestEnv::setupEnv($GLOBALS['_MAX']['TEST']['layerEnv'], true);
    }

    public static function dropTempTables()
    {
        $oDbh = OA_DB::singleton();
        // Truncate & drop all existing temporary tables
        $oTable = OA_DB_Table_Priority::singleton();
        foreach ($oTable->aDefinition['tables'] as $tableName => $aTable) {
            if ($oTable->existsTemporaryTable($tableName)) {
                $oTable->truncateTable($tableName);
                $oTable->dropTable($tableName);
            }
        }
        $oTable = OA_DB_Table_Statistics::singleton();
        foreach ($oTable->aDefinition['tables'] as $tableName => $aTable) {
            if ($oTable->existsTemporaryTable($tableName)) {
                $oTable->truncateTable($tableName);
                $oTable->dropTable($tableName);
            }
        }
    }

    /**
     * A method for starting a transaction when testing database code.
     *
     * DEPRECATED! DO NOT USE.
     */
    public static function startTransaction() {}

    /**
     * A method for ending a transaction when testing database code.
     *
     * DEPRECATED! DO NOT USE.
     */
    public static function rollbackTransaction() {}

    /**
     * Empties all tables and resets all sequences.
     * Note: this method is not transaction safe - it is conceiveable another process could
     * insert data into the tables after they have been truncated but before the sequence is reset.
     *
     */
    public static function truncateAllTables()
    {
        $oTable = OA_DB_Table_Core::singleton();
        $oTable->truncateAllTables();
        $oTable->resetAllSequences();
    }

    public static function backupPluginSchemaFiles()
    {
        $schemaFilename = MAX_PATH . '/var/plugins/DataObjects/db_schema.ini';
        $linksFilename  = MAX_PATH . '/var/plugins/DataObjects/db_schema.links.ini';

        $backupSchemaFilename = $schemaFilename . '.bak';
        $backupLinksFilename  = $linksFilename . '.bak';

        if (file_exists($backupSchemaFilename)) {
            @unlink($backupSchemaFilename);
        }
        if (file_exists($backupLinksFilename)) {
            @unlink($backupLinksFilename);
        }
        if (file_exists($schemaFilename)) {
            @copy($schemaFilename, $backupSchemaFilename);
            if (!($fp = fopen($schemaFilename, 'w'))) {
                return false;
            }
            fclose($fp);
        }
        if (file_exists($linksFilename)) {
            @copy($linksFilename, $backupLinksFilename);
            if (!($fp = fopen($linksFilename, 'w'))) {
                return false;
            }
            fclose($fp);
        }
        return true;
    }

    public static function restorePluginSchemaFiles()
    {
        $schemaFilename = MAX_PATH . '/var/plugins/DataObjects/db_schema.ini';
        $linksFilename  = MAX_PATH . '/var/plugins/DataObjects/db_schema.links.ini';

        $backupSchemaFilename = $schemaFilename . '.bak';
        $backupLinksFilename  = $linksFilename . '.bak';

        if (file_exists($backupSchemaFilename)) {
            @copy($backupSchemaFilename, $schemaFilename);
        }
        if (file_exists($backupLinksFilename)) {
            @copy($backupLinksFilename, $linksFilename);
        }
        return true;
    }
    /**
     * This function makes a backup copy of the config file to ensure that tests which write change
     * to the config file are able to roll-back their changes by calling restoreConfig
     *
     */
    public static function backupConfig()
    {
        $backupConfigFilename = & $GLOBALS['_MAX']['TEST']['backupConfigFilename'];
        if (empty($backupConfigFilename)) {
            $backupConfigFilename = MAX_PATH . '/var/' . uniqid('backup') . '.conf.php';
        }
        $configFile = TestEnv::getConfigFilename();

        // Backup user's original config file
        if (file_exists($configFile)) {
            return (@copy($configFile, $backupConfigFilename));
        }
        return false;
    }

    public static function removeBackupConfig()
    {
        $backupConfigFilename = $GLOBALS['_MAX']['TEST']['backupConfigFilename'];
        if (!empty($backupConfigFilename) && file_exists($backupConfigFilename)) {
            unlink($backupConfigFilename);
        }
    }

    // POSSIBLY DEPRECATED
    // MIGHT YET BE USEFUL
    // DO NOT REMOVE JUST YET
    /**
     * create an xml_parser resource
     * open the given resource
     * parse the resource
     *
     * @param string $source	The name of a dataset.
     * @param string $mode		Either 'insert' or 'text'.
     * @return array | false    An array of strings, each representing
     *                          a SQL DML query. False on error.
     *
     * @todo Document the returned array format for 'text' mode.
     * @todo Document $mode option, or remove it
     * @todo Consider raising an error instead of returning false.
     */
    public static function getDataSQL($source, $mode)
    {
        // XML files are loaded from a cache, if available
        if (@include (MAX_PATH . "/tests/data/testData_{$source}.php")) {
            return isset($aDataset) && is_array($aDataset) ? $aDataset : false;
        }

        require_once MAX_PATH . '/tests/testClasses/MAX_TestData_XML_Parser.php';
        $xml = new MAX_TestData_XML_Parser($mode);
        $xml->setInput($source);
        if (is_resource($xml->fp)) {
            $res = $xml->parse();
            if ($res) {
                return $xml->aDataset;
            }
        }
        return false;
    }

    /**
     * utility for refactoring sql to dataobjects
     *
     * read some test data from a resource (file)
     * convert SQL statements into dataobject calls
     *
     * @param string $source A filename
     * @param string $mode 'insert / update / delete'
     * @return void
     */
    public static function convertDataSQLtoDBO($source, $mode)
    {
        $aDataset   = TestEnv::getDataSQL($source, $mode);
        $pattern    = "INSERT INTO (?P<table>[\w\W]+) \((?P<columns>[\w\W\s]+)\) VALUES \((?P<values>[\W\w\S]+)\);";
        foreach ($aDataset as $k => $v) {
            if ($mode == 'insert') {
                if (preg_match("/{$pattern}/U", $v, $aMatches)) {
                    $aColumns   = explode(',', $aMatches['columns']);
                    $aValues    = explode(",", $aMatches['values']);
                    $aTables[$aMatches['table']][]  = ['columns' => $aColumns, 'values' => $aValues];
                }
            }
        }
        $fh = fopen(MAX_PATH . "/var/testdata.php", 'w');
        fwrite($fh, "<?php\n\n");
        $stat1  = '$a%s[\'%s\'] = %s;';
        $stat2  = "\$id%s%s = \$this->_insert%s(\$a%s);";
        foreach ($aTables as $tableRaw => $array) {
            $i = 0;
            $tableBits  = explode('_', $tableRaw);
            $tableCamel = '';
            foreach ($tableBits as $val) {
                $tableCamel .= ucfirst($val);
            }
            foreach ($array as $k => $v) {
                $i++;
                foreach ($v['columns'] as $k => $column) {
                    $line = sprintf($stat1, $tableCamel, $column, $v['values'][$k]) . "\n";
                    fwrite($fh, $line);
                }
                $line = sprintf($stat2, $tableCamel, $i, $tableCamel, $tableCamel) . "\n\n";
                fwrite($fh, $line);
            }
        }
        fwrite($fh, "?>\n\n");
        fclose($fh);
        return;
    }

    /**
     *
     * read some test data from a resource (file)
     *
     * return a dataset array in 'text' mode
     * insert data in mysql db in 'insert' mode
     *
     * @todo get 'text' mode working
     * @todo consider separating the two modes into separate methods
     * @param string $source A filename
     * @param string $mode Either 'insert' or 'text'
     * @return void
     */
    public static function loadDataSQL($source, $mode)
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aDataset = TestEnv::getDataSQL($source, $mode);
        if ($aDataset) {
            foreach ($aDataset as $k => $v) {
                switch ($mode) {
                    case 'insert':
                        $oDbh = OA_DB::singleton();
                        $query = '';
                        if (preg_match('/INSERT INTO (?P<table>[\w\W]+) (?P<query>\([\w\W\s]+\);)/U', $v, $aMatches)) {
                            $table = $oDbh->quoteIdentifier($aConf['table']['prefix'] . $aMatches['table'], true);
                            $query = 'INSERT INTO ' . $table . ' ' . $aMatches['query'];
                        }
                        $res = $oDbh->query($query);
                        if (!$res || PEAR::isError($res)) {
                            MAX::raiseError($res);
                            return;
                        }
                        break;
                    case 'text':
                        // XXX: Why do we return the first key in the dataset?
                        return $aDataset;
                        break;
                }
            }
            return;
        }
        MAX::raiseError('loadDataSQL error: unable to open ' . $source);
        return;
    }

    public static function recreateDatabase(string $charset)
    {
        TestEnv::teardownDB();

        $oldCharset = OA_DB::$DEFAULT_CHARSET;
        OA_DB::$DEFAULT_CHARSET = $charset;

        TestEnv::setupDB();

        OA_DB::$DEFAULT_CHARSET = $oldCharset;
    }


    public static function recreateDatabaseAsLatin1OnMysql()
    {
        if ('pgsql' === $GLOBALS['_MAX']['CONF']['database']['type']) {
            return;
        }

        self::recreateDatabase('latin1');
    }
}
