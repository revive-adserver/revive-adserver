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

namespace RV\Tests\Unit\OA\Maintenance\Priority\AdServer;

use OA_Dal_Maintenance_Priority;
use OA_Maintenance_Priority_AdServer_Task;
use OA_ServiceLocator;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Maintenance/Priority/AdServer/Task.php';
/**
 * A class for testing the OA_Maintenance_Priority_AdServer_Task class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtp')]
class TaskTest extends TestCase
{
    public function testRunnerHasResources(): void
    {
        // Mock the OA_Dal_Maintenance_Priority class used in the constructor method
        $oDal = $this->createMock(OA_Dal_Maintenance_Priority::class);
        $oServiceLocator = OA_ServiceLocator::instance();
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        $task = new class () extends OA_Maintenance_Priority_AdServer_Task {
            public function run(): bool
            {
                return true;
            }
        };
        $this->assertSame($oDal, $task->oDal);
    }
}
