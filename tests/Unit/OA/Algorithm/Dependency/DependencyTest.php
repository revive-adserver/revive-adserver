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
use OA_Algorithm_Dependency;

require_once MAX_PATH . '/lib/OA/Algorithm/Dependency.php';
require_once MAX_PATH . '/lib/OA/Algorithm/Dependency/Ordered.php';
require_once MAX_PATH . '/lib/OA/Algorithm/Dependency/Source/HoA.php';
/**
 * A class for testing the OA_Algorithm_DependencySource class
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('mol')]
class DependencyTest extends TestCase
{
    public function testDependcy(): void
    {
        // test depends
        $items = [
            'C', 'B', 'F',
            'A' => ['B', 'C'],
            'E' => ['B'],
            'D' => ['A', 'E'],
        ];
        $source = new OA_Algorithm_Dependency_Source_HoA($items);
        $dep = new OA_Algorithm_Dependency($source);

        $ret = $dep->depends(['B']);
        $this->assertEquals([], $ret);

        $ret = $dep->depends(['A']);
        $this->assertEquals(['B', 'C'], $ret);

        $ret = $dep->depends(['D']);
        $this->assertEquals(['A', 'B', 'C', 'E'], $ret);

        // test schedule
        $ret = $dep->schedule(['G']);
        $this->assertFalse((bool) $ret);

        $ret = $dep->schedule(['B']);
        $this->assertEquals(['B'], $ret);

        $ret = $dep->schedule(['A']);
        $this->assertEquals(['A', 'B', 'C'], $ret);

        $ret = $dep->schedule(['D']);
        $this->assertEquals(['A', 'B', 'C', 'D', 'E'], $ret);

        // test schedule all
        $ret = $dep->scheduleAll();
        $this->assertEquals(['A', 'B', 'C', 'D', 'E', 'F'], $ret);
    }

    public function getAlgorithmWithData($selected = [], $ignoreOrphans = false)
    {
        $items = [
            'C', 'B', 'F',
            'A' => ['B', 'C'],
        ];
        $source = new OA_Algorithm_Dependency_Source_HoA($items);
        return new OA_Algorithm_Dependency($source, $selected, $ignoreOrphans);
    }

    public function testUseOfIgnoreOrphans(): void
    {
        $dep = $this->getAlgorithmWithData();

        $ret = $dep->depends(['A', 'G']);
        $this->assertFalse((bool) $ret);
        $ret = $dep->schedule(['A', 'G']);
        $this->assertFalse((bool) $ret);

        $dep = $this->getAlgorithmWithData([], $ignoreOrphans = true);
        $ret = $dep->depends(['A', 'G']);
        $this->assertEquals(['B', 'C'], $ret);
        $ret = $dep->schedule(['A', 'G']);
        $this->assertEquals(['A', 'B', 'C', 'G'], $ret);
    }

    public function testUseOfSelected(): void
    {
        $dep = $this->getAlgorithmWithData(['C']);

        $ret = $dep->depends(['A']);
        $this->assertEquals(['B'], $ret);

        $ret = $dep->schedule(['A']);
        $this->assertEquals(['A', 'B'], $ret);
    }
}
