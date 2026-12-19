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

namespace RV\Tests\Integration\Max\Dal\DataObjects;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use DataGenerator;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dal.php';
/**
 * A class for testing non standard DataObjects_Images methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class ImagesTest extends DalTestCase
{
    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testGetUniqueFileNameForDuplication(): void
    {
        // Insert an image
        $doImages = OA_Dal::factoryDO('images');
        $doImages->filename = 'foo.jpg';
        $doImages->contents = '';
        DataGenerator::generateOne($doImages);

        // Get the image out of the DB
        $doImages = OA_Dal::staticGetDO('images', 'filename', 'foo.jpg');

        // Check it
        $expected = 'foo_2.jpg';
        $this->assertEquals($expected, $doImages->getUniqueFileNameForDuplication());
    }

    /**
     * Tests the timestamps are updated correctly.
     *
     * Test 1: Tests the current timestamp is inserted for a new image.
     * Test 2: Tests the timestamp is updated when an image is updated.
     *
     */
    public function testUpdate(): void
    {
        // Test 1
        // Get the start time of the test
        $start = time();
        sleep(1);

        // Insert an image
        $doImages = OA_Dal::factoryDO('images');
        $doImages->filename = 'foo.jpg';
        $doImages->contents = '';
        DataGenerator::generateOne($doImages);

        // Get the image out of the DB
        $doImages = OA_Dal::staticGetDO('images', 'filename', 'foo.jpg');

        // Check the timestamp is > time at start of test and <= current time
        // Deal with MySQL 4.0 timestamps
        if (preg_match('/^(\d\d\d\d)(\d\d)(\d\d)(\d\d)(\d\d)(\d\d)$/', $doImages->t_stamp, $m)) {
            $doImages->t_stamp = "{$m[1]}-{$m[2]}-{$m[3]} {$m[4]}:{$m[5]}:{$m[6]}";
        }
        $actual = strtotime($doImages->t_stamp);
        $this->assertTrue($actual > $start && $actual <= time());

        // Test 2
        // Update the image
        $doImages->contents = '1';
        sleep(1);
        $doImages->update();

        // Get the image out of the DB
        $doImages = OA_Dal::staticGetDO('images', 'filename', 'foo.jpg');

        $oldTime = $actual;
        // Deal with MySQL 4.0 timestamps
        if (preg_match('/^(\d\d\d\d)(\d\d)(\d\d)(\d\d)(\d\d)(\d\d)$/', $doImages->t_stamp, $m)) {
            $doImages->t_stamp = "{$m[1]}-{$m[2]}-{$m[3]} {$m[4]}:{$m[5]}:{$m[6]}";
        }
        $actual = strtotime($doImages->t_stamp);
        $this->assertTrue($actual > $oldTime && $actual <= time());
    }
}
