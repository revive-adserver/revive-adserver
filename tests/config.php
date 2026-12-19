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

/**
 * The configuration file for the test suite.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */

// Define the different environment configurations
define('NO_DB', 0);
define('DB_NO_TABLES', 2);
define('DB_WITH_TABLES', 3);
define('DB_WITH_DATA', 4);

// Project path - helpful for testing external projects
// which integrate with OpenX code
define('MAX_PROJECT_PATH', MAX_PATH);

// Define the available root-level test groups
$GLOBALS['_MAX']['TEST']['groups'] = [
    0 => 'unit',
    1 => 'integration',
];

/*
+---------------------------------------------------------------------------+
| UNIT TESTING CONFIGURATION ITEMS                                          |
+---------------------------------------------------------------------------+
*/

// The test type name
$type = $GLOBALS['_MAX']['TEST']['groups'][0];

// Define the directory that tests should be stored in
// (e.g. "tests", "tests/unit", etc.).
define($type . '_TEST_STORE', 'tests/unit');

// The different "layers" that can be tested, defined in terms of
// layer test codes (ie. the test files for the layer will be
// xxxxx.code.test.php), and the layer names and database
// requirements for the test(s) in that layer
$GLOBALS['_MAX']['TEST'][$type . '_layers'] =
    [
        'cor'   => ['Core Classes',                        DB_NO_TABLES],
        'db'    => ['Database Abstraction Layer (DB)',     DB_NO_TABLES],
        'tbl'   => ['Table Creation Layer (DB)',           DB_NO_TABLES],
        'dal'   => ['Data Abstraction Layer (DB)',         DB_WITH_TABLES],
        'dll'   => ['Domain Logic Layer (DB)',             DB_WITH_TABLES],
        'del'   => ['Delivery Engine',                     NO_DB],
        'ext'   => ['Extensions',                          NO_DB],
        'mtc'   => ['Maintenance Engine (DB)',             DB_WITH_TABLES],
        'mtsdb' => ['Maintenance Statistics Engine (DB)',  DB_NO_TABLES],
        'mtp'   => ['Maintenance Priority Engine',         NO_DB],
        'mtpdb' => ['Maintenance Priority Engine (DB)',    DB_WITH_TABLES],
        'plg'   => ['Plugins',                             DB_WITH_TABLES],
        'admin' => ['Administrative Interface',            DB_NO_TABLES],
        'lib'   => ['OpenX - Libraries',                   DB_NO_TABLES],
        'mol'   => ['OpenX - Other Libraries',             DB_WITH_TABLES],
        'up'    => ['Upgrade Classes',                     DB_WITH_TABLES],
        'mig'   => ['Upgrade Migration Classes',           DB_NO_TABLES],
        'oacdb' => ['OpenX Central (DB)',                  DB_WITH_TABLES],
        'util'  => ['Commonly used utilities',             NO_DB],
    ];

/*
+---------------------------------------------------------------------------+
| INTEGRATION TESTING CONFIGURATION ITEMS                                   |
+---------------------------------------------------------------------------+
*/

// The test type name
$type = $GLOBALS['_MAX']['TEST']['groups'][1];

// Define the directory that tests should be stored in
// (e.g. "tests", "tests/unit", etc.).
define($type . '_TEST_STORE', 'tests/integration');

// The different "layers" that can be tested, defined in terms of
// layer test codes (ie. the test files for the layer will be
// xxxxx.code.test.php), and the layer names and database
// requirements for the test(s) in that layer
$GLOBALS['_MAX']['TEST'][$type . '_layers'] =
    [
        'cor' => ['Core',                                      NO_DB],
        'dal' => ['Data Abstraction Layer (DB)',               DB_WITH_TABLES],
        'mts' => ['Maintenance Statistics Engine (DB)',        DB_WITH_TABLES],
        'mtp' => ['Maintenance Priority Engine (DB)',          DB_WITH_DATA],
        'mpe' => ['Maintenance Priority Engine (DB, No Data)', DB_WITH_TABLES],
        'up'  => ['Upgrade Classes',                           DB_WITH_TABLES],
        'admin' => ['Administrative Interface',                DB_WITH_TABLES],
        'mig' => ['Upgrade Migration Classes',                 DB_NO_TABLES],
        'del' => ['Delivery Engine (DB)',                      DB_WITH_TABLES],
        'ext' => ['Extensions',                                DB_WITH_TABLES],
        'plg' => ['Plugins',                                   DB_WITH_TABLES],
        'api' => ['Webservices API',                           DB_WITH_TABLES],
        // The layers of the PHPUnit tests moved from tests/Unit, which use the
        // database (the unit layers of the same code have the same setup)
        'db'    => ['Database Abstraction Layer (DB)',         DB_NO_TABLES],
        'tbl'   => ['Table Creation Layer (DB)',               DB_NO_TABLES],
        'dll'   => ['Domain Logic Layer (DB)',                 DB_WITH_TABLES],
        'mtc'   => ['Maintenance Engine (DB)',                 DB_WITH_TABLES],
        'mtsdb' => ['Maintenance Statistics Engine (DB)',      DB_NO_TABLES],
        'mtpdb' => ['Maintenance Priority Engine (DB)',        DB_WITH_TABLES],
        'mol'   => ['OpenX - Other Libraries',                 DB_WITH_TABLES],
    ];
