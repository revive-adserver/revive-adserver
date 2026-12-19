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
 * PHPUnit bootstrap: sets up the same test environment as tests/run.php.
 *
 * The database environment of each test class is set up by RV\Tests\TestCase,
 * according to its layer group.
 */

require_once __DIR__ . '/init.php';
require_once MAX_PATH . '/tests/testClasses/TestEnv.php';
// The test data generator, which many tests use: SimpleTest loaded it for
// each database test through DbTestCase, so most of them don't require it
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';

if (defined('TEST_ENVIRONMENT_NO_CONFIG')) {
    fwrite(STDERR, "Cannot run the tests: copy etc/test.conf.php to var/test.conf.php and set your database details.\n");
    exit(1);
}

$_SERVER['SERVER_NAME'] ??= 'test';

// Ensure emails are not sent due to activation/deactivation effect
define('DISABLE_ALL_EMAILS', 1);

// Keep a copy of the test config file, so it can be restored before each test class
TestEnv::backupConfig();
register_shutdown_function(static function (): void {
    TestEnv::restoreConfig();
    TestEnv::removeBackupConfig();
});
