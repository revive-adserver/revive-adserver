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

namespace RV\Tests\Integration\OA\Dal;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Dal_ApplicationVariables;

require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
/**
 * A class for testing the OA_Dal_ApplicationVariables class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class ApplicationVariablesTest extends TestCase
{
    /**
     * Test set, getAll, delete
     *
     */
    public function testSetGetAllDelete(): void
    {
        // Force cache clean-up
        OA_Dal_ApplicationVariables::cleanCache();

        $result = OA_Dal_ApplicationVariables::getAll();
        $this->assertEquals([], $result);

        $aData = [
            'one' => 'foo',
            'two' => 'bar',
        ];

        foreach ($aData as $k => $v) {
            $result = OA_Dal_ApplicationVariables::set($k, $v);
            $this->assertTrue((bool) $result);
        }

        // Check cached values
        $result = OA_Dal_ApplicationVariables::getAll();
        $this->assertEquals($aData, $result);

        // Force cache clean-up
        OA_Dal_ApplicationVariables::cleanCache();

        // Check DB-stored values
        $result = OA_Dal_ApplicationVariables::getAll();
        $this->assertEquals($aData, $result);

        foreach (array_keys($aData) as $name) {
            $result = OA_Dal_ApplicationVariables::delete($name);
            $this->assertTrue((bool) $result);
        }
    }

    /**
     * Test set, get and delete
     *
     */
    public function testSetGetDelete(): void
    {
        // Force cache clean-up
        OA_Dal_ApplicationVariables::cleanCache();

        $result = OA_Dal_ApplicationVariables::get('foo');
        $this->assertNull($result);

        $result = OA_Dal_ApplicationVariables::set('foo', 'bar');
        $this->assertTrue((bool) $result);

        // Check cached values
        $result = OA_Dal_ApplicationVariables::get('foo');
        $this->assertEquals('bar', $result);

        // Force cache clean-up
        OA_Dal_ApplicationVariables::cleanCache();

        // Check DB-stored values
        $result = OA_Dal_ApplicationVariables::get('foo');
        $this->assertEquals('bar', $result);

        $result = OA_Dal_ApplicationVariables::set('foo', 'foobar');
        $this->assertTrue((bool) $result);

        // Check cached values
        $result = OA_Dal_ApplicationVariables::get('foo');
        $this->assertEquals('foobar', $result);

        // Force cache clean-up
        OA_Dal_ApplicationVariables::cleanCache();

        // Check DB-stored values
        $result = OA_Dal_ApplicationVariables::get('foo');
        $this->assertEquals('foobar', $result);

        $result = OA_Dal_ApplicationVariables::delete('foo');
        $this->assertTrue((bool) $result);

        // Check cached values
        $result = OA_Dal_ApplicationVariables::get('foo');
        $this->assertNull($result);

        // Force cache clean-up
        OA_Dal_ApplicationVariables::cleanCache();

        // Check DB-stored values
        $result = OA_Dal_ApplicationVariables::get('foo');
        $this->assertNull($result);
    }

    /**
     * Test delete
     *
     */
    public function testDelete(): void
    {
        $result = OA_Dal_ApplicationVariables::delete('foo');
        $this->assertFalse((bool) $result);
    }

    /**
     * Test generatin platform hash
     *
     */
    public function testGeneratePlatformHash(): void
    {
        $hash1 = OA_Dal_ApplicationVariables::generatePlatformHash();
        $hash2 = OA_Dal_ApplicationVariables::generatePlatformHash();
        $this->assertEquals(40, strlen($hash1));
        $this->assertEquals(40, strlen($hash2));
        $this->assertNotEquals($hash1, $hash2);
    }
}
