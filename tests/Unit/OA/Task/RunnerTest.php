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

namespace RV\Tests\Unit\OA\Task;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Task_Runner;
use OA_Task;

require_once MAX_PATH . '/lib/OA/Task.php';
require_once MAX_PATH . '/lib/OA/Task/Runner.php';
/**
 * A class for testing the OA_Task_Runner class.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('cor')]
class RunnerTest extends TestCase
{
    /**
     * A method to test the class constructor.
     */
    public function testOA_Task_Runner(): void
    {
        $oTaskRunner = new OA_Task_Runner();
        $this->assertTrue(is_object($oTaskRunner));
        $this->assertTrue(is_a($oTaskRunner, 'OA_Task_Runner'));
    }

    /**
     * A method to test addition of tasks to the task runner.
     */
    public function testAddTask(): void
    {
        // The runner finds the tasks by class name
        $oTask0 = $this->getMockBuilder(OA_Task::class)->setMockClassName('MockTask0')->onlyMethods(['run'])->getMock();
        $oTask1 = $this->getMockBuilder(OA_Task::class)->setMockClassName('MockTask1')->onlyMethods(['run'])->getMock();
        $oTask2 = $this->getMockBuilder(OA_Task::class)->setMockClassName('MockTask2')->onlyMethods(['run'])->getMock();
        $oTask3 = $this->getMockBuilder(OA_Task::class)->setMockClassName('MockTask3')->onlyMethods(['run'])->getMock();
        $oTask4 = $this->getMockBuilder(OA_Task::class)->setMockClassName('MockTask4')->onlyMethods(['run'])->getMock();

        // Create a task runner, and test addition of classes
        $oTaskRunner = new OA_Task_Runner();
        $this->assertEquals(0, count($oTaskRunner->aTasks));

        $return = $oTaskRunner->addTask('foo');
        $this->assertFalse((bool) $return);
        $this->assertEquals(0, count($oTaskRunner->aTasks));

        $return = $oTaskRunner->addTask($oTask0);
        $this->assertTrue((bool) $return);
        $this->assertEquals(1, count($oTaskRunner->aTasks));
        $oTask = $oTaskRunner->aTasks[0];
        $this->assertSame($oTask0, $oTask);

        $return = $oTaskRunner->addTask($oTask1);
        $this->assertTrue((bool) $return);
        $this->assertEquals(2, count($oTaskRunner->aTasks));
        $oTask = $oTaskRunner->aTasks[0];
        $this->assertSame($oTask0, $oTask);
        $oTask = $oTaskRunner->aTasks[1];
        $this->assertSame($oTask1, $oTask);

        // Add after task
        $return = $oTaskRunner->addTask($oTask2, 'MockTask0', OA_Task_Runner::TASK_ORDER_AFTER);
        $this->assertTrue((bool) $return);
        $this->assertEquals(3, count($oTaskRunner->aTasks));
        $oTask = $oTaskRunner->aTasks[0];
        $this->assertSame($oTask0, $oTask);
        $oTask = $oTaskRunner->aTasks[1];
        $this->assertSame($oTask2, $oTask);
        $oTask = $oTaskRunner->aTasks[2];
        $this->assertSame($oTask1, $oTask);

        $return = $oTaskRunner->addTask($oTask2, 'InvalidClassName', OA_Task_Runner::TASK_ORDER_AFTER);
        $this->assertFalse((bool) $return);

        // Replace task
        $return = $oTaskRunner->addTask($oTask3, 'MockTask2', OA_Task_Runner::TASK_ORDER_REPLACE);
        $this->assertTrue((bool) $return);
        $this->assertEquals(3, count($oTaskRunner->aTasks));
        $oTask = $oTaskRunner->aTasks[0];
        $this->assertSame($oTask0, $oTask);
        $oTask = $oTaskRunner->aTasks[1];
        $this->assertSame($oTask3, $oTask);
        $oTask = $oTaskRunner->aTasks[2];
        $this->assertSame($oTask1, $oTask);

        $return = $oTaskRunner->addTask($oTask3, 'InvalidClassName', OA_Task_Runner::TASK_ORDER_REPLACE);
        $this->assertFalse((bool) $return);

        // Add before task
        $return = $oTaskRunner->addTask($oTask4, 'MockTask0', OA_Task_Runner::TASK_ORDER_BEFORE);
        $this->assertTrue((bool) $return);
        $this->assertEquals(4, count($oTaskRunner->aTasks));
        $oTask = $oTaskRunner->aTasks[0];
        $this->assertSame($oTask4, $oTask);
        $oTask = $oTaskRunner->aTasks[1];
        $this->assertSame($oTask0, $oTask);
        $oTask = $oTaskRunner->aTasks[2];
        $this->assertSame($oTask3, $oTask);
        $oTask = $oTaskRunner->aTasks[3];
        $this->assertSame($oTask1, $oTask);

        $return = $oTaskRunner->addTask($oTask4, 'InvalidClassName', OA_Task_Runner::TASK_ORDER_BEFORE);
        $this->assertFalse((bool) $return);
    }
}
