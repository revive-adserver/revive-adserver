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
use OX_Component;

require_once MAX_PATH . '/lib/max/Delivery/cache.php';
/**
 * A class for testing the cache.php functions.
 *
 * To run all tests installed delivery cache storage plugin is required.
 * Don't forget to set plugin enabled in test.conf.php
 * if [delivery] cacheStorePlugin = Extension/Group/Component   (e.g. deliveryCacheStore:oxCacheFile:oxCacheFile)
 * add to [pluginGroupComponents] entry: Group=1        (e.g. oxCacheFile=1)
 *
 * If you want to run tests for memcached plugin you have to set additionally set
 * memcachedServers in [delivery] section in test.conf
 * e.g.
 * [delivery]
 * memcachedServers = 127.0.0.1:11211  ; If you run memcached server on same host and default port
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('del')]
class CacheTest extends TestCase
{
    /**
     * delivery cache store plugin
     * Used to clear cache
     *
     * @var Plugins_DeliveryCacheStore
     */
    public $oDeliveryCacheStore;

    protected function setUp(): void
    {
        $this->oDeliveryCacheStore = OX_Component::factoryByComponentIdentifier($GLOBALS['_MAX']['CONF']['delivery']['cacheStorePlugin']);

        parent::setUp();
    }

    /**
     * Tests OA_Delivery_Cache_fetch function
     */
    public function test_OA_Delivery_Cache_fetch(): void
    {
        if ($this->oDeliveryCacheStore === false) {
            $this->markTestSkipped('There is no cache store plugin');
        }

        $name = 'test';
        $this->oDeliveryCacheStore->deleteCacheFile($name);

        // Test fetch for non existing entry
        $this->assertFalse((bool) OA_Delivery_Cache_fetch($name));

        $content = [ 'string' => 'teststring', 'num' => -1];
        OA_Delivery_Cache_store($name, $content);

        // Test existing entry
        $this->assertEquals($content, OA_Delivery_Cache_fetch($name));

        // Change cache time using cache storage interface
        $filename = OA_Delivery_Cache_buildFileName($name);
        $aCacheVar = OX_Delivery_Common_hook(
            'cacheRetrieve',
            [$filename],
            $GLOBALS['_MAX']['CONF']['delivery']['cacheStorePlugin'],
        );
        $aCacheVar['cache_time'] = MAX_commonGetTimeNow() - $GLOBALS['OA_Delivery_Cache']['expiry'] - 1;
        OX_Delivery_Common_hook(
            'cacheStore',
            [$filename, $aCacheVar],
            $GLOBALS['_MAX']['CONF']['delivery']['cacheStorePlugin'],
        );

        // Test expired cache
        $this->assertFalse((bool) OA_Delivery_Cache_fetch($name));

        // Test if second call recive data - "permament cache" option
        $this->assertEquals($content, OA_Delivery_Cache_fetch($name));

        // Test if cache is expired for given expire time
        OA_Delivery_Cache_store($name, $content, false, MAX_commonGetTimeNow() - 5);
        // Test expired cache
        $this->assertFalse((bool) OA_Delivery_Cache_fetch($name));

        $this->oDeliveryCacheStore->deleteCacheFile($name);
    }

    /**
     * Tests OA_Delivery_Cache_store function
     */
    public function test_OA_Delivery_Cache_store(): void
    {
        if ($this->oDeliveryCacheStore === false) {
            $this->markTestSkipped('There is no cache store plugin');
        }

        $name = 'test';
        $this->oDeliveryCacheStore->deleteCacheFile($name);

        $content = [ 'string' => 'teststring', 'num' => -1];
        OA_Delivery_Cache_store($name, $content);

        // Get cache using cache storage interface
        $filename = OA_Delivery_Cache_buildFileName($name);
        $aCacheVar = OX_Delivery_Common_hook(
            'cacheRetrieve',
            [$filename],
            $GLOBALS['_MAX']['CONF']['delivery']['cacheStorePlugin'],
        );
        $this->assertTrue(is_array($aCacheVar));
        $this->assertEquals($content, $aCacheVar['cache_contents']);
        $this->assertEquals($name, $aCacheVar['cache_name']);
        $this->assertNotNull($aCacheVar['cache_time']);
        $this->assertTrue($aCacheVar['cache_time'] <= MAX_commonGetTimeNow());
        $this->assertTrue(array_key_exists('cache_expire', $aCacheVar));
        $this->assertNull($aCacheVar['cache_expire']);

        $expireTime = MAX_commonGetTimeNow() + 1200;
        $content = [ 'string' => 'teststring2', 'num' => -23, 'specialChars' => addslashes(serialize(("\x00\xff\x02\xea")))];
        OA_Delivery_Cache_store($name, $content, false, $expireTime);
        $aCacheVar = OX_Delivery_Common_hook(
            'cacheRetrieve',
            [$filename],
            $GLOBALS['_MAX']['CONF']['delivery']['cacheStorePlugin'],
        );
        $this->assertTrue(is_array($aCacheVar));
        $this->assertEquals(4, count($aCacheVar));
        $this->assertEquals($content, $aCacheVar['cache_contents']);
        $this->assertEquals($expireTime, $aCacheVar['cache_expire']);

        $this->oDeliveryCacheStore->deleteCacheFile($name);
    }

    /**
     * Tests OA_Delivery_Cache_store function
     */
    public function test_OA_Delivery_Cache_store_return(): void
    {
        if ($this->oDeliveryCacheStore === false) {
            $this->markTestSkipped('There is no cache store plugin');
        }

        $name = 'test';
        $this->oDeliveryCacheStore->deleteCacheFile($name);

        $content = [ 'string' => 'teststring', 'num' => -1];
        $content2 = [ 'string' => 'teststring2', 'num' => -2];
        $result = OA_Delivery_Cache_store_return($name, $content);
        $this->assertEquals($content, $result);

        // manipulate on cache entry, to change cache_contents
        $filename = OA_Delivery_Cache_buildFileName($name);
        $aCacheVar = OX_Delivery_Common_hook(
            'cacheRetrieve',
            [$filename],
            $GLOBALS['_MAX']['CONF']['delivery']['cacheStorePlugin'],
        );
        $aCacheVar['cache_contents'] = $content2;
        OX_Delivery_Common_hook(
            'cacheStore',
            [$filename, $aCacheVar],
            $GLOBALS['_MAX']['CONF']['delivery']['cacheStorePlugin'],
        );

        // Tests if return cached contents
        $result = OA_Delivery_Cache_store_return($name, OA_DELIVERY_CACHE_FUNCTION_ERROR);
        $this->assertEquals($content2, $result);

        // Now tests if store new content
        $result = OA_Delivery_Cache_store_return($name, $content);
        $this->assertEquals($content, $result);
        $aCacheVar = OX_Delivery_Common_hook(
            'cacheRetrieve',
            [$filename],
            $GLOBALS['_MAX']['CONF']['delivery']['cacheStorePlugin'],
        );
        $this->assertEquals($content, $aCacheVar['cache_contents']);
    }

    /**
     * Tests OA_Delivery_Cache_buildFileName function
     */
    public function test_OA_Delivery_Cache_buildFileName(): void
    {
        $filename = 'testname';
        $expected = $GLOBALS['OA_Delivery_Cache']['prefix'] . md5($filename) . '.php';
        $result = OA_Delivery_Cache_buildFileName($filename);
        $this->assertEquals($expected, $result);
    }

    /**
     * Tests test_OA_Delivery_Cache_getName function
     */
    public function test_OA_Delivery_Cache_getName(): void
    {
        $param1 = 5;
        $param2 = 'text';
        $result = OA_Delivery_Cache_getName('MAX_cacheGetTestFunction', $param1, $param2);
        $expected = "testfunction^5^text@" . $GLOBALS['OA_Delivery_Cache']['host'];
        $this->assertEquals($expected, $result);
    }
}
