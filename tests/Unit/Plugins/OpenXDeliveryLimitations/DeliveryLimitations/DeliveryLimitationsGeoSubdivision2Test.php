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
 * A class for testing the Plugins_DeliveryLimitations_Geo_Subdivision2 class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsGeoSubdivision2Test extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Geo/Subdivision2.delivery.php';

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
        $oPlugin = OX_Component::factory('deliveryLimitations', 'Geo', 'Subdivision2');
        $oPlugin->init(['data' => 'FR|C1,97,98,99,A1,A2,A3,A4,A5,A6,A7,A8,A9,B1,B2,B3,B4,B5,B6,B7,B8,B9', 'comparison' => '==']);
        $this->assertEquals('FR|C1,97,98,99,A1,A2,A3,A4,A5,A6,A7,A8,A9,B1,B2,B3,B4,B5,B6,B7,B8,B9', $oPlugin->getData());
    }

    public function testCompile(): void
    {
        $oPlugin = OX_Component::factory('deliveryLimitations', 'Geo', 'Subdivision2');
        $rawData = 'IT|FE,BO';
        $oPlugin->init(['data' => $rawData, 'comparison' => '=~']);
        $this->assertEquals('MAX_checkGeo_Subdivision2(\'IT|FE,BO\', \'=~\')', $oPlugin->compile());
        $this->assertEquals($rawData, $oPlugin->getData());
        $oPlugin->init(['data' => ['IT', 'IT-FE', 'IT-BO'], 'comparison' => '=~']);
        $this->assertEquals('MAX_checkGeo_Subdivision2(\'IT|FE,BO\', \'=~\')', $oPlugin->compile());
    }

    public function testMAX_checkGeo_Subdivision2(): void
    {
        $this->assertTrue((bool) MAX_checkGeo_Subdivision2(
            'IT|BO,MO,RA',
            '=~',
            ['country' => 'IT', 'subdivision_2' => 'MO'],
        ));
        $this->assertFalse((bool) MAX_checkGeo_Subdivision2(
            'IT|BO,RA',
            '=~',
            ['country' => 'IT', 'subdivision_2' => 'MO'],
        ));
        $this->assertFalse((bool) MAX_checkGeo_Subdivision2(
            'IT|FE,BO',
            '=~',
            ['subdivision_2' => 'RA'],
        ));
    }
}
