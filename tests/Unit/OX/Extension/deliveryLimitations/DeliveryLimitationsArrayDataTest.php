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

namespace RV\Tests\Unit\OX\Extension\deliveryLimitations;

use Language_Loader;
use PHPUnit\Framework\Attributes\Group;
use Plugins_DeliveryLimitations_CommaSeparatedData;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/Plugin.php';
require_once LIB_PATH . '/Extension/deliveryLimitations/DeliveryLimitationsCommaSeparatedData.php';
/**
 * A class for testing the Plugins_DeliveryLimitations_Client_Browser class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
class DeliveryLimitationsArrayDataTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }

    public function test_preCompile(): void
    {
        $oPlugin = new class () extends Plugins_DeliveryLimitations_CommaSeparatedData {};

        $this->assertEquals('ab,cd,ef,gh', $oPlugin->_preCompile('ab,cd,ef,gh'));
        $this->assertEquals('ab,cd,ef,gh', $oPlugin->_preCompile('aB,cD, ef,gh '));
        $this->assertEquals('a\\b,cd,ef,gh', $oPlugin->_preCompile('a\\b,cd,ef,gh'));
    }
}
