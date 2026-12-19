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

namespace RV\Tests\Unit\Max\Delivery;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/Delivery/adRender.php';
// The hooks must be global functions, which a namespaced file can't declare
require_once MAX_PATH . '/lib/max/Delivery/tests/data/magicMacrosHooks.php';
/**
 * @package    MaxDelivery
 * @subpackage TestSuite
 *
 */
#[Group('del')]
class AdRenderMagicMacrosTest extends TestCase
{
    public function test_noHook(): void
    {
        // No hook
        unset($GLOBALS['_MAX']['CONF']['deliveryHooks']['addMagicMacros']);

        $mm = ['foo' => 'bar'];
        _adRenderAddPluginMagicMacros($mm, [], '');

        $this->assertEquals(['foo' => 'bar'], $mm);
    }

    public function test_brokenHook(): void
    {
        $GLOBALS['_MAX']['CONF']['deliveryHooks']['addMagicMacros'] = implode('|', [
            'adRender:test:1',
        ]);

        $mm = ['foo' => 'bar'];
        _adRenderAddPluginMagicMacros($mm, [], '');

        $this->assertEquals(['foo' => 'bar'], $mm);
    }

    public function test_brokenAndGoodHooks(): void
    {
        $GLOBALS['_MAX']['CONF']['deliveryHooks']['addMagicMacros'] = implode('|', [
            'adRender:test:1',
            'adRender:test:2',
        ]);

        $mm = ['foo' => 'bar'];
        _adRenderAddPluginMagicMacros($mm, [], '');

        $this->assertEquals(['foo' => 'bar', 'bar' => 'baz'], $mm);
    }

    public function test_TwoGoodHooksOverwrite(): void
    {
        $GLOBALS['_MAX']['CONF']['deliveryHooks']['addMagicMacros'] = implode('|', [
            'adRender:test:3',
            'adRender:test:2',
        ]);

        $mm = ['foo' => 'bar'];
        _adRenderAddPluginMagicMacros($mm, [], '');

        $this->assertEquals(['foo' => 'bar', 'bar' => 'baz', 'a' => 'b'], $mm);
    }
}
