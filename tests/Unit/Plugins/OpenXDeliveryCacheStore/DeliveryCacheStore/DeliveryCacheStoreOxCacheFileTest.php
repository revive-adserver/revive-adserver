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
use Plugins_DeliveryCacheStore_oxCacheFile_oxCacheFile;

require_once LIB_PATH . '/Plugin/Component.php';
require_once MAX_PATH . '/lib/max/Delivery/cache.php';
/**
 * A class for testing the Plugins_DeliveryCacheStore_OxCacheFile_OxCacheFile class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryCacheStoreOxCacheFileTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryCacheStore/plugins/deliveryCacheStore/oxCacheFile/oxCacheFile.delivery.php';
        require_once MAX_PATH . '/plugins_repo/openXDeliveryCacheStore/plugins/deliveryCacheStore/oxCacheFile/oxCacheFile.class.php';
    }

    /**
     * Tests the delivery part of this plugin.
     */

    /**
     * A method to test the Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheRetrieve
     */
    public function test_Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheRetrieve(): void
    {
        $content = [ 'string' => 'teststring', 'num' => -1];
        $name = 'testname';
        $filename = OA_Delivery_Cache_buildFileName($name);
        Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheStore($filename, $content);

        // Test reading new created file
        $result = Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheRetrieve($filename, $name);
        $this->assertEquals($content, $result);

        $oPlgOxCacheFile = $this->newCacheStore();
        $oPlgOxCacheFile->deleteCacheFile($filename);
    }

    /**
     * A method to test the Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheStore
     */
    public function test_Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheStore(): void
    {
        $content = [ 'string' => 'teststring', 'num' => -1];
        $name = 'testname';
        $filename = OA_Delivery_Cache_buildFileName($name);
        $cachefile = $GLOBALS['OA_Delivery_Cache']['path'] . $filename;

        Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheStore($filename, $content);
        // Check if file exists
        $this->assertTrue(file_exists($cachefile));

        $aFileContent = file($cachefile);
        $this->assertEquals(10, count($aFileContent));
        // test several lines (what if var_export gives different result in new version php?)
        $this->assertEquals('$cache_contents   = array (', trim($aFileContent[2]));
        $this->assertEquals("'string' => 'teststring',", trim($aFileContent[3]));
        $this->assertEquals("'num' => -1,", trim($aFileContent[4]));
        $this->assertEquals('$cache_complete   = true;', trim($aFileContent[7]));

        $content = null;
        Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheStore($filename, $content);
        // Check if file exists
        $this->assertTrue(file_exists($cachefile));

        $aFileContent = file($cachefile);
        $this->assertEquals(7, count($aFileContent));
        $this->assertEquals('$cache_contents   = NULL;', trim($aFileContent[2]));
        $this->assertEquals('$cache_complete   = true;', trim($aFileContent[4]));

        $oPlgOxCacheFile = $this->newCacheStore();
        $oPlgOxCacheFile->deleteCacheFile($filename);
    }

    public function test_cacheStoreReturnsFalseWhenDestinationCannotBeReplacedByAFile(): void
    {
        $temporaryDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ox_cache_' . uniqid();
        $this->assertTrue(@mkdir($temporaryDirectory));
        $originalCachePath = $GLOBALS['OA_Delivery_Cache']['path'];
        $GLOBALS['OA_Delivery_Cache']['path'] = $temporaryDirectory . DIRECTORY_SEPARATOR;

        $filename = OA_Delivery_Cache_buildFileName('blocked_destination');
        $destination = $GLOBALS['OA_Delivery_Cache']['path'] . $filename;
        $this->assertTrue(@mkdir($destination));

        try {
            $result = Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheStore($filename, null);
            $this->assertFalse((bool) $result);
        } finally {
            $this->assertTrue(rmdir($destination));
            $GLOBALS['OA_Delivery_Cache']['path'] = $originalCachePath;
            @rmdir($temporaryDirectory);
        }
    }

    /**
     * Tests the class part of this plugin.
     */

    /**
     * A method to test the _deleteCacheFile method
     */
    public function test__deleteCacheFile(): void
    {
        $oPlgOxCacheFile = $this->newCacheStore();
        $content = null;
        $name = 'test';
        $filename = OA_Delivery_Cache_buildFileName($name);
        $cachefile = $GLOBALS['OA_Delivery_Cache']['path'] . $filename;

        Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheStore($filename, $content);
        $this->assertTrue(file_exists($cachefile));
        $oPlgOxCacheFile->_deleteCacheFile($filename);
        $this->assertFalse(file_exists($cachefile));
    }

    /**
     * A method to test the _deleteAll mathod
     */
    public function test__deleteAll(): void
    {
        $oPlgOxCacheFile = $this->newCacheStore();
        $content = null;
        $name = 'test';
        $filename = OA_Delivery_Cache_buildFileName($name);
        $cachefile = $GLOBALS['OA_Delivery_Cache']['path'] . $filename;

        Plugin_deliveryCacheStore_oxCacheFile_oxCacheFile_Delivery_cacheStore($filename, $content);
        $this->assertTrue(file_exists($cachefile));
        $oPlgOxCacheFile->_deleteAll();
        $this->assertFalse(file_exists($cachefile));
    }

    /**
     * The component, with the names OX_Component::factory() would set
     */
    private function newCacheStore(): Plugins_DeliveryCacheStore_oxCacheFile_oxCacheFile
    {
        $oComponent = new Plugins_DeliveryCacheStore_oxCacheFile_oxCacheFile();
        $oComponent->extension = 'deliveryCacheStore';
        $oComponent->group = 'oxCacheFile';
        $oComponent->component = 'oxCacheFile';

        return $oComponent;
    }
}
