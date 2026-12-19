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

namespace RV\Tests\Unit\Plugins\OpenXDeliveryLimitations\DeliveryLimitations;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RV\Tests\TestCase;
use Language_Loader;
use TestEnv;
use OX_Component;

require_once LIB_PATH . '/Plugin/Component.php';
/**
 * A class for testing the Plugins_DeliveryLimitations_Geo_Subdivision1 class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsGeoSubdivision1Test extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Geo/Subdivision1.delivery.php';

        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['pluginGroupComponents']['Geo'] = 1;
        $aConf['pluginPaths']['plugins'] = '/plugins_repo/openXDeliveryLimitations/plugins/';
    }

    protected function tearDown(): void
    {
        TestEnv::restoreConfig();
    }

    public function testInit(): void
    {
        $oPlugin = OX_Component::factory('deliveryLimitations', 'Geo', 'Subdivision1');
        $oPlugin->init(['data' => 'FR|C1,97,98,99,A1,A2,A3,A4,A5,A6,A7,A8,A9,B1,B2,B3,B4,B5,B6,B7,B8,B9', 'comparison' => '==']);
        $this->assertEquals('FR|C1,97,98,99,A1,A2,A3,A4,A5,A6,A7,A8,A9,B1,B2,B3,B4,B5,B6,B7,B8,B9', $oPlugin->getData());
    }

    public function testCompile(): void
    {
        $oPlugin = OX_Component::factory('deliveryLimitations', 'Geo', 'Subdivision1');
        $rawData = 'GB|T5,T7';
        $oPlugin->init(['data' => $rawData, 'comparison' => '=~']);
        $this->assertEquals('MAX_checkGeo_Subdivision1(\'GB|T5,T7\', \'=~\')', $oPlugin->compile());
        $this->assertEquals($rawData, $oPlugin->getData());
        $oPlugin->init(['data' => ['GB', 'GB-T5', 'GB-T7'], 'comparison' => '=~']);
        $this->assertEquals('MAX_checkGeo_Subdivision1(\'GB|T5,T7\', \'=~\')', $oPlugin->compile());
    }

    public function testMAX_checkGeo_Subdivision1(): void
    {
        $this->assertTrue((bool) MAX_checkGeo_Subdivision1(
            'GB|T7,T8,T9',
            '=~',
            ['country' => 'GB', 'subdivision_1' => 'T8'],
        ));
        $this->assertFalse((bool) MAX_checkGeo_Subdivision1(
            'GB|T7,T9',
            '=~',
            ['country' => 'GB', 'subdivision_1' => 'T8'],
        ));
        $this->assertFalse((bool) MAX_checkGeo_Subdivision1(
            'GB|T5,T7',
            '=~',
            ['subdivision_1' => 'T9'],
        ));
    }
}
