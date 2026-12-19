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
use DataObjects_Campaigns;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/max/Dal/Admin/Trackers.php';
/**
 * A class for testing the Entity Service class for the "trackers" table.
 *
 * @package    MaxDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class TrackersTest extends DalTestCase
{
    public $dalTrackers;

    protected function setUp(): void
    {
        $this->dalTrackers = OA_Dal::factoryDAL('trackers');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testGetLinkedCampaigns(): void
    {
        $trackerId = 5;
        $nonexistentTrackerId = 999;

        // Create a some campaigns
        $numLinkedCampaigns = 2;
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $aCampaignIds = DataGenerator::generate($doCampaigns, $numLinkedCampaigns);

        // Create tracker links for them
        foreach ($aCampaignIds as $campaignId) {
            $doCampaignsTrackers = OA_Dal::factoryDO('campaigns_trackers');
            $doCampaignsTrackers->trackerid = $trackerId;
            $doCampaignsTrackers->campaignid = $campaignId;
            DataGenerator::generateOne($doCampaignsTrackers);
        }

        // Ad a campaign that is not linked.
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $campaignId = DataGenerator::generateOne($doCampaigns);

        $aLinkedCampaigns = $this->dalTrackers->getLinkedCampaigns($trackerId);
        $this->assertEquals($numLinkedCampaigns, count($aLinkedCampaigns));

        foreach ($aLinkedCampaigns as $campaignId => $campaign) {
            $this->assertInstanceOf(DataObjects_Campaigns::class, $campaign, "Object not of type DataObjects_Campaigns");
        }

        // Check for nonexist
        $aLinkedCampaigns = $this->dalTrackers->getLinkedCampaigns($nonexistentTrackerId);
        $this->assertEmpty($aLinkedCampaigns);
    }

    public function testLinkCampaign(): void
    {
        // Setup
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $campaignId = DataGenerator::generateOne($doCampaigns);

        $doTrackers = OA_Dal::factoryDO('trackers');
        $doTrackers->status = MAX_CONNECTION_STATUS_APPROVED;
        $trackerId = DataGenerator::generateOne($doTrackers);

        // Link em
        $result = $this->dalTrackers->linkCampaign($trackerId, $campaignId);
        $this->assertTrue((bool) $result);

        // Test already linked
        $result = $this->dalTrackers->linkCampaign($trackerId, $campaignId);
        $this->assertTrue((bool) $result);

        // Get the new link from the DB.
        $doCampaignsTrackers = OA_Dal::factoryDO('campaigns_trackers');
        $doCampaignsTrackers->trackerid = $trackerId;
        $doCampaignsTrackers->campaignid = $campaignId;
        $result = $doCampaignsTrackers->find(true);

        $this->assertEquals(1, $result);
        $this->assertEquals($campaignId, $doCampaignsTrackers->campaignid);
        $this->assertEquals($trackerId, $doCampaignsTrackers->trackerid);
        $this->assertEquals(MAX_CONNECTION_STATUS_APPROVED, $doCampaignsTrackers->status);

        // Link with custom status
        $doTrackers = OA_Dal::factoryDO('trackers');
        $doTrackers->status = MAX_CONNECTION_STATUS_APPROVED;
        $trackerId = DataGenerator::generateOne($doTrackers);

        $result = $this->dalTrackers->linkCampaign($trackerId, $campaignId, MAX_CONNECTION_STATUS_PENDING);
        $this->assertTrue((bool) $result);
        $doCampaignsTrackers = OA_Dal::factoryDO('campaigns_trackers');
        $doCampaignsTrackers->trackerid = $trackerId;
        $doCampaignsTrackers->campaignid = $campaignId;
        $result = $doCampaignsTrackers->find(true);

        $this->assertEquals(1, $result);
        $this->assertEquals($campaignId, $doCampaignsTrackers->campaignid);
        $this->assertEquals($trackerId, $doCampaignsTrackers->trackerid);
        $this->assertEquals(MAX_CONNECTION_STATUS_PENDING, $doCampaignsTrackers->status);

        // Link invalid IDs
        $invalidId = 9999;

        $result = $this->dalTrackers->linkCampaign($trackerId, $invalidId);
        $this->assertFalse((bool) $result);

        $result = $this->dalTrackers->linkCampaign($invalidId, $campaignId);
        $this->assertFalse((bool) $result);

        $result = $this->dalTrackers->linkCampaign($invalidId, $invalidId);
        $this->assertFalse((bool) $result);
    }
}
