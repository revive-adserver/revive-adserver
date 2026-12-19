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

namespace RV\Tests\Unit\Max\Util;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use ArrayUtils;

require_once(MAX_PATH . '/lib/max/Util/ArrayUtils.php');
#[Group('mol')]
class ArrayUtilsTest extends TestCase
{
    public function testUnsetIfKeyNumeric(): void
    {
        $aValuesExpected = [1 => 'aaaa', 2 => 'bbbb', 3 => 'cccc', 'x' => 'zzzz'];
        $aValues = $aValuesExpected;

        ArrayUtils::unsetIfKeyNumeric($aValues, 'non-existent');
        $this->assertEquals($aValuesExpected, $aValues);

        ArrayUtils::unsetIfKeyNumeric($aValues, null);
        $this->assertEquals($aValuesExpected, $aValues);

        ArrayUtils::unsetIfKeyNumeric($aValues, 'zzzz');
        $this->assertEquals($aValuesExpected, $aValues);

        $aValuesExpected = [1 => 'aaaa', 3 => 'cccc', 'x' => 'zzzz'];
        ArrayUtils::unsetIfKeyNumeric($aValues, 'bbbb');
        $this->assertEquals($aValuesExpected, $aValues);

        $aValuesExpected = [1 => 'aaaa', 2 => 'bbbb', 'x' => 'zzzz'];
        $aValues = [1 => 'aaaa', 2 => 'bbbb', 3 => null, 'x' => 'zzzz'];

        ArrayUtils::unsetIfKeyNumeric($aValues, null);
        $this->assertEquals($aValuesExpected, $aValues);
    }
}
