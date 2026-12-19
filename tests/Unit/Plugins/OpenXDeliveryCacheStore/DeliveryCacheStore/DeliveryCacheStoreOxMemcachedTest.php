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

namespace RV\Tests\Unit\Plugins\OpenXDeliveryCacheStore\DeliveryCacheStore;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RV\Tests\TestCase;
use Plugins_DeliveryCacheStore_oxMemcached_oxMemcached;

require_once LIB_PATH . '/Plugin/Component.php';
require_once MAX_PATH . '/lib/max/Delivery/cache.php';
/**
 * A class for testing the Plugins_DeliveryCacheStore_oxMemcached_oxMemcached class.
 *
 * To run tests of memcached plugin you have to create [oxMemcached] section in test.conf
 * and set memcachedServers parameter in this new section
 * Don't forget to run memcached first!
 *
 * e.g.
 * [oxMemcached]
 * memcachedServers = 127.0.0.1:11211  ; If you run memcached server on same host and default port
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryCacheStoreOxMemcachedTest extends TestCase
{
    /**
     * Memcached connection
     */
    public $oMemcached;

    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryCacheStore/plugins/deliveryCacheStore/oxMemcached/oxMemcached.delivery.php';
        require_once MAX_PATH . '/plugins_repo/openXDeliveryCacheStore/plugins/deliveryCacheStore/oxMemcached/oxMemcached.class.php';

        if (empty($GLOBALS['_MAX']['CONF']['oxMemcached']['memcachedServers'])) {
            $this->markTestSkipped('Configure a dedicated test server in [oxMemcached] memcachedServers.');
        }
        if (!class_exists(\Memcached::class) && !class_exists(\Memcache::class)) {
            $this->markTestSkipped('The Memcached or Memcache PHP extension is required.');
        }

        // The installed plugin's setting, which the test configuration lacks
        $GLOBALS['_MAX']['CONF']['oxMemcached'] += ['memcachedExpireTime' => 0];

        _oxMemcached_MemcachedInit();
        $this->oMemcached = $GLOBALS['OA_Delivery_Cache']['MemcachedObject'] ?? null;
        if (!isset($this->oMemcached) || @$this->oMemcached->getVersion() === false) {
            $this->markTestSkipped('The configured Memcached server is unavailable.');
        }
    }

    /**
     * Tests the delivery part of this plugin.
     */

    /**
     * A method to test the Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheRetrieve
     */
    public function Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheRetrieve()
    {
        $content = [ 'string' => 'teststring', 'num' => -1];
        $name = 'testname';
        $filename = OA_Delivery_Cache_buildFileName($name);
        Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheStore($filename, $content);

        // Test retriving new created file
        $result = Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheRetrieve($filename, $name);
        $this->assertEquals($content, $result);

        $oPlgOxMemcached = $this->newCacheStore();
        $oPlgOxMemcached->deleteCacheFile($filename);
    }

    /**
     * A method to test the Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheStore
     */
    public function test_Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheStore(): void
    {

        $content = [ 'string' => 'teststring', 'num' => -1, 'file' => "\x02\x00\xff\xea\x01"];
        $name = 'testname';
        $filename = OA_Delivery_Cache_buildFileName($name);

        Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheStore($filename, $content);

        $cacheContent = $this->oMemcached->get($filename);
        $this->assertEquals($content, unserialize($cacheContent));

        // Test for new content (null)
        $content = null;
        $cacheContent = Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheStore($filename, $content);

        $cacheContent = $this->oMemcached->get($filename);
        $this->assertEquals(serialize($content), $cacheContent);

        $oPlgOxMemcached = $this->newCacheStore();
        $oPlgOxMemcached->deleteCacheFile($filename);
    }

    /**
     * Tests the class part of this plugin.
     */

    /**
     * A method to test the _deleteCacheFile method
     */
    public function test__deleteCacheFile(): void
    {

        $oPlgOxMemcached = $this->newCacheStore();
        $content = null;
        $name = 'test';
        $filename = OA_Delivery_Cache_buildFileName($name);

        Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheStore($filename, $content);
        $cacheContent = $this->oMemcached->get($filename);
        $this->assertEquals(serialize($content), $cacheContent);

        $oPlgOxMemcached->_deleteCacheFile($filename);
        $this->assertFalse((bool) $this->oMemcached->get($filename));
    }

    /**
     * A method to test the _deleteAll mathod
     */
    public function test__deleteAll(): void
    {

        $oPlgOxMemcached = $this->newCacheStore();
        $content = null;
        $name = 'test';
        $filename = OA_Delivery_Cache_buildFileName($name);

        Plugin_deliveryCacheStore_oxMemcached_oxMemcached_Delivery_cacheStore($filename, $content);
        $cacheContent = $this->oMemcached->get($filename);
        $this->assertEquals(serialize($content), $cacheContent);

        $oPlgOxMemcached->_deleteAll();
        $this->assertFalse((bool) $this->oMemcached->get($filename));
    }

    /**
     * The component, with the names OX_Component::factory() would set
     */
    private function newCacheStore(): Plugins_DeliveryCacheStore_oxMemcached_oxMemcached
    {
        $oComponent = new Plugins_DeliveryCacheStore_oxMemcached_oxMemcached();
        $oComponent->extension = 'deliveryCacheStore';
        $oComponent->group = 'oxMemcached';
        $oComponent->component = 'oxMemcached';

        return $oComponent;
    }
}
