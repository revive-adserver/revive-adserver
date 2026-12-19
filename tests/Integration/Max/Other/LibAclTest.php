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

namespace RV\Tests\Integration\Max\Other;

use Language_Loader;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use OA_DB;
use OX_PluginManager;
use TestEnv;
use DataGenerator;
use OA_Dal;
use OA;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/max/other/lib-acl.inc.php';
require_once LIB_PATH . '/Plugin/PluginManager.php';
Language_Loader::load();
/*
 * A class for testing the lib-geometry.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('mol')]
class LibAclTest extends DalTestCase
{
    /**
     * This setUp method is being used to install a package which contains (at the moment only one)
     * test (Dummy) plugins which are then used by the test scripts to test the extension point integrations.
     *
     */
    protected function setUp(): void
    {
        OA_DB::createFunctions();

        $oPkgMgr = new OX_PluginManager();

        //install the package of test (dummy) plugins for testing the extension points
        unset($GLOBALS['_MAX']['CONF']['plugins']['openXTests']);
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['Dummy']);

        TestEnv::installPluginPackage('openXTests');
    }

    protected function tearDown(): void
    {
        // Uninstall
        TestEnv::uninstallPluginPackage('openXTests');

        DataGenerator::cleanUp();
    }

    public function test_MAX_AclSave(): void
    {
        // insert a channel
        $doChannel = OA_Dal::factoryDO('channel');
        $channelId = DataGenerator::generateOne($doChannel);
        $doChannel->channelid = $channelId;

        // insert a banner
        $doBanners = OA_Dal::factoryDO('banners');
        $bannerId = DataGenerator::generateOne($doBanners);
        $doBanners->bannerid = $bannerId;
        $doBanners->acls_updated = OA::getNow();
        $doBanners->update();
        $updated1 = $doBanners->acls_updated;

        // save a banner limited by date/time
        $aAcls[1]['data'] = '0,1';
        $aAcls[1]['logical'] = 'and';
        $aAcls[1]['type'] = 'Dummy:Dummy';
        $aAcls[1]['comparison'] = '=~';
        $aAcls[1]['executionorder'] = 1;
        $sLimitation = "MAX_checkDummy_Dummy('0,1', '=~')";
        $aEntities = ['bannerid' => $bannerId];

        $this->assertTrue((bool) MAX_AclSave([$aAcls[1]], $aEntities, 'banner-acl.php'));

        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $this->assertTrue((bool) $doBanners);
        $this->assertEquals($sLimitation, $doBanners->compiledlimitation);

        $doAcls = OA_Dal::factoryDO('acls');
        $doAcls->whereAdd('bannerid = ' . $bannerId);
        $this->assertTrue((bool) $doAcls->find(true));
        $this->assertEquals($doAcls->bannerid, $bannerId);
        $this->assertEquals($doAcls->logical, $aAcls[1]['logical']);
        $this->assertEquals($doAcls->type, $aAcls[1]['type']);
        $this->assertEquals($doAcls->comparison, $aAcls[1]['comparison']);
        $this->assertEquals($doAcls->data, $aAcls[1]['data']);
        $this->assertEquals($doAcls->executionorder, $aAcls[1]['executionorder']);
        $this->assertFalse((bool) $doAcls->fetch());
    }

    public function test_OA_aclGetComponentFromRow(): void
    {
        $row = ['type' => 'Dummy:Dummy', 'logical' => 'and', 'data' => 'AaAaA'];
        $plugin = OA_aclGetComponentFromRow($row);
        $this->assertTrue(is_a($plugin, 'Plugins_DeliveryLimitations_Dummy_Dummy'));
        $this->assertEquals('and', $plugin->logical);
        $this->assertEquals('AaAaA', $plugin->data);
    }

    public function test_MAX_aclRecompileAll(): void
    {
        DataGenerator::cleanUp(['acls']);

        $doBanners = OA_Dal::factoryDO('banners');
        $bannerId = DataGenerator::generateOne($doBanners);

        $doAcls = OA_Dal::factoryDO('acls');
        $doAcls->bannerid = $bannerId;
        $doAcls->logical = 'and';
        $doAcls->type = 'Dummy:Dummy';
        $doAcls->comparison = '=~';
        $doAcls->data = '0,1';
        $doAcls->executionorder = 1;
        $aclsId1 = DataGenerator::generateOne($doAcls);

        $doAcls = OA_Dal::factoryDO('acls');
        $doAcls->bannerid = $bannerId;
        $doAcls->logical = 'and';
        $doAcls->type = 'Dummy:Dummy';
        $doAcls->comparison = '!~';
        $doAcls->data = 'openx.org';
        $doAcls->executionorder = 0;
        $aclsId2 = DataGenerator::generateOne($doAcls);

        $this->assertTrue((bool) MAX_AclReCompileAll());

        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $this->assertEquals(
            "MAX_checkDummy_Dummy('openx.org', '!~') and MAX_checkDummy_Dummy('0,1', '=~')",
            $doBanners->compiledlimitation,
        );
        $this->assertEquals("Dummy:Dummy", $doBanners->acl_plugins);
    }

    public function test_MAX_AclsRemap(): void
    {
        $acls = [
            ['data' => 'a', 'executionorder' => 1],
            ['data' => 'b', 'executionorder' => 7],
            ['data' => 'c', 'executionorder' => 'foo'],
            ['data' => 'd', 'executionorder' => '0'],
            ['data' => 'e', 'executionorder' => '1'],
            ['data' => 'f', 'executionorder' => -10],
        ];

        $result = MAX_AclsRemap($acls);

        $this->assertEquals(
            [
                ['data' => 'd', 'executionorder' => 0],
                ['data' => 'a', 'executionorder' => 1],
                ['data' => 'b', 'executionorder' => 2],
            ],
            $result,
        );
    }

    public function test_OX_AclCheckInputsFields(): void
    {
        $acl = ['type' => 'Dummy:Dummy', 'data' => 'AaAaA', 'logical' => 'and', 'comparison' => '=='];
        $this->assertTrue((bool) OX_AclCheckInputsFields([$acl], false));

        $acl = ['type' => 'Dummy:Dummy', 'data' => 'AaAaA', 'logical' => 'foo', 'comparison' => '=='];
        $this->assertEquals(['Unknown logical operator'], OX_AclCheckInputsFields([$acl], false));

        $acl = ['type' => 'Dummy:Dummy', 'data' => 'AaAaA', 'logical' => 'and', 'comparison' => 'foo'];
        $this->assertEquals(['Unknown operator'], OX_AclCheckInputsFields([$acl], false));
    }
}
