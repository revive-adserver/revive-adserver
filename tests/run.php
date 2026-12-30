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
 * A script to call the TestRunner class, based on the command line options.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */

require_once 'init.php';

// Required files
require_once MAX_PATH . '/tests/testClasses/TestRunner.php';
require_once MAX_PATH . '/tests/testClasses/ErrorCatcher.php';

$runner = new TestRunner();
$runner->findDefaults();

require_once __DIR__ . '/pcov.php';

$oErrorCatcher = new SimpletestErrorCatcher($runner);

if (defined('TEST_ENVIRONMENT_NO_CONFIG')) {
    echo "Cannot run tests: copy etc/test.conf.php to var/ and edit it,\n";
    echo "so that it contains your database server details.\n";
    exit(1);
}

if (!empty($runner->host)) {
    // If host was set use it as a default one
    $_SERVER['SERVER_NAME'] = $runner->host;
}

// Ensure emails are not sent due to activation/deactivation effect
define('DISABLE_ALL_EMAILS', 1);

// Store the type of test being run globally, to save passing
// about as a parameter all the time
$GLOBALS['_MAX']['TEST']['test_type'] = $_GET['type'];

// Set longer time out
@set_time_limit($GLOBALS['_MAX']['CONF']['maintenance']['timeLimitScripts']);

$level = $_GET['level'];
if ($level == 'all') {
    $runner->runAll();
} elseif ($level == 'layer') {
    $layer = $_GET['layer'];
    $runner->runLayer($layer);
} elseif ($level == 'folder') {
    $layer = $_GET['layer'];
    $folder = $_GET['folder'];
    $runner->runFolder($layer, $folder);
} elseif ($level == 'file') {
    $layer = $_GET['layer'];
    $folder = $_GET['folder'];
    $file = $_GET['file'];
    $runner->runFile($layer, $folder, $file);
}

$oErrorCatcher->deactivate();

$runner->exitWithCode();
