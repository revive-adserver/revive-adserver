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
use OA_Dll_Tracker;
use OA_Dll_Variable;
use OA_Dll_TrackerInfo;
use OA_Dll_VariableInfo;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dll/Variable.php';
require_once MAX_PATH . '/lib/OA/Dll/VariableInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Tracker.php';
require_once MAX_PATH . '/lib/OA/Dll/TrackerInfo.php';
/**
 * A class for testing DLL Variable methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class VariableTest extends DllTestCase
{
    private $clientId;

    protected function setUp(): void
    {
        $this->clientId = DataGenerator::generateOne('clients', true);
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
        $dllTrackerPartialMock = $this->createPartialMock(OA_Dll_Tracker::class, ['checkPermissions']);
        $dllVariablePartialMock = $this->createPartialMock(OA_Dll_Variable::class, ['checkPermissions']);

        $dllTrackerPartialMock->method('checkPermissions')->willReturn(true);

        $dllVariablePartialMock->method('checkPermissions')->willReturn(true);

        $oTrackerInfo = new OA_Dll_TrackerInfo();
        $oTrackerInfo->trackerName = 'test tracker name';
        $oTrackerInfo->clientId = $this->clientId;
        $dllTrackerPartialMock->modify($oTrackerInfo);

        $oVariableInfo = new OA_Dll_VariableInfo();
        $oVariableInfo->trackerId = $oTrackerInfo->trackerId;
        $oVariableInfo->variableName = 'Test variable name';

        // Add
        $this->assertTrue(
            (bool) $dllVariablePartialMock->modify($oVariableInfo),
            (string) $dllVariablePartialMock->getLastError(),
        );

        // Modify
        $this->assertTrue(
            (bool) $dllVariablePartialMock->modify($oVariableInfo),
            (string) $dllVariablePartialMock->getLastError(),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllVariablePartialMock->delete($oVariableInfo->variableId),
            (string) $dllVariablePartialMock->getLastError(),
        );

        // Modify not existing id
        $this->assertTrue(
            (!$dllVariablePartialMock->modify($oVariableInfo) &&
            $dllVariablePartialMock->getLastError() == OA_Dll_Variable::ERROR_UNKNOWN_ID),
            $this->_getMethodShouldReturnError(OA_Dll_Variable::ERROR_UNKNOWN_ID),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllVariablePartialMock->delete($oVariableInfo->variableId) &&
            $dllVariablePartialMock->getLastError() == OA_Dll_Variable::ERROR_UNKNOWN_ID),
            $this->_getMethodShouldReturnError(OA_Dll_Variable::ERROR_UNKNOWN_ID),
        );
    }

    public function testGet(): void
    {
        $dllTrackerPartialMock = $this->createPartialMock(OA_Dll_Tracker::class, ['checkPermissions']);
        $dllVariablePartialMock = $this->createPartialMock(OA_Dll_Variable::class, ['checkPermissions']);

        $dllTrackerPartialMock->method('checkPermissions')->willReturn(true);
        $dllVariablePartialMock->method('checkPermissions')->willReturn(true);

        $oTrackerInfo = new OA_Dll_TrackerInfo();
        $oTrackerInfo->trackerName = 'test tracker name';
        $oTrackerInfo->clientId = $this->clientId;

        $this->assertTrue(
            (bool) $dllTrackerPartialMock->modify($oTrackerInfo),
            (string) $dllTrackerPartialMock->getLastError(),
        );

        // Add
        $oVariableInfo = new OA_Dll_VariableInfo();
        $oVariableInfo->trackerId = $oTrackerInfo->trackerId;
        $oVariableInfo->variableName = 'test name 1';

        $this->assertTrue(
            (bool) $dllVariablePartialMock->modify($oVariableInfo),
            (string) $dllVariablePartialMock->getLastError(),
        );

        $oVariableInfoGet = null;

        // Get
        $this->assertTrue((bool) $dllVariablePartialMock->getVariable(
            $oVariableInfo->variableId,
            $oVariableInfoGet,
        ), (string) $dllVariablePartialMock->getLastError());

        // Check field value
        $this->assertFieldEqual($oVariableInfo, $oVariableInfoGet, 'variableName');
        $this->assertFieldEqual($oVariableInfo, $oVariableInfoGet, 'trackerId');
    }

    public function testHidden(): void
    {
        // Add websites
        $aWebsiteIds = DataGenerator::generate('affiliates', 2);

        // Add zones
        $aZoneIds = [];

        foreach ($aWebsiteIds as $websiteId) {
            $doZones = OA_Dal::factoryDO('zones');
            $doZones->affiliateid = $websiteId;
            $aZoneIds[] = DataGenerator::generateOne($doZones);
        }

        // Create a campaign
        $campaignId = DataGenerator::generateOne('campaigns');
        $doBanner = OA_Dal::factoryDO('banners');
        $doBanner->campaignid = $campaignId;
        $bannerId = DataGenerator::generateOne($doBanner);

        // Link the campaign's banner to the zones
        $doAza = OA_Dal::factoryDO('ad_zone_assoc');
        foreach ($aZoneIds as $zoneId) {
            $doAza->zone_id = $zoneId;
            $doAza->ad_id = $bannerId;
            DataGenerator::generateOne($doAza);
        }

        // Create  tracker
        $trackerId = DataGenerator::generateOne('trackers');

        // Link the tracker to the campaign
        $doCampaignsTrackers = OA_Dal::factoryDO('campaigns_trackers');
        $doCampaignsTrackers->campaignid = $campaignId;
        $doCampaignsTrackers->trackerid = $trackerId;
        DataGenerator::generateOne($doCampaignsTrackers);

        // Add the variable hidden to website 0
        $dllVariablePartialMock = $this->createPartialMock(OA_Dll_Variable::class, ['checkPermissions']);
        $dllVariablePartialMock->method('checkPermissions')->willReturn(true);

        $oVariableInfo = new OA_Dll_VariableInfo();
        $oVariableInfo->trackerId = $trackerId;
        $oVariableInfo->variableName = 'Test hidden variable name';
        $oVariableInfo->hidden = true;
        $oVariableInfo->hiddenWebsites = [$aWebsiteIds[1]];

        // Add with hidden website
        $this->assertTrue(
            (bool) $dllVariablePartialMock->modify($oVariableInfo),
            (string) $dllVariablePartialMock->getLastError(),
        );

        // Check the value of variable_publisher
        $doVariablePublisher = OA_Dal::factoryDO('variable_publisher');
        $doVariablePublisher->variable_id = $oVariableInfo->variableId;
        $doVariablePublisher->find(true);
        $this->assertEquals(1, $doVariablePublisher->count());
        $this->assertEquals($aWebsiteIds[0], $doVariablePublisher->publisher_id);
    }

    public function testUnique(): void
    {
        // Add a tracker
        $trackerId = DataGenerator::generateOne('trackers');

        // Add a unique variable
        $dllVariablePartialMock = $this->createPartialMock(OA_Dll_Variable::class, ['checkPermissions']);
        $dllVariablePartialMock->method('checkPermissions')->willReturn(true);

        $oVariableInfo = new OA_Dll_VariableInfo();
        $oVariableInfo->trackerId = $trackerId;
        $oVariableInfo->variableName = 'Test variable 1';
        $oVariableInfo->isUnique = true;

        $this->assertTrue(
            (bool) $dllVariablePartialMock->modify($oVariableInfo),
            (string) $dllVariablePartialMock->getLastError(),
        );

        // Add another unqique variable
        $oVariableInfo2 = new OA_Dll_VariableInfo();
        $oVariableInfo2->trackerId = $trackerId;
        $oVariableInfo2->variableName = 'Test variable 2';
        $oVariableInfo2->isUnique = true;

        $this->assertTrue(
            (bool) $dllVariablePartialMock->modify($oVariableInfo2),
            (string) $dllVariablePartialMock->getLastError(),
        );

        // Check the second var is unique
        $doVariable = OA_Dal::staticGetDO('variables', $oVariableInfo2->variableId);
        $this->assertEquals(1, $doVariable->is_unique);

        // Check the first var is not unique any more
        $doVariable = OA_Dal::staticGetDO('variables', $oVariableInfo->variableId);
        $this->assertEquals(0, $doVariable->is_unique);
    }
}
