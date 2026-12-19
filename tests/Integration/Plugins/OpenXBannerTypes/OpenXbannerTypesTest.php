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

namespace RV\Tests\Integration\Plugins\OpenXBannerTypes;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use TestEnv;
use OX_Component;

require_once LIB_PATH . '/Plugin/Component.php';
/**
 * A class for testing the openXBannerTypes
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
class OpenXbannerTypesTest extends TestCase
{
    protected function setUp(): void
    {
        TestEnv::uninstallPluginPackage('openXBannerTypes');
        TestEnv::installPluginPackage('openXBannerTypes');
    }

    protected function tearDown(): void
    {
        TestEnv::uninstallPluginPackage('openXBannerTypes');
    }

    public function test_genericText_class(): void
    {
        $oComponent = OX_Component::factory('bannerTypeText', 'oxText', 'genericText');
        $this->_assertClass($oComponent, 'bannerTypeText', 'oxText', 'genericText');
    }

    public function test_genericHtml_class(): void
    {
        $oComponent = OX_Component::factory('bannerTypeHtml', 'oxHtml', 'genericHtml');
        $this->_assertClass($oComponent, 'bannerTypeHtml', 'oxHtml', 'genericHtml');
        $this->assertTrue(method_exists($oComponent, 'buildHtmlTemplate'), 'missing method buildHtmlTemplate');
    }

    public function _assertClass($oComponent, $extension, $group, $component)
    {
        $sender = $group . '_' . $component;
        $this->assertInstanceOf('Plugins_' . $extension . '_' . $group . '_' . $component, $oComponent, $sender . ' invalid class');
        $this->assertInstanceOf('Plugins_' . $extension, $oComponent, $sender . ' invalid parent class');
        $this->assertTrue(method_exists($oComponent, 'getStorageType'), $sender . ' missing method getStorageType');
        $this->assertTrue(method_exists($oComponent, 'getContentType'), $sender . ' missing method getContentType');
        $this->assertTrue(method_exists($oComponent, 'getOptionDescription'), $sender . ' missing method getOptionDescription');
        $this->assertTrue(method_exists($oComponent, 'buildForm'), $sender . ' missing method buildForm');
        $this->assertTrue(method_exists($oComponent, 'validateForm'), $sender . ' missing method validateForm');
        $this->assertTrue(method_exists($oComponent, 'preprocessForm'), $sender . ' missing method processForm');
        $this->assertTrue(method_exists($oComponent, 'processForm'), $sender . ' missing method processForm');
    }
}
