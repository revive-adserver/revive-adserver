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

require_once MAX_PATH . '/lib/OA/Dll/Publisher.php';
require_once MAX_PATH . '/lib/OA/Dll/PublisherInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Zone.php';
require_once MAX_PATH . '/lib/OA/Dll/ZoneInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/tests/util/DllUnitTestCase.php';
require_once MAX_PATH . '/lib/max/Dal/DataObjects/Campaigns.php';

Language_Loader::load();

/**
 * A class for testing DLL Zone methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */


class OA_Dll_ZoneTest extends DllUnitTestCase
{
    /**
     * @var int
     */
    public $agencyId;

    /**
     * Errors
     *
     */
    public $unknownIdError = 'Unknown zoneId Error';
    public $chainError = 'Cannot chain a zone to itself';

    public function __construct()
    {
        parent::__construct();
        Mock::generatePartial(
            'OA_Dll_Publisher',
            'PartialMockOA_Dll_Publisher_ZoneTest',
            ['checkPermissions', 'getDefaultAgencyId'],
        );
        Mock::generatePartial(
            'OA_Dll_Zone',
            'PartialMockOA_Dll_Zone',
            ['checkPermissions'],
        );
    }

    public function testValidateZoneTypeError()
    {
        $zone = new OA_Dll_Zone();
        $zone->clearErrors();
        foreach ([0, 1, 2, 3, 4, null] as $type) {
            $this->assertTrue($zone->_validateZoneType($type));
            $this->assertEqual($zone->getLastError(), '');
        }
        $this->assertFalse($zone->_validateZoneType(99));
        $this->assertEqual($zone->getLastError(), 'Zone type is wrong!');
    }

    public function setUp()
    {
        $this->agencyId = DataGenerator::generateOne('agency');
    }

    public function tearDown()
    {
        DataGenerator::cleanUp();
    }

    /**
     * A method to test Add, Modify and Delete.
     */
    public function testAddModifyDelete()
    {
        $dllPublisherPartialMock = new PartialMockOA_Dll_Publisher_ZoneTest($this);
        $dllZonePartialMock = new PartialMockOA_Dll_Zone($this);

        $dllPublisherPartialMock->setReturnValue('getDefaultAgencyId', $this->agencyId);
        $dllPublisherPartialMock->setReturnValue('checkPermissions', true);

        $dllZonePartialMock->setReturnValue('checkPermissions', true);
        $dllZonePartialMock->expectCallCount('checkPermissions', 14);

        $oZoneInfo = new OA_DLL_ZoneInfo();
        $oPublisherInfo = new OA_DLL_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);

        $oZoneInfo->zoneName = 'test zone';
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        // Add
        $this->assertTrue(
            $dllZonePartialMock->modify($oZoneInfo),
            $dllZonePartialMock->getLastError(),
        );

        // Modify
        $oZoneInfo->zoneName = 'modified zone';

        $this->assertTrue(
            $dllZonePartialMock->modify($oZoneInfo),
            $dllZonePartialMock->getLastError(),
        );

        // Chain zone to itself
        $oZoneInfo->chainedZoneId = $oZoneInfo->zoneId;
        $this->assertTrue(
            (!$dllZonePartialMock->modify($oZoneInfo) &&
                $dllZonePartialMock->getLastError() == $this->chainError),
            $this->_getMethodShouldReturnError($this->chainError),
        );

        // Chain zone to non existing zone
        $oZoneInfo->chainedZoneId = 100000;
        $this->assertTrue(
            (!$dllZonePartialMock->modify($oZoneInfo) &&
                $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete
        $this->assertTrue(
            $dllZonePartialMock->delete($oZoneInfo->zoneId),
            $dllZonePartialMock->getLastError(),
        );

        // Modify not existing id
        $this->assertTrue(
            (!$dllZonePartialMock->modify($oZoneInfo) &&
                $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllZonePartialMock->delete($oZoneInfo->zoneId) &&
                $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        $dllZonePartialMock->tally();
    }

    public function testGetLinkedZonesByBannerId()
    {
        $bannerId = DataGenerator::generateOne('banners', true);
        $otherBannerId = DataGenerator::generateOne('banners', true);
        $zoneId = DataGenerator::generateOne('zones', true);
        $otherZoneId = DataGenerator::generateOne('zones', true);

        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $bannerId;
        $doAdZone->zone_id = $zoneId;
        DataGenerator::generateOne($doAdZone);

        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $otherBannerId;
        $doAdZone->zone_id = $otherZoneId;
        DataGenerator::generateOne($doAdZone);

        $dllZone = new PartialMockOA_Dll_Zone($this);
        $dllZone->setReturnValue('checkPermissions', true);
        $dllZone->expectCallCount('checkPermissions', 1);

        $aZoneList = null;
        $this->assertTrue($dllZone->getLinkedZonesByBannerId($bannerId, $aZoneList));
        $this->assertEqual(count($aZoneList), 1);
        $this->assertEqual($aZoneList[0]->zoneId, $zoneId);
        $this->assertNotEqual($aZoneList[0]->zoneId, $otherZoneId);

        $aZoneList = null;
        $invalidIdDllZone = new OA_Dll_Zone();
        $this->assertFalse($invalidIdDllZone->getLinkedZonesByBannerId(-1, $aZoneList));
        $this->assertEqual($aZoneList, []);
        $this->assertEqual($invalidIdDllZone->getLastError(), 'Unknown bannerId Error');
        $dllZone->tally();
    }

    /**
     * A method to test Modify, moving the zone to a new publisher.
     */
    public function testAddModifyNoPublisherPermissions()
    {
        $dllPublisherPartialMock = new PartialMockOA_Dll_Publisher_ZoneTest($this);
        $dllZonePartialMock = new PartialMockOA_Dll_Zone($this);

        $dllPublisherPartialMock->setReturnValue('getDefaultAgencyId', $this->agencyId);
        $dllPublisherPartialMock->setReturnValue('checkPermissions', true);

        $dllZonePartialMock->expectCallCount('checkPermissions', 6);

        for ($i = 0; $i < 6; $i++) {
            // Fail the first and last check
            $dllZonePartialMock->setReturnValueAt($i, 'checkPermissions', !in_array($i, [0, 5]));
        }

        $oZoneInfo = new OA_DLL_ZoneInfo();
        $oPublisherInfo = new OA_DLL_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);

        $oZoneInfo->zoneName = 'test zone';
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        // Add, failing
        $this->assertFalse($dllZonePartialMock->modify($oZoneInfo));

        // Add, success
        $this->assertTrue(
            $dllZonePartialMock->modify($oZoneInfo),
            $dllZonePartialMock->getLastError(),
        );

        $oPublisherInfo = new OA_DLL_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher 2";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);

        // Move zone
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        $this->assertTrue(
            $dllZonePartialMock->modify($oZoneInfo),
            $dllZonePartialMock->getLastError(),
        );

        $oPublisherInfo = new OA_DLL_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher 3";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);

        // Move zone w/ failing permissions check
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        $this->assertFalse($dllZonePartialMock->modify($oZoneInfo));

        $dllZonePartialMock->tally();
    }

    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList()
    {
        $dllPublisherPartialMock = new PartialMockOA_Dll_Publisher_ZoneTest($this);
        $dllZonePartialMock = new PartialMockOA_Dll_Zone($this);

        $dllPublisherPartialMock->setReturnValue('getDefaultAgencyId', $this->agencyId);
        $dllPublisherPartialMock->setReturnValue('checkPermissions', true);

        $dllZonePartialMock->setReturnValue('checkPermissions', true);
        $dllZonePartialMock->expectCallCount('checkPermissions', 7);

        $oPublisherInfo = new OA_DLL_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher";
        $oPublisherInfo->agencyId = $this->agencyId;
        $dllPublisherPartialMock->modify($oPublisherInfo);

        $oZoneInfo1 = new OA_Dll_ZoneInfo();
        $oZoneInfo1->publisherId = $oPublisherInfo->publisherId;
        $oZoneInfo1->zoneName = 'test name 1';
        $oZoneInfo1->type = 2;
        $oZoneInfo1->width = 4;
        $oZoneInfo1->height = 5;

        $oZoneInfo2 = new OA_Dll_ZoneInfo();
        $oZoneInfo2->publisherId = $oPublisherInfo->publisherId;
        $oZoneInfo2->zoneName = 'test name 2';

        // Add zone 1
        $this->assertTrue(
            $dllZonePartialMock->modify($oZoneInfo1),
            $dllZonePartialMock->getLastError(),
        );

        // Chain zone 2 to 1
        $oZoneInfo2->chainedZoneId = $oZoneInfo1->zoneId;

        // Add zone 2
        $this->assertTrue(
            $dllZonePartialMock->modify($oZoneInfo2),
            $dllZonePartialMock->getLastError(),
        );

        $oZoneInfo1Get = null;
        $oZoneInfo2Get = null;

        // Get
        $this->assertTrue(
            $dllZonePartialMock->getZone(
                $oZoneInfo1->zoneId,
                $oZoneInfo1Get,
            ),
            $dllZonePartialMock->getLastError(),
        );
        $this->assertTrue(
            $dllZonePartialMock->getZone(
                $oZoneInfo2->zoneId,
                $oZoneInfo2Get,
            ),
            $dllZonePartialMock->getLastError(),
        );

        // Check field value
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'zoneName');
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'publisherId');
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'type');
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'width');
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'height');
        $this->assertFieldEqual($oZoneInfo2, $oZoneInfo2Get, 'zoneName');
        $this->assertFieldEqual($oZoneInfo2, $oZoneInfo2Get, 'chainedZoneId');

        // Get List
        $aZoneList = [];
        $this->assertTrue(
            $dllZonePartialMock->getZoneListByPublisherId(
                $oPublisherInfo->publisherId,
                $aZoneList,
            ),
            $dllZonePartialMock->getLastError(),
        );
        $this->assertEqual(
            count($aZoneList) == 2,
            '2 records should be returned',
        );
        $oZoneInfo1Get = $aZoneList[0];
        $oZoneInfo2Get = $aZoneList[1];
        if ($oZoneInfo1->zoneId == $oZoneInfo2Get->zoneId) {
            $oZoneInfo1Get = $aZoneList[1];
            $oZoneInfo2Get = $aZoneList[0];
        }
        // Check field value from list
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'zoneName');
        $this->assertFieldEqual($oZoneInfo2, $oZoneInfo2Get, 'zoneName');


        // Delete
        $this->assertTrue(
            $dllZonePartialMock->delete($oZoneInfo1->zoneId),
            $dllZonePartialMock->getLastError(),
        );

        // Get not existing id
        $this->assertTrue(
            (!$dllZonePartialMock->getZone(
                $oZoneInfo1->zoneId,
                $oZoneInfo1Get,
            ) &&
                          $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        $dllZonePartialMock->tally();
    }

    /**
     * Method to run all tests for zone statistics
     *
     * @access private
     *
     * @param string $methodName  Method name in Dll
     */
    public function _testStatistics($methodName)
    {
        $dllPublisherPartialMock = new PartialMockOA_Dll_Publisher_ZoneTest($this);
        $dllZonePartialMock = new PartialMockOA_Dll_Zone($this);

        $dllPublisherPartialMock->setReturnValue('getDefaultAgencyId', $this->agencyId);
        $dllPublisherPartialMock->setReturnValue('checkPermissions', true);

        $dllZonePartialMock->setReturnValue('checkPermissions', true);
        $dllZonePartialMock->expectCallCount('checkPermissions', 5);

        $oZoneInfo = new OA_DLL_ZoneInfo();
        $oPublisherInfo = new OA_DLL_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        // Add
        $this->assertTrue(
            $dllZonePartialMock->modify($oZoneInfo),
            $dllZonePartialMock->getLastError(),
        );

        // Get no data
        $rsZoneStatistics = null;
        $this->assertTrue(
            $dllZonePartialMock->$methodName(
                $oZoneInfo->zoneId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsZoneStatistics,
            ),
            $dllZonePartialMock->getLastError(),
        );

        $this->assertTrue(isset($rsZoneStatistics));
        if (is_array($rsZoneStatistics)) {
            $this->assertEqual(count($rsZoneStatistics), 0, 'No records should be returned');
        } else {
            $this->assertEqual($rsZoneStatistics->getRowCount(), 0, 'No records should be returned');
        }

        // Test for wrong date order
        $rsZoneStatistics = null;
        $this->assertTrue(
            (!$dllZonePartialMock->$methodName(
                $oZoneInfo->zoneId,
                new Date('2007-09-19'),
                new Date('2001-12-01'),
                false,
                $rsZoneStatistics,
            ) &&
            $dllZonePartialMock->getLastError() == $this->wrongDateError),
            $this->_getMethodShouldReturnError($this->wrongDateError),
        );

        // Delete
        $this->assertTrue(
            $dllZonePartialMock->delete($oZoneInfo->zoneId),
            $dllZonePartialMock->getLastError(),
        );

        // Test statistics for not existing id
        $rsZoneStatistics = null;
        $this->assertTrue(
            (!$dllZonePartialMock->$methodName(
                $oZoneInfo->zoneId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsZoneStatistics,
            ) &&
            $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        $dllZonePartialMock->tally();
    }

    /**
     * A method to test getZoneDailyStatistics.
     */
    public function testDailyStatistics()
    {
        $this->_testStatistics('getZoneDailyStatistics');
    }

    /**
     * A method to test getZoneHourlyStatistics.
     */
    public function testHourlyStatistics()
    {
        $this->_testStatistics('getZoneHourlyStatistics');
    }

    /**
     * A method to test getZoneAdvertiserStatistics.
     */
    public function testAdvertiserStatistics()
    {
        $this->_testStatistics('getZoneAdvertiserStatistics');
    }

    /**
     * A method to test getZoneCampaignStatistics.
     */
    public function testCampaignStatistics()
    {
        $this->_testStatistics('getZoneCampaignStatistics');
    }

    /**
     * A method to test getZoneBannerStatistics.
     */
    public function testBannerStatistics()
    {
        $this->_testStatistics('getZoneBannerStatistics');
    }

    public function testLinkUnlinkBanner()
    {
        $dllZonePartialMock = new PartialMockOA_Dll_Zone($this);

        $dllZonePartialMock->setReturnValue('checkPermissions', true);
        $dllZonePartialMock->expectCallCount('checkPermissions', 5);

        // Non existent zone
        $this->assertFalse($dllZonePartialMock->linkBanner(1, 1));

        $doZones = OA_Dal::factoryDO('zones');
        $doZones->width = '468';
        $doZones->height = '60';
        $zoneId = DataGenerator::generateOne($doZones);

        // Non existent banner
        $this->assertFalse($dllZonePartialMock->linkBanner($zoneId, 1));

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->width = '468';
        $doBanners->height = '60';
        $bannerId = DataGenerator::generateOne($doBanners);

        // Matching banner
        $this->assertTrue($dllZonePartialMock->linkBanner($zoneId, $bannerId));

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->width = '234';
        $doBanners->height = '60';
        $bannerId2 = DataGenerator::generateOne($doBanners);

        // Non matching banner
        $this->assertFalse($dllZonePartialMock->linkBanner($zoneId, $bannerId2));

        // Matching banner
        $this->assertTrue($dllZonePartialMock->unlinkBanner($zoneId, $bannerId));

        // Non matching banner
        $this->assertFalse($dllZonePartialMock->unlinkBanner($zoneId, $bannerId2));
    }

    public function testLinkUnlinkCampaign()
    {
        $dllZonePartialMock = new PartialMockOA_Dll_Zone($this);

        $dllZonePartialMock->setReturnValue('checkPermissions', true);
        $dllZonePartialMock->expectCallCount('checkPermissions', 3);

        // Non existent zone
        $this->assertFalse($dllZonePartialMock->linkCampaign(1, 1));

        [$zoneId] = $this->_createZone($this->agencyId);

        // Non existent campaign
        $this->assertFalse($dllZonePartialMock->linkCampaign($zoneId, 1));

        $campaignId = $this->_createCampaignWithBanner($this->agencyId);

        $this->assertTrue($dllZonePartialMock->linkCampaign($zoneId, $campaignId));

        $this->assertTrue($dllZonePartialMock->unlinkCampaign($zoneId, $campaignId));
    }

    public function testLinkCampaignAsWebsiteUser()
    {
        [$zoneId, $accountId] = $this->_createZone($this->agencyId);
        $campaignId = $this->_createCampaignWithBanner($this->agencyId);
        $otherCampaignId = $this->_createCampaignWithBanner(DataGenerator::generateOne('agency'));

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'website-user';
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);
        OA_Permission::setAccountAccess($accountId, $userId);
        OA_Permission::storeUserAccountsPermissions([OA_PERM_ZONE_LINK], $accountId, $userId);

        $oUser = new OA_Permission_User(OA_Dal::staticGetDO('users', $userId));
        // Without an admin account in the test database, any linked user would be seen as admin
        $oUser->aUser['is_admin'] = false;
        $oUser->loadAccountData($accountId);
        $previousUser = $GLOBALS['session']['user'] ?? null;
        $GLOBALS['session']['user'] = $oUser;

        $dllZone = new OA_Dll_Zone();

        // Campaign of the same agency
        $this->assertTrue($dllZone->linkCampaign($zoneId, $campaignId));
        $this->assertEqual(count(Admin_DA::getPlacementZones(['zone_id' => $zoneId])), 1);
        $this->assertEqual(count(Admin_DA::getAdZones(['zone_id' => $zoneId])), 1);

        // Campaign of another agency
        $this->assertFalse($dllZone->linkCampaign($zoneId, $otherCampaignId));
        $this->assertEqual($dllZone->getLastError(), 'Access forbidden');
        $this->assertEqual(count(Admin_DA::getPlacementZones(['zone_id' => $zoneId])), 1);

        $GLOBALS['session']['user'] = $previousUser;
    }

    /**
     * @return array The zone ID and the account ID of its website
     */
    private function _createZone($agencyId)
    {
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = $agencyId;
        $affiliateId = DataGenerator::generateOne($doAffiliates);

        $doZones = OA_Dal::factoryDO('zones');
        $doZones->affiliateid = $affiliateId;
        $doZones->width = '468';
        $doZones->height = '60';

        return [DataGenerator::generateOne($doZones), OA_Dal::staticGetDO('affiliates', $affiliateId)->account_id];
    }

    private function _createCampaignWithBanner($agencyId)
    {
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = DataGenerator::generateOne($doClients);
        $campaignId = DataGenerator::generateOne($doCampaigns);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->width = '468';
        $doBanners->height = '60';
        DataGenerator::generateOne($doBanners);

        return $campaignId;
    }

    public function testGenerateTags()
    {
        TestEnv::installPluginPackage('openXInvocationTags');
        $dllZonePartialMock = new PartialMockOA_Dll_Zone($this);

        $dllZonePartialMock->setReturnValue('checkPermissions', true);
        $dllZonePartialMock->expectCallCount('checkPermissions', 4);

        // Non existent zone
        $this->assertFalse($dllZonePartialMock->generateTags(1, 'foo'));

        $doZones = OA_Dal::factoryDO('zones');
        $doZones->width = '468';
        $doZones->height = '60';
        $zoneId = DataGenerator::generateOne($doZones);

        // Non existent code type
        $this->assertFalse($dllZonePartialMock->generateTags($zoneId, 'foo'));

        // Not allowed code type
        $isAllowedAdjsTags = $GLOBALS['_MAX']['CONF']['oxInvocationTags']['isAllowedAdjs'];
        $GLOBALS['_MAX']['CONF']['oxInvocationTags']['isAllowedAdjs'] = false;
        $this->assertFalse($dllZonePartialMock->generateTags($zoneId, 'adjs'));

        // Allowed code type
        $GLOBALS['_MAX']['CONF']['oxInvocationTags']['isAllowedAdjs'] = true;
        $tag1 = $dllZonePartialMock->generateTags($zoneId, 'adjs');
        $tag2 = $dllZonePartialMock->generateTags($zoneId, 'adjs', ['source' => 'x']);

        $this->assertTrue($tag1);
        $this->assertTrue($tag2);
        $this->assertNotEqual($tag1, $tag2);
        $GLOBALS['_MAX']['CONF']['oxInvocationTags']['isAllowedAdjs'] = $isAllowedAdjsTags;
        TestEnv::uninstallPluginPackage('openXInvocationTags');
    }

    public function testGetAllowedTags()
    {
        TestEnv::installPluginPackage('openXInvocationTags');
        $dllZone = new OA_Dll_Zone();
        $aZoneAllowedTags = $dllZone->getAllowedTags();
        // Test if only and all allowed tags are returned
        $count = 0;
        $invocationTags = &OX_Component::getComponents('invocationTags');
        foreach ($invocationTags as $pluginKey => $invocationTag) {
            if ($invocationTag->isAllowed(null, null)) {
                $count++;
                $this->assertTrue(in_array($pluginKey, $aZoneAllowedTags));
            } else {
                $this->assertFalse(in_array($pluginKey, $aZoneAllowedTags));
            }
        }
        $this->assertEqual($count, count($aZoneAllowedTags));
        // tests if spc is disallowed anyway
        $GLOBALS['_MAX']['CONF']['spc']['allowed'] = true;
        $aZoneAllowedTags = $dllZone->getAllowedTags();
        $this->assertFalse(in_array('spc', $aZoneAllowedTags));
        unset($GLOBALS['_MAX']['CONF']['spc']['allowed']);
        TestEnv::uninstallPluginPackage('openXInvocationTags');
    }

    /**
     * Trafficker users need the zone delete permission to delete a zone.
     */
    public function testDeleteTraffickerPermissions()
    {
        $zoneId = DataGenerator::generateOne('zones', true);
        $doAffiliates = OA_Dal::staticGetDO('affiliates', DataGenerator::getReferenceId('affiliates'));

        $dllZone = new OA_Dll_Zone();

        try {
            $userId = $this->_loginAs($doAffiliates->account_id, [
                OA_PERM_ZONE_DELETE => 0,
            ]);

            // Denied
            $this->assertFalse($dllZone->delete($zoneId));
            $this->assertTrue((bool) OA_Dal::staticGetDO('zones', $zoneId));

            // Allowed
            $this->_setPermission($doAffiliates->account_id, $userId, OA_PERM_ZONE_DELETE, 1);
            $this->assertTrue($dllZone->delete($zoneId), $dllZone->getLastError());
            $this->assertFalse(OA_Dal::staticGetDO('zones', $zoneId));
        } finally {
            unset($GLOBALS['session']['user']);
        }
    }

    private function _loginAs($accountId, array $aPermissions)
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'dll-test-' . $accountId;
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);

        $doAccountUserAssoc = OA_Dal::factoryDO('account_user_assoc');
        $doAccountUserAssoc->account_id = $accountId;
        $doAccountUserAssoc->user_id = $userId;
        $doAccountUserAssoc->insert();

        foreach ($aPermissions as $permissionId => $isAllowed) {
            $this->_setPermission($accountId, $userId, $permissionId, $isAllowed);
        }

        $oUser = new OA_Permission_User(OA_Dal::staticGetDO('users', $userId));
        // Without an admin account in the test database, any linked user would be seen as admin
        $oUser->aUser['is_admin'] = false;
        $GLOBALS['session']['user'] = $oUser;

        return $userId;
    }

    private function _setPermission($accountId, $userId, $permissionId, $isAllowed)
    {
        $doAupa = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAupa->account_id = $accountId;
        $doAupa->user_id = $userId;
        $doAupa->permission_id = $permissionId;
        $doAupa->delete();

        $doAupa = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAupa->account_id = $accountId;
        $doAupa->user_id = $userId;
        $doAupa->permission_id = $permissionId;
        $doAupa->is_allowed = $isAllowed;
        $doAupa->insert();
    }
}
