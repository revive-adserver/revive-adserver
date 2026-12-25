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
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/Plugin.php';
require_once LIB_PATH . '/Extension/deliveryLimitations/DeliveryLimitations.php';
/**
 * A class for testing the Plugins_DeliveryLimitations class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
class DeliveryLimitationsTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }

    public function testCompile(): void
    {
        $oPlugin = new Dummy_Plugins_DeliveryLimitations();
        $oPlugin->group = 'group';
        $oPlugin->component = 'component';

        $oPlugin->init(['data' => 'Mozilla', 'comparison' => '==', 'group' => 'foo', 'component' => 'bar']);
        $this->assertEquals('MAX_checkGroup_component(\'Mozilla\', \'==\')', $oPlugin->compile());

        $oPlugin->init(['data' => 'Mozil\\la', 'comparison' => '==', 'group' => 'foo', 'component' => 'bar']);
        $this->assertEquals('MAX_checkGroup_component(\'Mozil\\\\la\', \'==\')', $oPlugin->compile());
    }

    public function testCheckComparison(): void
    {
        $oPlugin = new Dummy_Plugins_DeliveryLimitations();
        $oPlugin->aOperations = ['==' => 'is', '!=' => 'is not'];

        $this->assertSame(true, $oPlugin->checkComparison(['comparison' => '==']));
        $this->assertSame(true, $oPlugin->checkComparison(['comparison' => '!=']));
        $this->assertSame('Unknown operator', $oPlugin->checkComparison(['comparison' => '=~']));
        $this->assertSame('Unknown operator', $oPlugin->checkComparison(['comparison' => '']));
        $this->assertSame('Unknown operator', $oPlugin->checkComparison(['comparison' => null]));
        $this->assertSame('Unknown operator', $oPlugin->checkComparison([]));
    }
}
