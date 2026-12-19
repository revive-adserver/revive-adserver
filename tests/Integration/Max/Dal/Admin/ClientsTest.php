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

namespace RV\Tests\Integration\Max\Dal\Admin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use OA_Dal;
use DataGenerator;
use TestEnv;
use DataObjects_Clients;
use OA_DB;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/OA/Dll.php';
/**
 * A class for testing DAL Clients methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class ClientsTest extends DalTestCase
{
    /** @var MAX_Dal_Admin_Clients */
    public $dalClients;

    protected function setUp(): void
    {
        $this->dalClients = OA_Dal::factoryDAL('clients');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    /**
     * A method to test the getClientByKeyword() method.
     *
     * Requirements:
     * Test 1: Test with no advertisers.
     * Test 2: Test with an advertiser that does not match the search string.
     * Test 3: Test with an advertiser that does match the search string.
     * Test 4: Test with multiple advertisers, none match.
     * Test 5: Test with multiple advertisers, one matches.
     * Test 6: Test with multiple advertisers, both match.
     * Test 7: Test with multiple advertisers, both match, but limit owning agency.
     */
    public function testGetClientByKeyword(): void
    {
        // Restore the test environment - tests rely on the fact that the
        // clients generated will start with client ID 1
        TestEnv::truncateAllTables();

        // Test 1
        $rsClients = $this->dalClients->getClientByKeyword('foo');
        $rsClients->reset();
        $this->assertEquals(0, $rsClients->getRowCount());

        // Insert a single advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = 'Advertiser 1';
        $doClients->agencyid = 1;
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $aClientId = DataGenerator::generateOne($doClients);

        // Test 2
        $rsClients = $this->dalClients->getClientByKeyword('foo');
        $rsClients->reset();
        $this->assertEquals(0, $rsClients->getRowCount());

        // Test 3
        $rsClients = $this->dalClients->getClientByKeyword('Advertiser');
        $rsClients->reset();
        $this->assertEquals(1, $rsClients->getRowCount());
        $rsClients->fetch();
        $aRow = $rsClients->toArray();
        $this->assertEquals(1, $aRow['clientid']);
        $this->assertEquals('Advertiser 1', $aRow['clientname']);

        // Insert a second advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = 'Advertiser 2';
        $doClients->agencyid = 2;
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $aClientId = DataGenerator::generateOne($doClients);
        $rsClients->fetch();
        $aRow = $rsClients->toArray();

        // Test 4
        $rsClients = $this->dalClients->getClientByKeyword('foo');
        $rsClients->reset();
        $this->assertEquals(0, $rsClients->getRowCount());

        // Test 5
        $rsClients = $this->dalClients->getClientByKeyword('2');
        $rsClients->reset();
        $this->assertEquals(1, $rsClients->getRowCount());
        $rsClients->fetch();
        $aRow = $rsClients->toArray();
        $this->assertEquals(2, $aRow['clientid']);
        $this->assertEquals('Advertiser 2', $aRow['clientname']);

        // Test 6
        $rsClients = $this->dalClients->getClientByKeyword('Advertiser');
        $rsClients->reset();
        $this->assertEquals(2, $rsClients->getRowCount());
        $rsClients->fetch();
        $aRow = $rsClients->toArray();
        $this->assertEquals(1, $aRow['clientid']);
        $this->assertEquals('Advertiser 1', $aRow['clientname']);
        $rsClients->fetch();
        $aRow = $rsClients->toArray();
        $this->assertEquals(2, $aRow['clientid']);
        $this->assertEquals('Advertiser 2', $aRow['clientname']);

        // Test 7
        $rsClients = $this->dalClients->getClientByKeyword('Advertiser', 1);
        $rsClients->reset();
        $this->assertEquals(1, $rsClients->getRowCount());
        $rsClients->fetch();
        $aRow = $rsClients->toArray();
        $this->assertEquals(1, $aRow['clientid']);
        $this->assertEquals('Advertiser 1', $aRow['clientname']);

        // Test 8 - SQL injection on MySQL (CVE-2025-52664)
        $rsClients = $this->dalClients->getClientByKeyword('FUZZ\') AND EXTRACTVALUE(8429,CONCAT(0x5c,0x716a7a6a71,(SELECT (ELT(8429=8429,1))),0x7178787871))-- Nqvq', 1);
        $rsClients->reset();
        $this->assertEquals(0, $rsClients->getRowCount());

        TestEnv::truncateAllTables();
    }

    /**
     * A method to test the getAdvertiserDetails() method.
     *
     * Requirements:
     * Test 1: Test with no advertisers.
     * Test 2: Test with an advertiser that does not exist.
     * Test 3: Test with an existing advertiser.
     */
    public function testGetAdvertiserDetails(): void
    {
        // Test 1
        $aClients = $this->dalClients->getAdvertiserDetails(2);
        $this->assertNull($aClients);

        // Insert a single advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $aClientId = DataGenerator::generateOne($doClients);

        // Test 2
        $aClients = $this->dalClients->getAdvertiserDetails(2);
        $this->assertNull($aClients);

        // Insert a second advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $aClientId = DataGenerator::generateOne($doClients);

        // Test 3
        $aClients = $this->dalClients->getAdvertiserDetails(2);
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(14, count($aClients));
        $this->assertEquals(2, $aClients['clientid']);
        $this->assertTrue(array_key_exists('agencyid', $aClients));
        $this->assertTrue(array_key_exists('clientname', $aClients));
        $this->assertTrue(array_key_exists('comments', $aClients));
        $this->assertTrue(array_key_exists('contact', $aClients));
        $this->assertTrue(array_key_exists('email', $aClients));
        $this->assertTrue(array_key_exists('report', $aClients));
        $this->assertTrue(array_key_exists('reportdeactivate', $aClients));
        $this->assertTrue(array_key_exists('reportinterval', $aClients));
        $this->assertTrue(array_key_exists('reportlastdate', $aClients));
        $this->assertTrue(array_key_exists('updated', $aClients));
        $this->assertTrue(array_key_exists('advertiser_limitation', $aClients));
        $this->assertTrue(array_key_exists('type', $aClients));

        TestEnv::truncateAllTables();
    }

    /**
     * A method to test the getAllAdvertisers() method.
     *
     * Requirements:
     * Test 1: Test with no advertisers.
     * Test 2: Test with one advertiser.
     * Test 3: Test with tree advertisers (one market advertiser).
     * Test 4: Test with tree advertisers, reverse sort order.
     * Test 5: Test with tree advertisers, but limit owning agency.
     */
    public function testGetAllAdvertisers(): void
    {
        // Test 1
        $aClients = $this->dalClients->getAllAdvertisers('name', 'up');
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(0, count($aClients));

        // Insert a single advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = 'Advertiser 1';
        $doClients->agencyid = 1;
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $doClients->type = DataObjects_Clients::ADVERTISER_TYPE_DEFAULT;
        $aClientId = DataGenerator::generateOne($doClients);

        // Test 2
        $aClients = $this->dalClients->getAllAdvertisers('name', 'up');
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(1, count($aClients));
        $this->assertTrue(is_array($aClients[1]));
        $this->assertEquals(3, count($aClients[1]));
        $this->assertEquals('Advertiser 1', $aClients[1]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[1]['type']);

        // Insert a second advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = 'Advertiser 2';
        $doClients->agencyid = 2;
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $doClients->type = DataObjects_Clients::ADVERTISER_TYPE_MARKET;
        $aClientId = DataGenerator::generateOne($doClients);
        // Insert a third advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = 'Advertiser 3';
        $doClients->agencyid = 2;
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $doClients->type = DataObjects_Clients::ADVERTISER_TYPE_DEFAULT;
        $aClientId = DataGenerator::generateOne($doClients);

        // Test 3
        $aClients = $this->dalClients->getAllAdvertisers('name', 'up');
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(2, count($aClients));
        $this->assertEquals(3, count($aClients[1]));
        $this->assertEquals('Advertiser 1', $aClients[1]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[1]['type']);
        $this->assertEquals(3, count($aClients[3]));
        $this->assertEquals('Advertiser 3', $aClients[3]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[3]['type']);
        $aClients = $this->dalClients->getAllAdvertisers(
            'name',
            'up',
            null,
            [DataObjects_Clients::ADVERTISER_TYPE_MARKET],
        );
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(3, count($aClients));
        $this->assertTrue(is_array($aClients[1]));
        $this->assertEquals(3, count($aClients[1]));
        $this->assertEquals('Advertiser 1', $aClients[1]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[1]['type']);
        $this->assertTrue(is_array($aClients[2]));
        $this->assertEquals(3, count($aClients[2]));
        $this->assertEquals('Advertiser 2', $aClients[2]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_MARKET, $aClients[2]['type']);
        $this->assertEquals(3, count($aClients[3]));
        $this->assertEquals('Advertiser 3', $aClients[3]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[3]['type']);
        // Test ordering in REVERSE of the order, as popping elements off end of array!
        reset($aClients);
        $aValue = array_pop($aClients);
        $this->assertTrue(is_array($aValue));
        $this->assertEquals(3, count($aValue));
        $this->assertEquals('Advertiser 3', $aValue['clientname']);
        $aValue = array_pop($aClients);
        $this->assertTrue(is_array($aValue));
        $this->assertEquals(3, count($aValue));
        $this->assertEquals('Advertiser 1', $aValue['clientname']);
        $aValue = array_pop($aClients);
        $this->assertTrue(is_array($aValue));
        $this->assertEquals(3, count($aValue));
        $this->assertEquals('Advertiser 2', $aValue['clientname']);

        // Test 4
        $aClients = $this->dalClients->getAllAdvertisers('name', 'down');
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(2, count($aClients));
        $this->assertEquals(3, count($aClients[1]));
        $this->assertEquals('Advertiser 1', $aClients[1]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[1]['type']);
        $this->assertEquals(3, count($aClients[3]));
        $this->assertEquals('Advertiser 3', $aClients[3]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[3]['type']);
        $aClients = $this->dalClients->getAllAdvertisers(
            'name',
            'down',
            null,
            [DataObjects_Clients::ADVERTISER_TYPE_MARKET],
        );
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(3, count($aClients));
        $this->assertTrue(is_array($aClients[1]));
        $this->assertEquals(3, count($aClients[1]));
        $this->assertEquals('Advertiser 1', $aClients[1]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[1]['type']);
        $this->assertTrue(is_array($aClients[2]));
        $this->assertEquals(3, count($aClients[2]));
        $this->assertEquals('Advertiser 2', $aClients[2]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_MARKET, $aClients[2]['type']);
        $this->assertEquals(3, count($aClients[3]));
        $this->assertEquals('Advertiser 3', $aClients[3]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[3]['type']);
        // Test ordering in REVERSE of the order, as popping elements off end of array!
        reset($aClients);
        $aValue = array_pop($aClients);
        $this->assertTrue(is_array($aValue));
        $this->assertEquals(3, count($aValue));
        $this->assertEquals('Advertiser 1', $aValue['clientname']);
        $aValue = array_pop($aClients);
        $this->assertTrue(is_array($aValue));
        $this->assertEquals(3, count($aValue));
        $this->assertEquals('Advertiser 3', $aValue['clientname']);
        $aValue = array_pop($aClients);
        $this->assertTrue(is_array($aValue));
        $this->assertEquals(3, count($aValue));
        $this->assertEquals('Advertiser 2', $aValue['clientname']);

        // Test 5
        $aClients = $this->dalClients->getAllAdvertisers('name', 'up', 1);
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(1, count($aClients));
        $this->assertTrue(is_array($aClients[1]));
        $this->assertEquals(3, count($aClients[1]));
        $this->assertEquals('Advertiser 1', $aClients[1]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[1]['type']);

        TestEnv::truncateAllTables();
    }

    /**
     * A method to test the getAllAdvertisersForAgency() method.
     *
     * Requirements:
     * Test 1: Re-perform Test 5 from above.
     */
    public function testGetAllAdvertisersForAgency(): void
    {
        // Insert a single advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = 'Advertiser 1';
        $doClients->agencyid = 1;
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $doClients->type = DataObjects_Clients::ADVERTISER_TYPE_DEFAULT;
        $aClientId = DataGenerator::generateOne($doClients);

        // Test 1
        $aClients = $this->dalClients->getAllAdvertisersForAgency(1, 'name', 'up');
        $this->assertTrue(is_array($aClients));
        $this->assertEquals(1, count($aClients));
        $this->assertTrue(is_array($aClients[1]));
        $this->assertEquals(3, count($aClients[1]));
        $this->assertEquals('Advertiser 1', $aClients[1]['clientname']);
        $this->assertEquals(DataObjects_Clients::ADVERTISER_TYPE_DEFAULT, $aClients[1]['type']);

        TestEnv::truncateAllTables();
    }

    /**
     * A method to test the getActiveAdvertiserIds() method.
     */
    public function testGetActiveAdvertiserIds(): void
    {
        $this->assertEquals([], $this->dalClients->getActiveAdvertiserIds());
        $this->assertEquals([], $this->dalClients->getActiveAdvertiserIds(1));

        $aIds = $this->_generateActiveAndInactiveAdvertisers();

        $aActive = $this->dalClients->getActiveAdvertiserIds(1);
        sort($aActive);
        $this->assertSame($aActive, [$aIds['active'], $aIds['awaiting']]);

        $this->assertEquals($this->dalClients->getActiveAdvertiserIds(2), [$aIds['otherAgency']]);
        $this->assertEquals([], $this->dalClients->getActiveAdvertiserIds(3));

        $aActive = $this->dalClients->getActiveAdvertiserIds();
        sort($aActive);
        $this->assertSame($aActive, [$aIds['active'], $aIds['awaiting'], $aIds['otherAgency']]);
    }

    /**
     * Generates an advertiser with one campaign per element of $aCampaigns,
     * each element being [campaign status, [banner statuses]].
     *
     * @return int The advertiser ID
     */
    private function _generateAdvertiser($agencyId, $aCampaigns = [])
    {
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;
        $doClients->reportlastdate = '2007-04-03 19:14:59';
        $doClients->type = DataObjects_Clients::ADVERTISER_TYPE_DEFAULT;
        $clientId = (int) DataGenerator::generateOne($doClients);

        $oDbh = OA_DB::singleton();
        $tableM = $oDbh->quoteIdentifier(OA_Dal::getTablePrefix() . 'campaigns', true);

        foreach ($aCampaigns as [$campaignStatus, $aBannerStatuses]) {
            $doCampaigns = OA_Dal::factoryDO('campaigns');
            $doCampaigns->clientid = $clientId;
            $campaignId = DataGenerator::generateOne($doCampaigns);

            // Campaigns::insert() recalculates the status, set it explicitly
            $oDbh->exec("UPDATE {$tableM} SET status = " . (int) $campaignStatus . " WHERE campaignid = " . (int) $campaignId);

            foreach ($aBannerStatuses as $bannerStatus) {
                $doBanners = OA_Dal::factoryDO('banners');
                $doBanners->campaignid = $campaignId;
                $doBanners->status = $bannerStatus;
                $doBanners->acls_updated = '2007-04-03 18:39:45';
                DataGenerator::generateOne($doBanners);
            }
        }

        return $clientId;
    }

    /**
     * Generates the advertisers used by the tests of the active advertisers.
     *
     * @return int[] The advertiser IDs keyed by a short description
     */
    private function _generateActiveAndInactiveAdvertisers()
    {
        return [
            'active' => $this->_generateAdvertiser(1, [[OA_ENTITY_STATUS_RUNNING, [OA_ENTITY_STATUS_RUNNING]]]),
            'pausedBanner' => $this->_generateAdvertiser(1, [[OA_ENTITY_STATUS_RUNNING, [OA_ENTITY_STATUS_PAUSED]]]),
            'pausedCampaign' => $this->_generateAdvertiser(1, [[OA_ENTITY_STATUS_PAUSED, [OA_ENTITY_STATUS_RUNNING]]]),
            'awaiting' => $this->_generateAdvertiser(1, [
                [OA_ENTITY_STATUS_EXPIRED, [OA_ENTITY_STATUS_RUNNING]],
                [OA_ENTITY_STATUS_AWAITING, [OA_ENTITY_STATUS_PAUSED, OA_ENTITY_STATUS_AWAITING]],
            ]),
            'noCampaigns' => $this->_generateAdvertiser(1),
            'otherAgency' => $this->_generateAdvertiser(2, [[OA_ENTITY_STATUS_RUNNING, [OA_ENTITY_STATUS_RUNNING]]]),
        ];
    }
}
