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

namespace RV\Tests\Unit\OA\Admin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Admin_Option;

require_once MAX_PATH . '/lib/OA/Admin/Option.php';
#[Group('admin')]
class OptionTest extends TestCase
{
    /**
     * Test pearLogPriorityToConstrantName function
     *
     */
    public function test_pearLogPriorityToConstrantName(): void
    {
        $GLOBALS['_MAX']['CONF']['webpath']['adminAssetsVersion'] = '1';

        $oOption = new OA_Admin_Option('settings');
        $this->assertEquals('PEAR_LOG_CRIT', $oOption->pearLogPriorityToConstrantName(PEAR_LOG_CRIT));
        $this->assertEquals('PEAR_LOG_INFO', $oOption->pearLogPriorityToConstrantName('PEAR_LOG_INFO'));
    }
}
