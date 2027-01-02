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

namespace RV\Tests\Unit\OX\Admin\UI\Event;

use OX_Admin_UI_Event_EventContext;
use OX_Admin_UI_Event_EventDispatcher;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Test_OX_Admin_UI_Event_ModifyingTestEventListener;
use Test_OX_Admin_UI_Event_TestEventListener;
use TestDummyObject;

require_once MAX_PATH . '/lib/OX/Admin/UI/Event/EventDispatcher.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Event/EventContext.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Event/tests/unit/TestEventListener.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Event/tests/unit/ModifyingTestEventListener.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Event/tests/unit/TestDummyObject.php';
/**
 * A class for testing the OX_Admin_UI_Event_Dispatcher class.
 *
 * @package    OpenXAdmin
 * @subpackage TestSuite
 */
#[Group('admin')]
class EventDispatcherTest extends TestCase
{
    protected function setUp(): void
    {
    }


    protected function tearDown(): void
    {
    }


    public function testSingleton(): void
    {
        //nimm 2 ;-)
        $instance1 = OX_Admin_UI_Event_EventDispatcher::getInstance();
        $instance2 = OX_Admin_UI_Event_EventDispatcher::getInstance();
        $this->assertSame($instance1, $instance2);
        $this->assertEquals($instance1, $instance2);
    }


    public function testRegister(): void
    {
        $dispatcher = new OX_Admin_UI_Event_EventDispatcher();
        $listener = [new Test_OX_Admin_UI_Event_TestEventListener(), 'onUpdate'];
        $eventName = "onFakeEvent";

        $result = $dispatcher->register($eventName, $listener);
        $this->assertTrue((bool) $result);
        $returnedListeners = $dispatcher->getRegisteredListeners($eventName);

        $this->assertEquals(1, count($returnedListeners));
        $this->checkIdenticalListeners($listener, $returnedListeners[0]);

        //anonymous function
        $listener2 = function (OX_Admin_UI_Event_EventContext $context) {
            $context->data["callcount"] = $context->data["callcount"]++;
            return $context;
        };

        $result = $dispatcher->register($eventName, $listener2);
        $this->assertTrue((bool) $result);
        $returnedListeners = $dispatcher->getRegisteredListeners($eventName);

        $this->assertEquals(2, count($returnedListeners));
        $this->checkIdenticalListeners($listener, $returnedListeners[0]);
        $this->checkIdenticalListeners($listener2, $returnedListeners[1]);


        //global function
        $listener3 = __NAMESPACE__ . '\\listener3';
        $result = $dispatcher->register($eventName, $listener3);
        $this->assertTrue((bool) $result);
        $returnedListeners = $dispatcher->getRegisteredListeners($eventName);

        $this->assertEquals(3, count($returnedListeners));
        $this->checkIdenticalListeners($listener, $returnedListeners[0]);
        $this->checkIdenticalListeners($listener2, $returnedListeners[1]);
        $this->checkIdenticalListeners($listener3, $returnedListeners[2]);
    }


    public function testRegisterTwice(): void
    {
        $dispatcher = new OX_Admin_UI_Event_EventDispatcher();
        $listener = [new Test_OX_Admin_UI_Event_TestEventListener(), 'onUpdate'];
        $eventName = "onFakeEvent";

        $result = $dispatcher->register($eventName, $listener);
        $this->assertTrue((bool) $result);
        $returnedListeners = $dispatcher->getRegisteredListeners($eventName);

        $this->assertEquals(1, count($returnedListeners));
        $this->checkIdenticalListeners($listener, $returnedListeners[0]);

        //register once more
        $result = $dispatcher->register($eventName, $listener);
        $this->assertFalse((bool) $result);
        $returnedListeners = $dispatcher->getRegisteredListeners($eventName);
        $this->assertEquals(1, count($returnedListeners));
        $this->checkIdenticalListeners($listener, $returnedListeners[0]);
    }


    public function testRegisteredListeners(): void
    {
        $dispatcher = new OX_Admin_UI_Event_EventDispatcher();
        $listener = [new Test_OX_Admin_UI_Event_TestEventListener(), 'onUpdate'];
        $eventName = "onFakeEvent";

        $dispatcher->register($eventName, $listener);
        $returnedListeners = $dispatcher->getRegisteredListeners($eventName);

        $this->assertEquals(1, count($returnedListeners));
        $this->checkIdenticalListeners($listener, $returnedListeners[0]);
    }


    public function testTriggerEvent(): void
    {
        $dispatcher = new OX_Admin_UI_Event_EventDispatcher();
        $listener = [new Test_OX_Admin_UI_Event_TestEventListener(), 'onUpdate'];
        $listener2 = function (OX_Admin_UI_Event_EventContext $context) {
            if (isset($context->data["callcount"])) {
                $context->data["callcount"]++;
            } else {
                $context->data["callcount"] = 1;
            }

            return $context;
        };
        $listener3 = __NAMESPACE__ . '\\listener3';

        $eventName = "onFakeEvent";
        $context1 = new OX_Admin_UI_Event_EventContext();
        $context1->data = [1, "2", "three"];
        $context2 = new OX_Admin_UI_Event_EventContext();
        $context2->data = [2, "4", "four"];

        $dispatcher->register($eventName, $listener);
        $dispatcher->register($eventName, $listener2);
        $dispatcher->register($eventName, $listener3);

        //invoke event
        $dispatcher->triggerEvent($eventName, $context1);
        $this->assertEquals(1, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context1, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($context1, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertEquals($context1, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame(3, $context1->data['callcount']);


        //invoke event once more
        $dispatcher->triggerEvent($eventName, $context2);
        $this->assertEquals(2, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context2, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($context2, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertEquals($context2, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame(3, $context2->data['callcount']);
    }


    public function testTriggerEventByCall(): void
    {
        $dispatcher = new OX_Admin_UI_Event_EventDispatcher();
        $listener = [new Test_OX_Admin_UI_Event_TestEventListener(), 'onUpdate'];
        $eventName = "onFakeEvent";
        $context1 = new OX_Admin_UI_Event_EventContext();
        $context1->data = [1, "2", "three"];
        $context2 = new OX_Admin_UI_Event_EventContext();
        $context2->data = [2, "4", "four"];

        $dispatcher->register($eventName, $listener);
        $dispatcher->$eventName($context1);

        //invoke event
        $this->assertEquals(1, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context1, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($context1, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertEquals($context1, $listener[0]->aCallCount[$eventName]['lastContext']);

        //invoke event once more
        $dispatcher->$eventName($context2);
        $this->assertEquals(2, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context2, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($context2, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertEquals($context2, $listener[0]->aCallCount[$eventName]['lastContext']);
    }


    public function testTriggerEventWithModifyingContext(): void
    {
        $dispatcher = new OX_Admin_UI_Event_EventDispatcher();
        $listener = [new Test_OX_Admin_UI_Event_ModifyingTestEventListener(), 'onUpdate'];

        $eventName = "onFakeEvent";
        $dummyObject = new TestDummyObject();
        $context = new OX_Admin_UI_Event_EventContext();
        $context->data = [1, "2", "three", "dummy" => $dummyObject];

        $dispatcher->register($eventName, $listener);

        //invoke event
        $dispatcher->triggerEvent($eventName, $context);

        //check if listener was actually invoked
        $this->assertEquals(1, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($context, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($dummyObject, $listener[0]->aCallCount[$eventName]['lastContext']->data['dummy']);

        //check if back modifications were passed on to the context
        $tmp = $context->$eventName;
        $this->assertEquals(1, $tmp['count']);
        $this->assertSame($dummyObject, $context->data['dummy']);
        $this->assertTrue(isset($dummyObject->id));
    }


    public function testCallNonExistentEvent(): void
    {
        $dispatcher = new OX_Admin_UI_Event_EventDispatcher();
        $listener = [new Test_OX_Admin_UI_Event_TestEventListener(), 'onUpdate'];

        //invoke custom on method
        $eventName1 = "onFakeEvent";
        $dispatcher->register($eventName1, $listener);
        $this->checkCustomEvent($eventName1, $dispatcher, $listener);

        //call another event
        $eventName2 = "onFakeEvent2";
        $dispatcher->register($eventName2, $listener);
        $this->checkCustomEvent($eventName2, $dispatcher, $listener);
    }

    public function testCallNonExistentEventWithModifyingContext(): void
    {
        $dispatcher = new OX_Admin_UI_Event_EventDispatcher();
        $listener = [new Test_OX_Admin_UI_Event_ModifyingTestEventListener(), 'onUpdate'];
        $eventName = "onFakeEvent";
        $dummyObject = new TestDummyObject();
        $context = new OX_Admin_UI_Event_EventContext();
        $context->data = [1, "2", "three", "dummy" => $dummyObject];

        $dispatcher->register($eventName, $listener);


        //invoke event by proxy
        $dispatcher->$eventName($context);

        //check if listener was actually invoked
        $this->assertEquals(1, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($dummyObject, $listener[0]->aCallCount[$eventName]['lastContext']->data['dummy']);

        //check if back modifications were passed on to the context
        $tmp = $context->$eventName;
        $this->assertEquals(1, $tmp['count']);
        $this->assertSame($dummyObject, $context->data['dummy']);
        $this->assertEquals($dummyObject, $listener[0]->aCallCount[$eventName]['lastContext']->data['dummy']);
        $this->assertTrue(isset($dummyObject->id));
    }


    public function checkCustomEvent($eventName, $dispatcher, $listener)
    {
        $context1 = new OX_Admin_UI_Event_EventContext();
        $context1->data = [1, "2", "three"];
        $context2 = new OX_Admin_UI_Event_EventContext();
        $context2->data = [2, "4", "four"];

        //invoke custom on method
        $dispatcher->$eventName($context1);

        $this->assertEquals(1, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context1, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($context1, $listener[0]->aCallCount[$eventName]['lastContext']);

        //invoke event once more
        $dispatcher->$eventName($context2);
        $this->assertEquals(2, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context2, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($context2, $listener[0]->aCallCount[$eventName]['lastContext']);

        //invoke normally
        $dispatcher->triggerEvent($eventName, $context1);
        $this->assertEquals(3, $listener[0]->aCallCount[$eventName]['count']);
        $this->assertEquals($context1, $listener[0]->aCallCount[$eventName]['lastContext']);
        $this->assertSame($context1, $listener[0]->aCallCount[$eventName]['lastContext']);
    }


    protected function checkIdenticalListeners($expected, $actual)
    {
        if (is_array($expected)) {
            $this->assertTrue(is_array($actual));
            if (is_object($expected[0])) {
                $this->assertSame($expected[0], $actual[0]);
            }
            $this->assertEquals($expected[0], $actual[0]);
            $this->assertSame($expected[1], $actual[1]);
        } else {
            $this->assertSame($expected, $actual);
        }
    }
}
function listener3(OX_Admin_UI_Event_EventContext $context)
{
    if (isset($context->data["callcount"])) {
        $context->data["callcount"]++;
    } else {
        $context->data["callcount"] = 1;
    }

    return $context;
}
