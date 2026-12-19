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

namespace RV\Tests\Integration\OA\Dal\Maintenance;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Dal_Maintenance_Priority;
use DataGenerator;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Priority.php';
require_once MAX_PATH . '/lib/max/Dal/DataObjects/Campaigns.php';
/**
 * A class for testing the getEcpmContractAgenciesIds() method of
 * OA_Dal_Maintenance_Priority class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Priority_getEcpmContractAgenciesIdsTest extends TestCase
{
    public $aExpectedData = [];

    /**
     * A method to test the getEcpmAgenciesIds method.
     */
    public function testGetEcpmContractAgenciesIds(): void
    {
        $this->_generateTestData();
        $da = new OA_Dal_Maintenance_Priority();
        $ret = $da->getEcpmContractAgenciesIds();
        $this->assertEquals($this->aExpectedData, $ret);

        DataGenerator::cleanUp();
    }

    /**
     * A method to generate data for testing.
     *
     * @access private
     */
    public function _generateTestData()
    {
        // Add agencies
        $agencyId1 = DataGenerator::generateOne('agency', true);
        $agencyId2 = DataGenerator::generateOne('agency', true);
        $agencyId3 = DataGenerator::generateOne('agency', true);
        $this->aExpectedData = [$agencyId1, $agencyId2];

        // Add clients
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId1;
        $clientId1 = DataGenerator::generateOne($doClients);

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId2;
        $clientId2 = DataGenerator::generateOne($doClients);

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId2;
        $clientId3 = DataGenerator::generateOne($doClients);

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId3;
        $clientId4 = DataGenerator::generateOne($doClients);

        // Add campaigns
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignname = 'Test eCPM Campaign 1';
        $doCampaigns->priority = 1;
        $doCampaigns->ecpm_enabled = 1;
        $doCampaigns->clientid = $clientId1;
        $idCampaign1 = DataGenerator::generateOne($doCampaigns);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignname = 'Test non eCPM Campaign 2';
        $doCampaigns->ecpm = 0.2;
        $doCampaigns->min_impressions = 200;
        $doCampaigns->priority = 1;
        $doCampaigns->ecpm_enabled = 0;
        $doCampaigns->clientid = $clientId2;
        $idCampaign1 = DataGenerator::generateOne($doCampaigns);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignname = 'Test eCPM Campaign 2';
        $doCampaigns->ecpm = 0.5;
        $doCampaigns->min_impressions = 300;
        $doCampaigns->priority = 4;
        $doCampaigns->ecpm_enabled = 1;
        $doCampaigns->clientid = $clientId3;
        $idCampaign2 = DataGenerator::generateOne($doCampaigns);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignname = 'Test non eCPM Campaign 2';
        $doCampaigns->ecpm = 0.2;
        $doCampaigns->min_impressions = 200;
        $doCampaigns->priority = 7;
        $doCampaigns->ecpm_enabled = 0;
        $doCampaigns->clientid = $clientId4;
        $idCampaign1 = DataGenerator::generateOne($doCampaigns);
    }
}
