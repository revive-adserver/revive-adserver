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

namespace RV\Tests\Integration\Plugins\OpenXDeliveryCacheStore;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use TestEnv;
use OX_Component;

require_once LIB_PATH . '/Plugin/Component.php';
/**
 * A class for testing the openXDeliveryCacheStore
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
class OpenXdeliveryCacheStoreTest extends TestCase
{
    protected function setUp(): void
    {
        TestEnv::uninstallPluginPackage('openXDeliveryCacheStore');
        TestEnv::installPluginPackage('openXDeliveryCacheStore');
    }

    protected function tearDown(): void
    {
        TestEnv::uninstallPluginPackage('openXDeliveryCacheStore');
    }

    public function test_oxCacheFile_class(): void
    {
        $oComponent = OX_Component::factory('deliveryCacheStore', 'oxCacheFile', 'oxCacheFile');
        $this->_assertClass($oComponent, 'deliveryCacheStore', 'oxCacheFile', 'oxCacheFile');
    }

    public function test_oxMemcached_class(): void
    {
        if (!class_exists(\Memcached::class) && !class_exists(\Memcache::class)) {
            $this->markTestSkipped('The Memcached or Memcache PHP extension is required.');
        }
        $oComponent = OX_Component::factory('deliveryCacheStore', 'oxMemcached', 'oxMemcached');
        $this->_assertClass($oComponent, 'deliveryCacheStore', 'oxMemcached', 'oxMemcached');
    }

    public function _assertClass($oComponent, $extension, $group, $component)
    {
        $sender = $group . '_' . $component;
        $this->assertInstanceOf('Plugins_' . $extension . '_' . $group . '_' . $component, $oComponent, $sender . ' invalid class');
        $this->assertInstanceOf('Plugins_' . $extension, $oComponent, $sender . ' invalid parent class');
        $this->assertTrue(method_exists($oComponent, 'getName'), $sender . ' missing method getName');
        $this->assertTrue(method_exists($oComponent, 'getStatus'), $sender . ' missing method getStatus');
        $this->assertTrue(method_exists($oComponent, '_deleteCacheFile'), $sender . ' missing method _deleteCacheFile');
        $this->assertTrue(method_exists($oComponent, '_deleteAll'), $sender . ' missing method _deleteAll');
    }
}
