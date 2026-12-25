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

require_once LIB_PATH . '/Plugin/Component.php';
// Using multi-dirname so that the tests can run from either plugins or plugins_repo
require_once dirname(dirname(dirname(__FILE__))) . '/Site/Channel.delivery.php';

Language_Loader::load();

/**
 * A class for testing the Plugins_DeliveryLimitations_Geo_City class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
class Plugins_TestOfPlugins_DeliveryLimitations_Site_Channel extends UnitTestCase
{
    public function setUp()
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['pluginGroupComponents']['Site'] = 1;
        $aConf['pluginPaths']['plugins'] = '/plugins_repo/openXDeliveryLimitations/plugins/';
    }

    public function tearDown()
    {
        TestEnv::restoreConfig();
    }

    public function __construct()
    {
        parent::__construct();
        //TestEnv::restoreEnv();
        $this->aIds = TestEnv::loadData('delivery_001', 'mdb2schema');
    }

    public function testCompile()
    {
        $oPlugin = &OX_Component::factory('deliveryLimitations', 'Site', 'Channel');
        $oPlugin->init(['data' => '21', 'comparison' => '==']);
        $this->assertEqual("(MAX_checkSite_Channel('21', '=='))", $oPlugin->compile());

        $oPlugin->init(['data' => '21,43', 'comparison' => '==']);
        $this->assertEqual("(MAX_checkSite_Channel('21', '==') && MAX_checkSite_Channel('43', '=='))", $oPlugin->compile());

        $oPlugin->init(['data' => '21,43', 'comparison' => '=~']);
        $this->assertEqual("(MAX_checkSite_Channel('21', '=~') || MAX_checkSite_Channel('43', '=~'))", $oPlugin->compile());

        $oPlugin->init(['data' => '21,43', 'comparison' => '!~']);
        $this->assertEqual("!(MAX_checkSite_Channel('21', '!~') || MAX_checkSite_Channel('43', '!~'))", $oPlugin->compile());

        foreach (['', 'foo'] as $comparison) {
            $oPlugin->init(['data' => '21,43', 'comparison' => $comparison]);
            $this->assertEqual('false', $oPlugin->compile());
        }
    }

    public function testMAX_checkSite_Channel()
    {
        $channelid = $this->aIds['channel'][10];
        $GLOBALS['loc'] = 'localhost2';
        $this->assertTrue(MAX_checkSite_Channel($channelid, '=='));

        // The previous result is cached in memory
        $GLOBALS['loc'] = 'blah.com';
        $this->assertTrue(MAX_checkSite_Channel($channelid, '=='));

        // Clear cache
        $GLOBALS['_MAX']['channel_results'] = [];
        $this->assertFalse(MAX_checkSite_Channel($channelid, '=='));
    }

    public function testCheckInputDataOnlyAllowsAvailableChannels()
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

        $oPlugin = &OX_Component::factory('deliveryLimitations', 'Site', 'Channel');

        $this->assertTrue($oPlugin->checkInputData(['data' => [$ownChannelId], 'bannerid' => $bannerId]));
        $this->assertTrue($oPlugin->checkInputData(['data' => "{$ownChannelId}", 'bannerid' => $bannerId]));
        $this->assertIsA($oPlugin->checkInputData(['data' => [$ownChannelId, $otherChannelId], 'bannerid' => $bannerId]), 'string');
        $this->assertIsA($oPlugin->checkInputData(['data' => '999999', 'bannerid' => $bannerId]), 'string');

        DataGenerator::cleanUp(['banners', 'campaigns', 'clients', 'agency', 'channel']);
    }
}
