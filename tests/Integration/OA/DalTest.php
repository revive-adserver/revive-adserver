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

namespace RV\Tests\Integration\OA;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use DataGenerator;
use OA_Dal;
use DataObjects_Banners;
use PEAR;
use MAX_Dal_Admin_Banners;
use OA_DB_Table_Priority;
use TestEnv;
use OA_DB;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the OA_Dal class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class DalTest extends TestCase
{
    /**
     * A method to clean up DataGenerator created records at the end of each test.
     */
    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    /**
     * Test that method returns correct object when DataObject exists and false otherwise.
     *
     * @TODO Add PEAR_Error expectations to simpletest in order to catch them
     */
    public function testFactoryDO(): void
    {
        // Test when object exists
        $doBanners = OA_Dal::factoryDO('banners');
        $this->assertInstanceOf(DataObjects_Banners::class, $doBanners);

        // Test when object doesn't exist
        PEAR::staticPushErrorHandling(PEAR_ERROR_RETURN);
        $doBanners = OA_Dal::factoryDO('foo' . random_int(0, mt_getrandmax()));
        PEAR::staticPopErrorHandling();

        $this->assertFalse((bool) $doBanners);
    }

    public function testCheckIfDoExists(): void
    {
        // Test when object exists
        $this->assertTrue((bool) OA_Dal::checkIfDoExists('banners'));

        // Test when object doesn't exist
        $this->assertFalse((bool) OA_Dal::checkIfDoExists('foo_1234'));
    }

    public function testStaticGetDO(): void
    {
        // create test record
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->acls_updated = '2007-04-03 20:41:33';
        $bannerId = DataGenerator::generateOne($doBanners);

        // Test that we retreived that record from database
        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $this->assertInstanceOf(DataObjects_Banners::class, $doBanners);
        $this->assertEquals($doBanners->bannerid, $bannerId);

        // Test that false is returned if record doesn't exist
        $doBanners = OA_Dal::staticGetDO('banners', $id = 123);
        $this->assertFalse((bool) $doBanners);
    }

    /**
     * Test that method returns correct object when DataObject exists and false otherwise.
     *
     * @TODO Add PEAR_Error expectations to simpletest in order to catch them
     */
    public function testFactoryDAL(): void
    {
        // Test when object exists
        $dalBanners = OA_Dal::factoryDAL('banners');
        $this->assertInstanceOf(MAX_Dal_Admin_Banners::class, $dalBanners);

        // Test when object doesn't exist
        PEAR::staticPushErrorHandling(PEAR_ERROR_RETURN);
        $dalBanners = OA_Dal::factoryDAL('foo' . random_int(0, mt_getrandmax()));
        PEAR::staticPopErrorHandling();

        $this->assertFalse((bool) $dalBanners);
    }


    public function testIsValidDate(): void
    {
        $this->assertTrue((bool) OA_Dal::isValidDate('2007-03-01'));
        $this->assertFalse((bool) OA_Dal::isValidDate('0'));
        $this->assertFalse((bool) OA_Dal::isValidDate(null));
    }

    public function testBachInsertLoadInfile(): void
    {
        $this->_testBatchInsert('batchInsert');
    }

    public function testBachInsertPlain(): void
    {
        $this->_testBatchInsert('batchInsertPlain');
    }

    public function _testBatchInsert($method)
    {
        $oTable = OA_DB_Table_Priority::singleton();
        $oTable->createTable('tmp_ad_required_impression');

        $this->assertEquals([], $this->_getbatchInsertRecords());
        $aData = [
            [
                'ad_id' => '23',
                'required_impressions' => '140',
            ],
            [
                'ad_id' => '29',
                'required_impressions' => '120',
            ],
        ];
        $result = OA_Dal::$method('tmp_ad_required_impression', ['ad_id', 'required_impressions'], $aData);
        $this->assertEquals(2, $result);

        $result = $this->_getbatchInsertRecords();
        $this->assertTrue(count($result) == 2);
        $this->assertEquals($aData, $result);

        $oneMoreRow = [
            [100, 2],
        ];
        $result = OA_Dal::$method('tmp_ad_required_impression', ['ad_id', 'required_impressions'], $oneMoreRow);
        $this->assertEquals(1, $result);
        $result = $this->_getbatchInsertRecords();
        $this->assertTrue(count($result) == 3);
        $this->assertEquals(
            array_merge($aData, [
                [
                    'ad_id' => 100,
                    'required_impressions' => 2,
                ]]),
            $result,
        );
        TestEnv::dropTempTables();
    }

    public function _getbatchInsertRecords()
    {
        $oDbh = OA_DB::singleton();
        $query = "SELECT *
        		FROM " . $oDbh->quoteIdentifier('tmp_ad_required_impression', true) . "
        		ORDER BY ad_id ASC";
        return $oDbh->query($query)->fetchAll();
    }
}
