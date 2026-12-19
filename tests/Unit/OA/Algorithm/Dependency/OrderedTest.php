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
use OA_Algorithm_Dependency_Ordered;

require_once MAX_PATH . '/lib/OA/Algorithm/Dependency/Ordered.php';
require_once MAX_PATH . '/lib/OA/Algorithm/Dependency/Source/HoA.php';
/**
 * A class for testing the OA_Algorithm_DependencySource class
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('mol')]
class OrderedTest extends TestCase
{
    public function testDependcy(): void
    {
        $items = [
            'C', 'B', 'F',
            'A' => ['B', 'C'],
            'E' => ['B'],
            'D' => ['A', 'E'],
        ];
        $source = new OA_Algorithm_Dependency_Source_HoA($items);
        $dep = new OA_Algorithm_Dependency_Ordered($source);

        // test schedule
        $ret = $dep->schedule(['G']);
        $this->assertFalse((bool) $ret);

        $ret = $dep->schedule(['B']);
        $this->assertEquals(['B'], array_values($ret));

        $ret = $dep->schedule(['A']);
        $this->assertEquals(['B', 'C', 'A'], array_values($ret));

        $ret = $dep->schedule(['D']);
        $this->assertEquals(['B', 'C', 'E', 'A', 'D'], array_values($ret));

        // test schedule all
        $ret = $dep->scheduleAll();
        $this->assertEquals(['B', 'C', 'E', 'F', 'A', 'D'], array_values($ret));
    }

    public function testNestedDependencies(): void
    {
        $source = new OA_Algorithm_Dependency_Source_HoA([
            'A' => ['B'],
            'B' => ['C'],
            'C' => ['D'],
            'D',
        ]);
        $dep = new OA_Algorithm_Dependency_Ordered($source);
        $this->assertEquals(['D', 'C', 'B', 'A'], array_values($dep->schedule(['A'])));
    }

    public function testDependencyCycle(): void
    {
        $source = new OA_Algorithm_Dependency_Source_HoA([
            'A' => ['B'],
            'B' => ['A'],
        ]);
        $dep = new OA_Algorithm_Dependency_Ordered($source);
        $this->assertFalse((bool) $dep->schedule(['A']));
    }

    public function getAlgorithmWithData($selected = [], $ignoreOrphans = false)
    {
        $items = [
            'C', 'B', 'F',
            'A' => ['B', 'C'],
        ];
        $source = new OA_Algorithm_Dependency_Source_HoA($items);
        return new OA_Algorithm_Dependency_Ordered($source, $selected, $ignoreOrphans);
    }

    public function testUseOfIgnoreOrphans(): void
    {
        $dep = $this->getAlgorithmWithData();

        $ret = $dep->schedule(['A', 'G']);
        $this->assertFalse((bool) $ret);

        $dep = $this->getAlgorithmWithData([], $ignoreOrphans = true);
        $ret = $dep->schedule(['A', 'G']);
        $this->assertEquals(['B', 'C', 'A'], array_values($ret));
    }

    public function testUseOfSelected(): void
    {
        $dep = $this->getAlgorithmWithData(['C']);

        $ret = $dep->schedule(['A']);
        $this->assertEquals(['B', 'A'], array_values($ret));
    }
}
