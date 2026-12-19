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

use Language_Loader;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use DataGenerator;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dal.php';
Language_Loader::load();
/**
 * A class for testing non standard DataObjects_Trackers methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class TrackersTest extends DalTestCase
{
    protected function tearDown(): void
    {
        DataGenerator::cleanUp(['trackers']);
    }

    public function testDuplicate(): void
    {
        // Insert a tracker with some default data.
        $doTrackers = OA_Dal::factoryDO('trackers');
        $doTrackers->trackername = 'foo';
        $doTrackers->clientid = 1;
        $doTrackers->clickwindow = 3600;
        $doTrackers->status = 4;
        $doTrackers->type = 1;
        $trackerId = DataGenerator::generateOne($doTrackers, true);

        // Insert a variable for the tracker
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->trackerid = $trackerId;
        $doVariables->name = 'bar';
        $variableId = DataGenerator::generateOne($doVariables);

        // Link the tracker to a campaign
        $doCampaignTrackers = OA_Dal::factoryDO('campaigns_trackers');
        $doCampaignTrackers->campaignid = 1;
        $doCampaignTrackers->trackerid = $trackerId;
        $campaignTrackerId = DataGenerator::generateOne($doCampaignTrackers);

        // Duplicate the tracker
        $doTrackers = OA_Dal::staticGetDO('trackers', $trackerId);
        $newTrackerId = $doTrackers->duplicate();
        $this->assertNotEmpty($newTrackerId);

        // Get the two trackers
        $doNewTrackers = OA_Dal::staticGetDO('trackers', $newTrackerId);
        $this->assertTrue((bool) $doNewTrackers);
        $doTrackers = OA_Dal::staticGetDO('trackers', $trackerId);
        $this->assertTrue((bool) $doTrackers);

        // Assert the trackers are not equal, excluding the primary key
        $this->assertNotEqualDataObjects($this->stripKeys($doTrackers), $this->stripKeys($doNewTrackers));

        // Assert the only difference in the trackers is their description
        $doTrackers->trackername = $doNewTrackers->trackername = null;
        $this->assertEqualDataObjects($this->stripKeys($doTrackers), $this->stripKeys($doNewTrackers));

        // Get the two variables
        $doNewVariables = OA_Dal::staticGetDO('variables', 'trackerid', $newTrackerId);
        $this->assertTrue((bool) $doNewVariables);
        $doVariables = OA_Dal::staticGetDO('variables', $variableId);
        $this->assertTrue((bool) $doVariables);

        // Assert the variables are not equal, excluding the primary key
        $this->assertNotEqualDataObjects($this->stripKeys($doVariables), $this->stripKeys($doNewVariables));

        // Assert the only difference in the variables is the trackers they are attached to
        $doVariables->trackerid = $doNewVariables->trackerid = null;
        $this->assertEqualDataObjects($this->stripKeys($doVariables), $this->stripKeys($doNewVariables));

        // Get the two campaign tracker links
        $doNewCampaignTrackers = OA_Dal::staticGetDO('campaigns_trackers', 'trackerid', $newTrackerId);
        $this->assertTrue((bool) $doNewCampaignTrackers);
        $doCampaignTrackers = OA_Dal::staticGetDO('campaigns_trackers', $campaignTrackerId);
        $this->assertTrue((bool) $doCampaignTrackers);

        // Assert the campaign trackers are not equal, excluding the primary key
        $this->assertNotEqualDataObjects($this->stripKeys($doCampaignTrackers), $this->stripKeys($doNewCampaignTrackers));

        // Assert the only difference in the campaign trackers is the trackers they are attached to
        $doCampaignTrackers->trackerid = $doNewCampaignTrackers->trackerid = null;
        $this->assertEqualDataObjects($this->stripKeys($doCampaignTrackers), $this->stripKeys($doNewCampaignTrackers));

        DataGenerator::cleanUp(['campaigns', 'campaigns_trackers', 'trackers', 'variables']);
    }
}
