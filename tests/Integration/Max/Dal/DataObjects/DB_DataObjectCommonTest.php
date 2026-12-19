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
use MAX_Dal_Common;
use PEAR;
use OA_DB;
use DB_DataObjectCommon;
use stdClass;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/max/Dal/DataObjects/DB_DataObjectCommon.php';
// The OA_AUDIT_ACTION_* constants
require_once MAX_PATH . '/lib/max/Dal/DataObjects/Audit.php';
/**
 * A class for testing DB_DataObjectsCommon
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class DB_DataObjectCommonTest extends DalTestCase
{
    protected function setUp(): void
    {
        DataGenerator::cleanUp(
            ['agency', 'clients'],
        );
    }

    protected function tearDown(): void
    {
        // assuming that all test data was created by DataGenerator
        // If it is necessary to recreate entire database we still could do it on the end
        // of each test by calling TestEnv::restoreEnv();
        //DataGenerator::cleanUp(array('banners'));
    }

    public function testFactoryDAL(): void
    {
        $doClients = OA_Dal::factoryDO('clients');
        $dalClients = $doClients->factoryDAL();
        $this->assertInstanceOf(MAX_Dal_Common::class, $dalClients);
    }

    public function testSetDefaultValue(): void
    {
        $doCampaigns = OA_Dal::factoryDO('campaigns');

        // Test 1 : Date Values

        $doCampaigns->expire_time = $doCampaigns->setDefaultValue('expire_time', 6);
        $this->assertNull($doCampaigns->expire_time);

        $doCampaigns->activate_time = $doCampaigns->setDefaultValue('activate_time', 6);
        $this->assertNull($doCampaigns->expire_time);

        $doCampaigns->updated = $doCampaigns->setDefaultValue('updated', 6);
        $this->assertTrue((bool) $doCampaigns->updated);
        $this->assertTrue(time() - strtotime($doCampaigns->updated) < 10, 'elapsed time exceeds margin of 10 seconds');
    }

    public function testGetAll(): void
    {
        // test it returns empty array when no data
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $aCheck = $doCampaigns->getAll();
        $this->assertEquals([], $aCheck);

        // Insert campaigns with default data
        // and few additional records required for testing filters
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignname = $campaignName = 'test name';
        $aData = [
            'reportlastdate' => ['2007-04-03 18:39:45'],
        ];

        DataGenerator::setData('clients', $aData);
        $aCampaignId = DataGenerator::generate($doCampaigns, 2, true);
        $clientId = DataGenerator::getReferenceId('clients');

        $aCampaignId2 = DataGenerator::generate('campaigns', 2, true);
        $clientId2 = DataGenerator::getReferenceId('clients');

        // test getting all records
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $aCheck = $doCampaigns->getAll();
        $this->assertEquals(4, count($aCheck));

        $doCampaignsFilter = OA_Dal::factoryDO('campaigns');
        $doCampaignsFilter->clientid = $clientId;

        // test filtering and test that rows are not indexed by primary key
        $doCampaigns = clone ($doCampaignsFilter);
        $aCheck = $doCampaigns->getAll();
        $this->assertEquals(count($aCheck), count($aCampaignId));
        $this->assertEquals([0, 1], array_keys($aCheck));

        // test indexing with primary keys
        $doCampaigns = clone ($doCampaignsFilter);
        $aCheck = $doCampaigns->getAll([], $indexWithPrimaryKey = true);
        $aTest = array_keys($aCheck);
        sort($aTest);
        $this->assertEquals($aCampaignId, $aTest);
        foreach ($aCheck as $check) {
            $this->assertEquals($check['campaignname'], $campaignName);
        }

        // test flattening if only one field
        $doCampaigns = clone ($doCampaignsFilter);
        $aCheck = $doCampaigns->getAll(['campaignname'], $indexWithPrimaryKey = false, $flatten = true);
        foreach ($aCheck as $check) {
            $this->assertEquals($check, $campaignName);
        }
        // test that we don't have to use array if only one field is set
        $doCampaigns = clone ($doCampaignsFilter);
        $aCheck2 = $doCampaigns->getAll('campaignname', $indexWithPrimaryKey = false, $flatten = true);
        $this->assertEquals($aCheck, $aCheck2);

        // test we could index by any field - not only by primary key
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $aCheck = $doCampaigns->getAll('campaignname', $indexBy = 'clientid', $flatten = true);
        $this->assertEquals(2, count($aCheck));
        $this->assertEquals([$clientId, $clientId2], array_keys($aCheck));
    }

    public function testBelongsToAccount(): void
    {
        // Create dummy user
        $aUser = [
            'contact_name' => 'contact',
            'email_address' => 'email@example.com',
            'username' => 'dummy' . random_int(1, 1000),
            'password' => 'password',
            'default_account_id' => 222,
        ];
        $doUser = OA_Dal::factoryDO('users');
        $doUser->setFrom($aUser);
        $doUser->insert();

        // Test that user belong to itself
        $doAgencyInsert = OA_Dal::factoryDO('agency');
        $agencyid = DataGenerator::generateOne($doAgencyInsert);
        $doAgency = OA_Dal::staticGetDO('agency', $agencyid);
        $aUser = [
            'contact_name' => 'contact',
            'email_address' => 'email@example.com',
            'username' => 'username' . random_int(1, 1000),
            'password' => 'password',
            'default_account_id' => $doAgency->account_id,
        ];
        $userId = $doAgency->createUser($aUser);
        $this->assertTrue((bool) $doAgency->belongsToAccount($doAgency->account_id));
        $this->assertFalse((bool) $doAgency->belongsToAccount(222));

        // Create necessary test data
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyid;
        $doClients->reportlastdate = '2007-04-03 18:39:45';
        $clientId = DataGenerator::generateOne($doClients);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $clientId;
        $campaignId = DataGenerator::generateOne($doCampaigns);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->acls_updated = '2007-04-03 18:39:45';
        $bannerId = DataGenerator::generateOne($doBanners, true);

        // Test dependency on one level
        $doClients = OA_Dal::staticGetDO('clients', $clientId);
        $this->assertTrue((bool) $doClients->belongsToAccount($doAgency->account_id));
        $this->assertFalse((bool) $doClients->belongsToAccount(222));

        // Test dependency on two and more levels
        $doCampaigns = OA_Dal::staticGetDO('campaigns', $campaignId);
        $this->assertTrue((bool) $doCampaigns->belongsToAccount($doClients->account_id));
        $this->assertFalse((bool) $doCampaigns->belongsToAccount(222));

        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $this->assertTrue((bool) $doBanners->belongsToAccount($doAgency->account_id));
        $this->assertFalse((bool) $doBanners->belongsToAccount(222));

        // Test that belongsToUser() will find and fetch data by itself
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->bannerid = $bannerId;
        $this->assertTrue((bool) $doBanners->belongsToAccount($doAgency->account_id));
        $this->assertFalse((bool) $doBanners->belongsToAccount(222));

        DataGenerator::cleanUp(['banners']);
    }

    public function testAddReferenceFilter(): void
    {
        // Create test data
        $agencyId1 = DataGenerator::generateOne('agency');
        $agencyId2 = DataGenerator::generateOne('agency');

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId1;
        $doClients->reportlastdate = '2007-04-03 18:39:45';
        $clientId1 = DataGenerator::generateOne($doClients);

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId2;
        $doClients->reportlastdate = '2007-04-03 18:39:45';
        $clientId2 = DataGenerator::generateOne($doClients);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $clientId1;
        $campaignId = DataGenerator::generate($doCampaigns, 2);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $clientId2;
        $campaignId = DataGenerator::generate($doCampaigns, 3);

        // Test all
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $this->assertEquals(5, $doCampaigns->find());

        // Test filter by $agencyId1
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->addReferenceFilter('agency', $agencyId1);
        $this->assertEquals(2, $doCampaigns->find());

        // Test filter by agency and client (should be the same as agency alone)
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->addReferenceFilter('agency', $agencyId1);
        $doCampaigns->addReferenceFilter('clients', $clientId1);
        $this->assertEquals(2, $doCampaigns->find());

        // Test by clientId2
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->addReferenceFilter('clients', $clientId2);
        $this->assertEquals(3, $doCampaigns->find());

        // Test that filtering by agencyId1 and clientId2 should give 0
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->addReferenceFilter('agency', $agencyId1);
        $doCampaigns->addReferenceFilter('clients', $clientId2);
        $this->assertEquals(0, $doCampaigns->find());
    }

    public function testAddListOrderBy(): void
    {
        // very quick test
        $data = [
            'name' => ['name 1', 'name 2'],
        ];

        DataGenerator::setData('agency', $data);
        DataGenerator::generate('agency', 2);

        // Test that its found data and sorted in ASCendently
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->addListOrderBy('name', 'down');
        $aAgency = $doAgency->getAll('name');
        rsort($data['name']);
        $this->assertEquals($aAgency, $data['name']);

        // Test that its found data and sorted in DESCendently
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->addListOrderBy('name', 'up');
        $aAgency = $doAgency->getAll('name');
        sort($data['name']);
        $this->assertEquals($aAgency, $data['name']);
    }

    public function testGetTableWithoutPrefix(): void
    {
        $table = 'agency';
        $doAgency = OA_Dal::factoryDO($table);
        $this->assertEquals($doAgency->getTableWithoutPrefix(), $table);

        $prefix = 'abc';
        $doAgency->_prefix = $prefix;
        $doAgency->__table = $prefix . $table;
        $this->assertEquals($doAgency->getTableWithoutPrefix(), $table);
    }

    public function testGetUniqueValuesFromColumn(): void
    {
        $data = [
            'name' => [1, 1, 2, 2, 3], // 3 unique
        ];

        DataGenerator::setData('agency', $data);
        DataGenerator::generate('agency', 5);

        // Test that it takes 3 unique variables
        $doAgency = OA_Dal::factoryDO('agency');
        $aUnique = $doAgency->getUniqueValuesFromColumn('name');
        sort($aUnique);
        $this->assertEquals([1, 2, 3], $aUnique);

        $doAgency = OA_Dal::factoryDO('agency');
        $aUnique = $doAgency->getUniqueValuesFromColumn('name', $exceptValue = 2);
        sort($aUnique);
        $this->assertEquals([1, 3], array_values($aUnique));
    }

    public function testGetUniqueNameForDuplication(): void
    {
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = $name = 'test name';
        $agencyId = DataGenerator::generateOne($doAgency);

        // Test first duplication
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);
        $uniqueName = $doAgency->getUniqueNameForDuplication('name');
        $this->assertEquals($uniqueName, $name . ' (2)');

        // Add that unique name to database
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = $uniqueName;
        $duplicateAgencyId = DataGenerator::generateOne($doAgency);

        // Test second duplication
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);
        $uniqueName = $doAgency->getUniqueNameForDuplication('name');
        $this->assertEquals($uniqueName, $name . ' (3)');

        // Test duplication from duplicate
        $doAgency = OA_Dal::staticGetDO('agency', $duplicateAgencyId);
        $nameFromDuplicate = $doAgency->getUniqueNameForDuplication('name');
        $this->assertEquals($name . ' (3)', $nameFromDuplicate);
    }

    public function testDeleteById(): void
    {
        // Create few records
        $aAgencyId = DataGenerator::generate('agency', 3);
        $agencyId = array_pop($aAgencyId);

        // Delete one
        $doAgency = OA_Dal::factoryDO('agency');
        $ret = $doAgency->deleteById($agencyId);
        $this->assertEquals(1, $ret); // one deleted

        // Test its deleted
        $doAgency = OA_Dal::factoryDO('agency');
        $aTestAgencyId = $doAgency->getAll('agencyid');
        $this->assertEquals(array_values($aTestAgencyId), array_values($aAgencyId));

        // Try to delete non-existing one
        $doAgency = OA_Dal::factoryDO('agency');
        PEAR::pushErrorHandling(null); // The operation would generate error message otherwise
        $ret = $doAgency->deleteById(null);
        PEAR::popErrorHandling();
        $this->assertFalse((bool) $ret);
    }

    /**
     * Test delete() and deleteOnCascade()
     *
     */
    public function testDelete(): void
    {
        DataGenerator::cleanUp(['audit']);
        // Create few records
        $aAgencyId = DataGenerator::generate('agency', 3);
        $agencyId = array_pop($aAgencyId);

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->reportlastdate = '2007-04-03 18:39:45';
        $aClientId1 = DataGenerator::generate($doClients, 2);

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;
        $doClients->reportlastdate = '2007-04-03 18:39:45';
        $aClientId2 = DataGenerator::generate($doClients, 2);

        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);
        // Test that onDeleteCascade is set
        $this->assertTrue((bool) $doAgency->onDeleteCascade);

        // Delete one agency
        $doAgency->delete();

        // Test that agency was deleted
        $doAgency = OA_Dal::factoryDO('agency');
        $aAgencyIdTest = $doAgency->getAll('agencyid');
        $this->assertEquals(array_values($aAgencyId), $aAgencyIdTest);
        // Test that associated clients were deleted as well
        $doClients = OA_Dal::factoryDO('clients');
        $aClientId1Test = $doClients->getAll('clientid');
        $this->assertEquals($aClientId1, $aClientId1Test); // only two should left
        DataGenerator::cleanUp(['audit']);
    }

    public function testUpdate(): void
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->acls_updated = '2007-04-03 18:39:45';
        $bannerId1 = DataGenerator::generateOne($doBanners, true);
        $doBanners1 = OA_Dal::staticGetDO('banners', $bannerId1);

        // Update
        $comments = 'comments updated';
        $doBanners = OA_Dal::staticGetDO('banners', $bannerId1);
        $doBanners->comments = $comments;
        $time = time();
        // wait 1s
        sleep(1);
        $doBanners->update();

        $doBanners2 = OA_Dal::staticGetDO('banners', $bannerId1);

        // Test that it should update time automatically
        $this->assertTrue((bool) $doBanners2->refreshUpdatedFieldIfExists);

        // Test that comment was changed
        $this->assertNotEquals($doBanners1->comments, $doBanners2->comments);

        // Test that "updated" was updated
        $this->assertTrue(strtotime($doBanners1->updated) <= strtotime($doBanners2->updated));

        // Test updates is equal or greater than our checkpoint time
        $this->assertTrue($time <= strtotime($doBanners2->updated), 'Test that timestamp was refreshed (timestamp: ' . $time . ' is lower than ' . strtotime($doBanners2->updated));

        DataGenerator::cleanUp(['banners']);
    }

    public function testInsert(): void
    {
        $time = time();
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->comments = $comments = 'test123';
        $doBanners->acls_updated = '2007-04-03 18:39:45';
        $bannerId = DataGenerator::generateOne($doBanners, true);

        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);

        // Test comment is the same
        $this->assertEquals($doBanners->comments, $comments);

        // Test updates is equal or greater than our checkpoint time
        $this->assertTrue($time <= strtotime($doBanners->updated));

        // Test slashes
        $string = "some slashes ' ' \' \\";
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->comments = $string;
        $doBanners->acls_updated = '2007-04-03 18:39:45';
        $bannerId = DataGenerator::generateOne($doBanners);

        $doBannersCheck = OA_Dal::staticGetDO('banners', $bannerId);
        $this->assertEquals($string, $doBannersCheck->comments);

        DataGenerator::cleanUp(['banners']);
    }

    public function testGetFirstPrimaryKey(): void
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $key = $doBanners->getFirstPrimaryKey();
        $this->assertEquals('bannerid', $key);
    }

    public function testConnection(): void
    {
        $dbh = OA_DB::singleton();

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->count();

        // First let's check if global object still keeps the correct reference
        global $_DB_DATAOBJECT;
        $dbh1 = &$_DB_DATAOBJECT['CONNECTIONS'][$doBanners->_database_dsn_md5];
        $this->assertSame($dbh, $dbh1);

        // Now take the connection from DataObject
        $dbh1 = &$doBanners->getDatabaseConnection();
        $this->assertEquals($dbh, $dbh1);

        // But why this one doesn't work?
        // $this->assertReference($dbh, $dbh1);
    }

    public function testPrepAuditArray(): void
    {
        $oDoOld = $this->createPartialMock(DB_DataObjectCommon::class, ['_cloneObjectFromDatabase']);
        $oDoOld->_database_dsn_md5 = 8888888;
        $oDoOld->_tableName = 'table1';
        $oDoOld->col1 = 111;
        $oDoOld->col2 = 'abc';
        $oMockDbh = new stdClass();
        $oMockDbh->database_name = 'dbtest';
        $aTable = ['col1' => 129, 'col2' => 130];
        global $_DB_DATAOBJECT;
        $_DB_DATAOBJECT['CONNECTIONS'][$oDoOld->_database_dsn_md5] = $oMockDbh;
        $_DB_DATAOBJECT['INI'][$oMockDbh->database_name][$oDoOld->_tableName] = $aTable;

        // prepare *insert* audit values
        $aResult = $oDoOld->_prepAuditArray(1, null);
        $this->assertIsArray($aResult);
        $this->assertEquals(111, $aResult['col1']);
        $this->assertEquals('abc', $aResult['col2']);

        $oDoNew = clone ($oDoOld);
        $oDoNew->col1 = 222;
        $oDoNew->col2 = 'def';

        $oDo = clone ($oDoOld);
        $oDo->method('_cloneObjectFromDatabase')->willReturn($oDoNew);
        $oDo->_tableName = 'table1';

        // prepare *update* audit values
        $aResult = $oDo->_prepAuditArray(2, $oDoOld);
        $this->assertIsArray($aResult);
        $this->assertEquals(111, $aResult['col1']['was']);
        $this->assertEquals('abc', $aResult['col2']['was']);
        $this->assertEquals(222, $aResult['col1']['is']);
        $this->assertEquals('def', $aResult['col2']['is']);

        // prepare *delete* audit values
        $oDo = clone ($oDoNew);
        $oDo->_tableName = 'table1';
        $aResult = $oDo->_prepAuditArray(3, null);
        $this->assertIsArray($aResult);
        $this->assertEquals(222, $aResult['col1']);
        $this->assertEquals('def', $aResult['col2']);
    }

    public function testAudit(): void
    {
        $GLOBALS['_MAX']['CONF']['audit']['enabled'] = true;

        $oDO = $this->createPartialMock(DB_DataObjectCommon::class, ['_prepAuditArray', '_buildAuditArray', '_auditEnabled', 'insert', '_getContext', '_getContextId', 'getOwningAccountIds']);
        $aPrep = ['col1' => 111, 'col2' => 'abc'];
        $oDO->expects($this->once())->method('_prepAuditArray')->willReturn($aPrep);
        $oDO->expects($this->once())->method('_buildAuditArray')->willReturn(null);
        $oDO->expects($this->once())->method('_auditEnabled')->willReturn(true);
        $oDO->expects($this->once())->method('_getContextId')->willReturn(2);
        $oDO->expects($this->once())->method('getOwningAccountIds')->willReturn([OA_ACCOUNT_MANAGER => 0]);

        $oDO->_tableName = $oDO->__table = 'table1';
        $oDO->col1 = 111;
        $oDO->col2 = 'abc';

        $oDO->doAudit = $this->createPartialMock(DB_DataObjectCommon::class, ['_prepAuditArray', '_buildAuditArray', '_auditEnabled', 'insert', '_getContext', '_getContextId', 'getOwningAccountIds']);
        $oDO->doAudit->expects($this->once())->method('insert')->willReturn(1);

        $oDO->audit(1, null);

        $this->assertEquals(1, $oDO->doAudit->actionid);
        $this->assertEquals($oDO->doAudit->context, $oDO->_tableName);
        $this->assertEquals(2, $oDO->doAudit->contextid);
        $this->assertEquals(unserialize($oDO->doAudit->details), $aPrep);
    }


    public function testFormatValue(): void
    {
        $dbObject = new DB_DataObjectCommon();
        $dbObject->someValue = true;

        $valueType = ['booleanVar' => ['val' => true, 'type' => 145, 'expected' => 'true'],
            'intVar1' => ['val' => 123, 'type' => 1, 'expected' => '123'],
            'intVar2' => ['val' => 234, 'type' => 129, 'expected' => '234'],
            'blobVar1' => ['val' => '<p>12345</p>', 'type' => 194, 'expected' => '&lt;p&gt;12345&lt;/p&gt;'],
            'blobVar2' => ['val' => '<p>012345</p>', 'type' => 66, 'expected' => '&lt;p&gt;012345&lt;/p&gt;']];

        foreach ($valueType as $name => $arr) {
            $dbObject->$name = $arr['val'];
            $result = $dbObject->_formatValue($name, $arr['type']);
            $this->assertNotNull($result, "Assert not null for field $name failed");
            $this->assertEquals($arr['expected'], $result, "Assert equals for field $name failed: got $result");
        }
    }


    public function testBoolToStr(): void
    {
        $this->assertEquals('true', DB_DataObjectCommon::_boolToStr('t'));
        $this->assertEquals('true', DB_DataObjectCommon::_boolToStr('1'));
        $this->assertEquals('true', DB_DataObjectCommon::_boolToStr(1));
        $this->assertEquals('true', DB_DataObjectCommon::_boolToStr(true));
        $this->assertEquals('true', DB_DataObjectCommon::_boolToStr('true'));

        $this->assertEquals('false', DB_DataObjectCommon::_boolToStr('f'));
        $this->assertEquals('false', DB_DataObjectCommon::_boolToStr('0'));
        $this->assertEquals('false', DB_DataObjectCommon::_boolToStr(0));
        $this->assertEquals('false', DB_DataObjectCommon::_boolToStr(false));
        $this->assertEquals('false', DB_DataObjectCommon::_boolToStr('false'));
    }
}
