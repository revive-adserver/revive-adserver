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

namespace RV\Tests\Unit\OA\Algorithm\Dependency;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Algorithm_Dependency_Source_HoA;
use OA_Algorithm_Dependency_Item;

require_once MAX_PATH . '/lib/OA/Algorithm/Dependency/Source/HoA.php';
/**
 * A class for testing the OA_Algorithm_Dependency_Source class and HoA subclass
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('mol')]
class SourceTest extends TestCase
{
    public function testLoad(): void
    {
        // call emptry constructor
        $source = new OA_Algorithm_Dependency_Source_HoA();

        // test load
        $items = [
            'B' => [],
            'C' => [],
            'A' => ['B', 'C'],
        ];
        $source = new OA_Algorithm_Dependency_Source_HoA($items);
        $ret = $source->load();
        $this->assertTrue((bool) $ret);

        // test that items were correctly loaded
        $ret = $source->getItem('A');
        $this->assertEquals(new OA_Algorithm_Dependency_Item('A', ['B', 'C']), $ret);

        $ret = $source->getItem('foo');
        $this->assertFalse((bool) $ret);

        $ret = $source->getItems();
        $this->assertEquals(count($items), count($ret));
        foreach ($ret as $item) {
            $this->assertInstanceOf(OA_Algorithm_Dependency_Item::class, $item);
            $this->assertTrue(isset($items[$item->getId()]));
        }

        // test that re-loading reset elements
        $items = [
            'D' => ['A'],
        ];
        $source = new OA_Algorithm_Dependency_Source_HoA($items);
        $ret = $source->load();
        $this->assertTrue((bool) $ret);

        $ret = $source->getItem('B');
        $this->assertFalse((bool) $ret);

        $ret = $source->getItem('D');
        $this->assertEquals(new OA_Algorithm_Dependency_Item('D', ['A']), $ret);
    }

    public function testMissingDependencies(): void
    {
        // all dependencies are met
        $items = [
            'B' => [],
            'C',
            'A' => ['B', 'C'],
        ];
        $source = new OA_Algorithm_Dependency_Source_HoA($items);
        $source->load();
        $deps = $source->getMissingDependencies();
        $this->assertEquals([], $deps);

        // E doesn't exist, so there are missing dependencies
        $items['D'] = ['A', 'E'];
        $source = new OA_Algorithm_Dependency_Source_HoA($items);
        $source->load();
        $deps = $source->getMissingDependencies();
        $this->assertEquals(['E'], array_values($deps));
    }
}
