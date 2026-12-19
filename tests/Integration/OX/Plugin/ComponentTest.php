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

namespace RV\Tests\Integration\OX\Plugin;

use OA_Cache;
use OX_Component;
use OX_Extension_Common;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once LIB_PATH . '/Plugin/Component.php';

#[Group('plg')]
class ComponentTest extends TestCase
{
    public function test_getListOfRegisteredComponentsForHook(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'] = '/lib/OX/Plugin/tests/data/plugins/etc/';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'] = '/lib/OX/Plugin/tests/data/www/admin/plugins/';
        $GLOBALS['_MAX']['CONF']['plugins'] = ['testPluginPackage' => 1];
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testPlugin' => 1];

        require_once LIB_PATH . '/Extension/ExtensionCommon.php';
        $previousHooks = $GLOBALS['_MAX']['ComponentHooks'] ?? null;
        $cache = new OA_Cache('Plugins', 'ComponentHooks');
        $cache->setFileNameProtection(false);

        try {
            unset($GLOBALS['_MAX']['ComponentHooks']);
            $extension = new OX_Extension_Common();
            $this->assertTrue($extension->cacheComponentHooks());

            $expectedHooks = ['admin:testPlugin:testPlugin'];
            $this->assertSame($expectedHooks, OX_Component::getListOfRegisteredComponentsForHook('duringTest'));

            unset($GLOBALS['_MAX']['ComponentHooks']);
            $cache->clear();

            $this->assertSame($expectedHooks, OX_Component::getListOfRegisteredComponentsForHook('duringTest'));
            $this->assertSame($expectedHooks, $cache->load()['duringTest']);
        } finally {
            $cache->clear();
            if ($previousHooks === null) {
                unset($GLOBALS['_MAX']['ComponentHooks']);
            } else {
                $GLOBALS['_MAX']['ComponentHooks'] = $previousHooks;
            }
        }
    }
}
