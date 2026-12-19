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

namespace RV\Tests\Integration\OA\Dal\Maintenance;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use MDB2;
use MDB2_Driver_Common;
use OA_DB;
use OA_DB_AdvisoryLock;
use OA_Dal_Maintenance_Priority;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Priority.php';
/**
 * A class for testing the non-DB specific OA_Dal_Maintenance_Priority class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class PriorityTest extends TestCase
{
    public function testLocking(): void
    {
        $dsn = MDB2::parseDSN(OA_DB::getDsn());
        if ($dsn['phptype'] === 'pgsql') {
            $dsn['new_link'] = true;
        }
        $secondConnection = MDB2::factory($dsn, ['persistent' => false]);
        $this->assertInstanceOf(MDB2_Driver_Common::class, $secondConnection);

        try {
            $secondConnection->loadModule('Extended');
            $contender = OA_DB_AdvisoryLock::factory();
            $contender->oDbh = $secondConnection;

            $dal = new OA_Dal_Maintenance_Priority();
            $this->assertTrue($dal->obtainPriorityLock());
            try {
                $this->assertFalse($contender->get('mpe'));
            } finally {
                $released = $dal->releasePriorityLock();
            }

            $this->assertTrue($released);
            $this->assertTrue($contender->get('mpe'));
            $this->assertTrue($contender->release());
        } finally {
            $secondConnection->disconnect();
        }
    }
}
