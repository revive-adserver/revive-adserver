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
class DeliveryLimitationsGeoCityTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Geo/City.delivery.php';

        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['pluginGroupComponents']['Geo'] = 1;
        $aConf['pluginPaths']['plugins'] = '/plugins_repo/openXDeliveryLimitations/plugins/';
    }

    protected function tearDown(): void
    {
        TestEnv::restoreConfig();
    }

    public function testCompile(): void
    {
        $oPlugin = OX_Component::factory('deliveryLimitations', 'Geo', 'City');
        $rawData = 'GB|London, Manchester';
        $oPlugin->init(['data' => $rawData, 'comparison' => '==']);
        $this->assertEquals('MAX_checkGeo_City(\'gb|london,manchester\', \'==\')', $oPlugin->compile());
        $this->assertEquals($rawData, $oPlugin->getData());
        $oPlugin->init(['data' => ['GB', 'London, Manchester'], 'comparison' => '==']);
        $this->assertEquals('MAX_checkGeo_City(\'gb|london,manchester\', \'==\')', $oPlugin->compile());
    }

    public function testMAX_checkGeo_City(): void
    {
        $this->assertTrue((bool) MAX_checkGeo_City('PL|Poznan,Wroclaw', '=~', ['country' => 'PL', 'city' => 'Poznan']));
        $this->assertTrue((bool) MAX_checkGeo_City('pl|poznan,wroclaw', '=~', ['country' => 'PL', 'city' => 'Poznan']));
        $this->assertFalse((bool) MAX_checkGeo_City('pl|poznan,wroclaw', '=~', ['country' => 'PL', 'city' => 'Warszawa']));
        $this->assertFalse((bool) MAX_checkGeo_City('pl|poznan,wroclaw,szczecinek', '=~', ['country' => 'PL', 'city' => 'Szczecin']));
        $this->assertFalse((bool) MAX_checkGeo_City('pl|', '=~', ['country' => 'PL', 'city' => 'Szczecin']));

        // Since we now support !city matching, these need testing, trying inverting the tests
        $this->assertFalse((bool) MAX_checkGeo_City('PL|Poznan,Wroclaw', '!~', ['country' => 'PL', 'city' => 'Poznan']));
        $this->assertFalse((bool) MAX_checkGeo_City('pl|poznan,wroclaw', '!~', ['country' => 'PL', 'city' => 'Poznan']));
        $this->assertTrue((bool) MAX_checkGeo_City('pl|poznan,wroclaw', '!~', ['country' => 'PL', 'city' => 'Warszawa']));
        $this->assertTrue((bool) MAX_checkGeo_City('pl|poznan,wroclaw,szczecinek', '!~', ['country' => 'PL', 'city' => 'Szczecin']));
        $this->assertTrue((bool) MAX_checkGeo_City('pl|', '!~', ['country' => 'PL', 'city' => 'Szczecin']));
    }

    public function testGetName(): void
    {
        $oPlugin = OX_Component::factory('deliveryLimitations', 'Geo', 'City');
        $oPlugin->init([]); // Assume it is called in the production after talking to Andrew
        $this->assertEquals('Geo - Country / City', $oPlugin->displayName);
    }
}
