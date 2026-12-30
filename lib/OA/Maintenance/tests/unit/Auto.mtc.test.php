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

require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
require_once MAX_PATH . '/lib/OA/Maintenance/Auto.php';
require_once MAX_PATH . '/lib/max/Delivery/cache.php';

/**
 * A class for testing the OA_Maintenance_Auto class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
class Test_OA_Maintenance_Auto extends UnitTestCase
{
    /**
     * The delivery scripts don't set up the DI container, but the sync process needs it.
     */
    public function testRunSetsUpContainer()
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $oContainer = $GLOBALS['_MAX']['DI'];

        // Never contact the sync server
        $GLOBALS['_MAX']['CONF']['sync']['checkForUpdates'] = false;

        // The midnight tasks aren't due, so that the sync process and its random delay are skipped
        $lastRun = time();
        OA_Dal_ApplicationVariables::set('maintenance_timestamp', $lastRun - 1);

        unset($GLOBALS['_MAX']['DI']);

        try {
            OA_Maintenance_Auto::run();

            $this->assertTrue(OA_Dal_ApplicationVariables::get('maintenance_timestamp') >= $lastRun);
            $this->assertIsA(RV_getContainer(), \RV\Container::class);
            $this->assertIsA(RV_getContainer()?->get(\RV\Sync::class), \RV\Sync::class);
        } finally {
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $GLOBALS['_MAX']['DI'] = $oContainer;
            OA_Dal_ApplicationVariables::delete('maintenance_timestamp');
            TestEnv::restoreEnv();
        }
    }
}
