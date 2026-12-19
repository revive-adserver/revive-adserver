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

namespace RV\Tests\Integration\Plugins\DemoExtension\BannerTypeHtml;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use OX_PluginManager;
use TestEnv;
use OX_Component;
use OA_Dal;
use DataGenerator;
use OA_DB;

require_once LIB_PATH . '/Plugin/Component.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the Plugins_DeliveryLimitations_Client_Domain class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
class DemoBannerTypeHtmlTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    protected function setUp(): void
    {
        $oPkgMgr = new OX_PluginManager();
        TestEnv::uninstallPluginPackage('demoExtension', false);
        TestEnv::installPluginPackage('demoExtension', false);
    }

    protected function tearDown(): void
    {
        TestEnv::uninstallPluginPackage('demoExtension', false);
        TestEnv::clearMenuCache();
    }

    public function test_genericHtml_class(): void
    {
        // test the class implementation
        $oComponent = OX_Component::factory('bannerTypeHtml', 'demoBannerTypeHtml', 'demoHtml');
        // common extension methods
        $this->_assertClass($oComponent, 'bannerTypeHtml', 'demoBannerTypeHtml', 'demoHtml');
        // plugin-specific methods
        $this->assertTrue(method_exists($oComponent, '_buildHtmlTemplate'), 'missing method _buildHtmlTemplate');
        $this->assertTrue(method_exists($oComponent, 'exportData'), 'missing method exportData');

        // generate test data
        $doBanners = OA_Dal::factoryDO('banners');

        DataGenerator::setData('banners', ['ext_bannertype' => [$oComponent->getComponentIdentifier()]]);
        $aIds = DataGenerator::generate($doBanners, 5, false);

        $aFields = $aVariables = [];

        // test the processForm method
        // this method joins the banners and banners_demo tables
        // by creating a banners_demo record where
        // banners_demo.banners_demo_id = banners.bannerid
        foreach ($aIds as $i => $bannerId) {
            $aFields['description'] = 'description_' . $bannerId;
            $this->assertTrue((bool) $oComponent->processForm(true, $bannerId, $aFields, $aVariables));
            $doBannersDemo = OA_Dal::factoryDO('banners_demo');
            $doBannersDemo->banners_demo_id = $bannerId;
            $this->assertTrue((bool) $doBannersDemo->find(true));
            $this->assertEquals($doBannersDemo->banners_demo_desc, $aFields['description']);
        }

        // test the exportData method
        $aTables = $oComponent->exportData();
        $this->assertIsArray($aTables);
        $this->assertEquals(2, count($aTables));
        $prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        $pattern = '/' . $prefix . 'z_' . $oComponent->component . '[\d]{8}_[\d]{6}' . $prefix . 'banners/';
        $this->assertMatchesRegularExpression($pattern, $aTables[0]);
        $pattern = '/' . $prefix . 'z_' . $oComponent->component . '[\d]{8}_[\d]{6}' . $prefix . 'banners_demo/';
        $this->assertMatchesRegularExpression($pattern, $aTables[1]);
        $oDbh = OA_DB::singleton();
        $query = "SELECT * FROM " . $oDbh->quoteIdentifier($aTables[0]);
        $aResult = $oDbh->queryAll($query, null, MDB2_FETCHMODE_ASSOC);
        foreach ($aResult as $i => $aFrom) {
            $this->assertEquals($aFrom['bannerid'], $aIds[$i]);
        }
        $query = "SELECT * FROM " . $oDbh->quoteIdentifier($aTables[1]);
        $aResult = $oDbh->queryAll($query, null, MDB2_FETCHMODE_ASSOC);
        foreach ($aResult as $i => $aFrom) {
            $this->assertEquals($aFrom['banners_demo_id'], $aIds[$i]);
        }
    }

    public function _assertClass($oComponent, $extension, $group, $plugin)
    {
        $sender = $group . '_' . $plugin;
        $this->assertInstanceOf('Plugins_' . $extension . '_' . $group . '_' . $plugin, $oComponent, $sender . ' invalid class');
        $this->assertInstanceOf('Plugins_' . $extension . '_' . $group . '_' . $plugin, $oComponent, $sender . ' invalid parent class');
        $this->assertTrue(method_exists($oComponent, 'getStorageType'), $sender . ' missing method getStorageType');
        $this->assertTrue(method_exists($oComponent, 'getContentType'), $sender . ' missing method getContentType');
        $this->assertTrue(method_exists($oComponent, 'getOptionDescription'), $sender . ' missing method getOptionDescription');
        $this->assertTrue(method_exists($oComponent, 'buildForm'), $sender . ' missing method buildForm');
        $this->assertTrue(method_exists($oComponent, 'validateForm'), $sender . ' missing method validateForm');
        $this->assertTrue(method_exists($oComponent, 'preprocessForm'), $sender . ' missing method processForm');
        $this->assertTrue(method_exists($oComponent, 'processForm'), $sender . ' missing method processForm');
    }
}
