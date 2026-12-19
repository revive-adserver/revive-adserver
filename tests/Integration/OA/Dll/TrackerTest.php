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

namespace RV\Tests\Integration\OA\Dll;

use PHPUnit\Framework\Attributes\Group;
use DataGenerator;
use OA_Dll_Advertiser;
use OA_Dll_Tracker;
use OA_Dll_AdvertiserInfo;
use OA_Dll_TrackerInfo;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dll/Advertiser.php';
require_once MAX_PATH . '/lib/OA/Dll/AdvertiserInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Tracker.php';
require_once MAX_PATH . '/lib/OA/Dll/TrackerInfo.php';
/**
 * A class for testing DLL Tracker methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class TrackerTest extends DllTestCase
{
    /**
     * @var int
     */
    public $agencyId;

    protected function setUp(): void
    {
        $this->agencyId = DataGenerator::generateOne('agency');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    /**
     * A method to test Add, Modify and Delete.
     */
    public function testAddModifyDelete(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllTrackerPartialMock = $this->createPartialMock(OA_Dll_Tracker::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(3))->method('checkPermissions')->willReturn(true);

        $dllTrackerPartialMock->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $dllAdvertiserPartialMock->modify($oAdvertiserInfo);

        $oTrackerInfo = new OA_Dll_TrackerInfo();
        $oTrackerInfo->clientId = $oAdvertiserInfo->advertiserId;
        $oTrackerInfo->trackerName = 'Test tracker name';

        // Add
        $this->assertTrue(
            (bool) $dllTrackerPartialMock->modify($oTrackerInfo),
            (string) $dllTrackerPartialMock->getLastError(),
        );

        // Modify (don't change the variableMethod)
        $oTrackerInfo->variableMethod = null;
        $this->assertTrue(
            (bool) $dllTrackerPartialMock->modify($oTrackerInfo),
            (string) $dllTrackerPartialMock->getLastError(),
        );

        // Modify (change variableMethod)
        $oTrackerInfo->variableMethod = 'dom';
        $this->assertTrue(
            (bool) $dllTrackerPartialMock->modify($oTrackerInfo),
            (string) $dllTrackerPartialMock->getLastError(),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllTrackerPartialMock->delete($oTrackerInfo->trackerId),
            (string) $dllTrackerPartialMock->getLastError(),
        );

        // Modify not existing id
        $this->assertTrue(
            (!$dllTrackerPartialMock->modify($oTrackerInfo) &&
                          $dllTrackerPartialMock->getLastError() == OA_Dll_Tracker::ERROR_UNKNOWN_TRACKER_ID),
            $this->_getMethodShouldReturnError(OA_Dll_Tracker::ERROR_UNKNOWN_TRACKER_ID),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllTrackerPartialMock->delete($oTrackerInfo->trackerId) &&
                           $dllTrackerPartialMock->getLastError() == OA_Dll_Tracker::ERROR_UNKNOWN_TRACKER_ID),
            $this->_getMethodShouldReturnError(OA_Dll_Tracker::ERROR_UNKNOWN_TRACKER_ID),
        );
    }

    /**
     * A method to test Modify, moving the tracker to a new advertiser.
     */
    public function testAddModifyNoAdvertiserPermissions(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllTrackerPartialMock = $this->createPartialMock(OA_Dll_Tracker::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->method('checkPermissions')->willReturn(true);

        // Fail the first and last check
        $dllTrackerPartialMock->method('checkPermissions')->willReturnOnConsecutiveCalls(false, true, true, true, true, false);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'Advertiser 1';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        $oTrackerInfo = new OA_Dll_TrackerInfo();
        $oTrackerInfo->clientId = $oAdvertiserInfo->advertiserId;
        $oTrackerInfo->trackerName = 'Test tracker name';

        // Add, failing
        $this->assertFalse((bool) $dllTrackerPartialMock->modify($oTrackerInfo));

        // Add, success
        $this->assertTrue(
            (bool) $dllTrackerPartialMock->modify($oTrackerInfo),
            (string) $dllTrackerPartialMock->getLastError(),
        );

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'Advertiser 2';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $dllAdvertiserPartialMock->modify($oAdvertiserInfo);

        // Move tracker
        $oTrackerInfo->clientId = $oAdvertiserInfo->advertiserId;

        $this->assertTrue(
            (bool) $dllTrackerPartialMock->modify($oTrackerInfo),
            (string) $dllTrackerPartialMock->getLastError(),
        );

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'Advertiser 3';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $dllAdvertiserPartialMock->modify($oAdvertiserInfo);

        // Move tracker w/ failing permissions check
        $oTrackerInfo->clientId = $oAdvertiserInfo->advertiserId;

        $this->assertFalse((bool) $dllTrackerPartialMock->modify($oTrackerInfo));
    }

    public function testLinkTrackerToCampaign(): void
    {
        $dllTrackerPartialMock = $this->createPartialMock(OA_Dll_Tracker::class, ['checkPermissions']);
        $dllTrackerPartialMock->method('checkPermissions')->willReturn(true);

        // Non existent tracker
        $this->assertFalse((bool) $dllTrackerPartialMock->linkTrackerToCampaign(9999, 9999));

        $doTrackers = OA_Dal::factoryDO('trackers');
        $doTrackers->clientid = 3;
        $trackerId = DataGenerator::generateOne($doTrackers);

        // Non existent campaign
        $this->assertFalse((bool) $dllTrackerPartialMock->linkTrackerToCampaign($trackerId, 9999));

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = 3;
        $campaignId = DataGenerator::generateOne($doCampaigns, true);

        $this->assertTrue((bool) $dllTrackerPartialMock->linkTrackerToCampaign($trackerId, $campaignId));

        // Link to campaign for a different advertiser
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = 5;
        $campaignId = DataGenerator::generateOne($doCampaigns, true);

        $this->assertFalse((bool) $dllTrackerPartialMock->linkTrackerToCampaign($trackerId, $campaignId));
        $this->assertTrue(
            !$dllTrackerPartialMock->linkTrackerToCampaign($trackerId, $campaignId) &&
            $dllTrackerPartialMock->getLastError() == OA_Dll_Tracker::ERROR_CAMPAIGN_ADVERTISER_MISMATCH,
            $this->_getMethodShouldReturnError(OA_Dll_Tracker::ERROR_CAMPAIGN_ADVERTISER_MISMATCH),
        );
    }

    public function testGet(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllTrackerPartialMock = $this->createPartialMock(OA_Dll_Tracker::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->method('checkPermissions')->willReturn(true);

        $dllTrackerPartialMock->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        // Add
        $oTrackerInfo = new OA_Dll_TrackerInfo();
        $oTrackerInfo->clientId = $oAdvertiserInfo->advertiserId;
        $oTrackerInfo->trackerName = 'test name 1';

        $this->assertTrue(
            (bool) $dllTrackerPartialMock->modify($oTrackerInfo),
            (string) $dllTrackerPartialMock->getLastError(),
        );

        $oTrackerInfoGet = null;

        // Get
        $this->assertTrue((bool) $dllTrackerPartialMock->getTracker(
            $oTrackerInfo->trackerId,
            $oTrackerInfoGet,
        ), (string) $dllTrackerPartialMock->getLastError());

        // Check field value
        $this->assertFieldEqual($oTrackerInfo, $oTrackerInfoGet, 'trackerName');
        $this->assertFieldEqual($oTrackerInfo, $oTrackerInfoGet, 'clientId');
    }
}
