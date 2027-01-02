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

namespace RV\Tests\Unit\OA;

use Cache_Lite;
use OA_Cache;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Cache.php';
/**
 * A class for testing the OX_ManagerPlugin class.
 *
 * @package Plugins
 * @subpackage TestSuite
 */
#[Group('cor')]
class CacheTest extends TestCase
{
    public $aData;

    private $serverSave;

    protected function setUp(): void
    {
        $this->aData = $this->_createTestArray();
        $this->serverSave = $_SERVER['HTTP_HOST'];
        $_SERVER['HTTP_HOST'] = 'servername';
    }

    protected function tearDown(): void
    {
        $this->aData = null;
        $_SERVER['HTTP_HOST'] = $this->serverSave;
    }

    public function test_Cache(): void
    {
        // Default never expire
        $oCache = new OA_Cache('testId', 'testGroup');

        $this->assertEquals('testId', $oCache->id);
        $this->assertEquals('servername_testGroup', $oCache->group);
        $this->assertEquals(MAX_PATH . '/var/cache/', $oCache->oCache->_cacheDir);
        $this->assertInstanceOf(Cache_Lite::class, $oCache->oCache);
        $this->assertNull($oCache->oCache->_lifeTime);
        $this->assertEquals('md5', $oCache->oCache->_readControlType);
        //$this->assertTrue($oCache->oCache->_dontCacheWhenTheResultIsFalse);
        $this->assertTrue((bool) $oCache->oCache->_automaticSerialization);

        // test that the test data passes first
        $this->_assertTestArray($this->aData);

        // Test no validity check
        $this->assertTrue((bool) $oCache->save($this->aData));
        $aCache = $oCache->load(true);
        $this->_assertTestArray($aCache);

        // Test validity check ... requires some test setup (lifetime, refreshdate)
        //$aCache = $oCache->load(false);
        //$this->_assertTestArray($aCache);

        $this->assertTrue((bool) $oCache->clear());
        $aCache = $oCache->load();
        $this->assertTrue(empty($aCache));

        // Test lifeTime
        $oCache = new OA_Cache('testId', 'testGroup', 10);
        $this->assertInstanceOf(Cache_Lite::class, $oCache->oCache);
        $this->assertEquals(10, $oCache->oCache->_lifeTime);
    }

    public function _createTestArray()
    {
        $aArray = [
            'testString' => 'abcdefghijklmnopqrstuvwxyz01234567890',
            'testInteger' => 1234567890,
            'testFloat' => 1234567890.0987654321,
            'testBinary' => decbin(1234567890),
            'testHex' => dechex(1234567890),
            'testDateTime' => getdate(),
            'testUTF8' => 'àbcdèéfghìjklmnopqrstùvwxyz01234567890',
        ];
        $aResult[0] = $aArray;
        $aResult[0][0] = $aArray;
        $aResult[0][1] = $aArray;
        $aResult[0][1][0] = $aArray;
        return $aResult;
    }

    public function _assertTestArray($aResult)
    {
        $elems = count($this->aData[0]);

        $this->assertEquals(1, count($aResult));
        $this->assertEquals(9, count($aResult[0]));
        $this->assertEquals(7, count($aResult[0][0]));
        $this->assertEquals(8, count($aResult[0][1]));
        $this->assertEquals(7, count($aResult[0][1][0]));

        for ($i = 0;$i < 4;$i++) {
            switch ($i) {
                case 0:
                    $aExpect = $this->aData[0];
                    $aActual = $aResult[0];
                    $msg = 'IDX [0] : ';
                    break;
                case 1:
                    $aExpect = $this->aData[0][0];
                    $aActual = $aResult[0][0];
                    $msg = 'IDX [0][0] : ';
                    break;
                case 2:
                    $aExpect = $this->aData[0][1];
                    $aActual = $aResult[0][1];
                    $msg = 'IDX [0][1] : ';
                    break;
                case 3:
                    $aExpect = $this->aData[0][1][0];
                    $aActual = $aResult[0][1][0];
                    $msg = 'IDX [0][1][0] : ';
                    break;
            }

            foreach ($aExpect as $key => $val) {
                $this->assertEquals($val, $aActual[$key], $msg . ' Expected ' . var_export($val, true) . ' got ' . var_export($aActual[$key], true) . ' key ' . $key);
            }
        }
    }

    public function testLifeTime(): void
    {
        $oCache = new OA_Cache('test', 'oxpTestCache', 10);
        $oCache->setFileNameProtection(false);
        $oCache->clear();

        // File not exist
        $result = $oCache->load(false);
        $this->assertFalse((bool) $result);

        $data = 'test';
        $oCache->save($data);

        // File exists
        $result = $oCache->load(false);
        $this->assertEquals($data, $result);

        // Wait 3 seconds and set cache lifetime to 1 second
        sleep(3);
        $oCache = new OA_Cache('test', 'oxpTestCache', 1);
        $oCache->setFileNameProtection(false);

        // File exists but is not valid
        $result = $oCache->load(false);
        $this->assertFalse((bool) $result);

        // Try to retrive cache ignoring lifetime
        $result = $oCache->load(true);
        $this->assertEquals($data, $result);
    }

    /**
     * Another process can open the file, which empties it, before it writes the data
     */
    public function testIncompleteFile(): void
    {
        $oCache = new OA_Cache('test', 'oxpTestCache');
        $oCache->save('test');
        $file = $oCache->oCache->_file;

        foreach (['', 'too short'] as $content) {
            file_put_contents($file, $content);
            $this->assertFalse($oCache->load(true));
        }

        // It can be saved again
        $this->assertTrue($oCache->save('test'));
        $this->assertSame('test', $oCache->load(true));

        $oCache->clear();
    }

    public function testCacheDir(): void
    {
        $oCache = new OA_Cache('test', 'oxpTestCache');
        $oCache->clear();

        $result = $oCache->load(true);
        $this->assertFalse((bool) $result);

        $newCacheDir = MAX_PATH . '/lib/OA/tests/data/';

        $serverName = $_SERVER['HTTP_HOST'];
        $_SERVER['HTTP_HOST'] = 'myhost';

        $oCache = new OA_Cache('test', 'oxpTestCache', null, $newCacheDir);
        $oCache->setFileNameProtection(false);

        $result = $oCache->load(true);
        $this->assertEquals('test', $result);

        $_SERVER['HTTP_HOST'] = $serverName;
    }
}
