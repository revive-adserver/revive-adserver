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

namespace RV\Tests\Integration\OA\Maintenance;

use PHPUnit\Framework\Attributes\Group;
use RV\Container;
use RV\Sync;
use RV\Tests\TestCase;
use OA_Dal_ApplicationVariables;
use OA_Maintenance_Auto;

require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
require_once MAX_PATH . '/lib/OA/Maintenance/Auto.php';
require_once MAX_PATH . '/lib/max/Delivery/cache.php';

/**
 * A class for testing the OA_Maintenance_Auto class.
 */
#[Group('mtc')]
class AutoTest extends TestCase
{
    private mixed $oContainer;

    protected function setUp(): void
    {
        $this->oContainer = $GLOBALS['_MAX']['DI'];
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['DI'] = $this->oContainer;
        OA_Dal_ApplicationVariables::delete('maintenance_timestamp');
    }

    /**
     * The delivery scripts don't set up the DI container, but the sync process needs it.
     */
    public function testRunSetsUpContainer(): void
    {
        // Never contact the sync server
        $GLOBALS['_MAX']['CONF']['sync']['checkForUpdates'] = false;

        // The midnight tasks aren't due, so that the sync process and its random delay are skipped
        $lastRun = time();
        OA_Dal_ApplicationVariables::set('maintenance_timestamp', $lastRun - 1);

        unset($GLOBALS['_MAX']['DI']);

        OA_Maintenance_Auto::run();

        $this->assertGreaterThanOrEqual($lastRun, OA_Dal_ApplicationVariables::get('maintenance_timestamp'));
        $this->assertInstanceOf(Container::class, RV_getContainer());
        $this->assertInstanceOf(Sync::class, RV_getContainer()->get(Sync::class));
    }
}
