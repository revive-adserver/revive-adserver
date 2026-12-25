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

namespace RV\Tests\Integration\Plugins\OpenXDeliveryLimitations\DeliveryLimitations;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RV\Tests\TestCase;
use Language_Loader;
use TestEnv;
use OX_Component;
use DataGenerator;
use OA_Dal;

require_once LIB_PATH . '/Plugin/Component.php';
/**
 * A class for testing the Plugins_DeliveryLimitations_Geo_City class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsSiteChannelTest extends TestCase
{
    public $aIds;

    /**
     * PHPUnit runs setUpBeforeClass() in each separate process too, and the
     * database it set up in the main process outlives the separate ones on
     * PostgreSQL, so each test loads the data and removes it
     */
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Site/Channel.delivery.php';

        Language_Loader::load();
        $this->aIds = TestEnv::loadData('delivery_001', 'mdb2schema');

        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['pluginGroupComponents']['Site'] = 1;
        $aConf['pluginPaths']['plugins'] = '/plugins_repo/openXDeliveryLimitations/plugins/';
    }

    protected function tearDown(): void
    {
        TestEnv::restoreEnv();
        TestEnv::restoreConfig();
    }

    public function testCompile(): void
    {
        $oPlugin = OX_Component::factory('deliveryLimitations', 'Site', 'Channel');
        $oPlugin->init(['data' => '21', 'comparison' => '==']);
        $this->assertEquals("(MAX_checkSite_Channel('21', '=='))", $oPlugin->compile());

        $oPlugin->init(['data' => '21,43', 'comparison' => '==']);
        $this->assertEquals("(MAX_checkSite_Channel('21', '==') && MAX_checkSite_Channel('43', '=='))", $oPlugin->compile());

        $oPlugin->init(['data' => '21,43', 'comparison' => '=~']);
        $this->assertEquals("(MAX_checkSite_Channel('21', '=~') || MAX_checkSite_Channel('43', '=~'))", $oPlugin->compile());

        $oPlugin->init(['data' => '21,43', 'comparison' => '!~']);
        $this->assertEquals("!(MAX_checkSite_Channel('21', '!~') || MAX_checkSite_Channel('43', '!~'))", $oPlugin->compile());

        foreach (['', 'foo'] as $comparison) {
            $oPlugin->init(['data' => '21,43', 'comparison' => $comparison]);
            $this->assertEquals('false', $oPlugin->compile());
        }
    }

    public function testMAX_checkSite_Channel(): void
    {
        $channelid = $this->aIds['channel'][10];
        $GLOBALS['loc'] = 'localhost2';
        $this->assertTrue((bool) MAX_checkSite_Channel($channelid, '=='));

        // The previous result is cached in memory
        $GLOBALS['loc'] = 'blah.com';
        $this->assertTrue((bool) MAX_checkSite_Channel($channelid, '=='));

        // Clear cache
        $GLOBALS['_MAX']['channel_results'] = [];
        $this->assertFalse((bool) MAX_checkSite_Channel($channelid, '=='));
    }

    public function testCheckInputDataOnlyAllowsAvailableChannels(): void
    {
        require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';

        $bannerId = DataGenerator::generateOne('banners', true);
        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $doCampaigns = OA_Dal::staticGetDO('campaigns', $doBanners->campaignid);
        $doClients = OA_Dal::staticGetDO('clients', $doCampaigns->clientid);

        $doChannel = OA_Dal::factoryDO('channel');
        $doChannel->agencyid = $doClients->agencyid;
        $doChannel->affiliateid = 0;
        $ownChannelId = DataGenerator::generateOne($doChannel);

        $doChannel = OA_Dal::factoryDO('channel');
        $doChannel->agencyid = DataGenerator::generateOne('agency');
        $doChannel->affiliateid = 0;
        $otherChannelId = DataGenerator::generateOne($doChannel);

        $oPlugin = OX_Component::factory('deliveryLimitations', 'Site', 'Channel');

        $this->assertTrue((bool) $oPlugin->checkInputData(['data' => [$ownChannelId], 'bannerid' => $bannerId]));
        $this->assertTrue((bool) $oPlugin->checkInputData(['data' => "{$ownChannelId}", 'bannerid' => $bannerId]));
        $this->assertIsString($oPlugin->checkInputData(['data' => [$ownChannelId, $otherChannelId], 'bannerid' => $bannerId]));
        $this->assertIsString($oPlugin->checkInputData(['data' => '999999', 'bannerid' => $bannerId]));

        DataGenerator::cleanUp(['banners', 'campaigns', 'clients', 'agency', 'channel']);
    }
}
