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
// Required files

namespace RV\Tests\Unit\OX\Extension;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Plugin_ComponentGroupManager;
use OX_Extension_admin;
use OA_Admin_Menu;
use OA_Admin_Menu_Section;
use TestEnv;

require_once(LIB_PATH . '/Extension/admin.php');
#[Group('ext')]
class Extension_adminTest extends TestCase
{
    public function test_cacheMergedMenu(): void
    {
        $oGroupManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            'mergeMenu',
        ]);
        $oGroupManager->method('mergeMenu')->willReturn(true);
        $oMockExtensionManager = $this->createPartialMock(OX_Extension_admin::class, [
            '_getMenuObjectForAccount',
            '_getGroupManagerObject',
        ]);

        $oMenu = new OA_Admin_Menu('TEST');
        $oMenu->add(new OA_Admin_Menu_Section("test", 'test root', "test-root.php", false, ""));
        $oMockExtensionManager->method('_getMenuObjectForAccount')->willReturn($oMenu);
        $oMockExtensionManager->method('_getGroupManagerObject')->willReturn($oGroupManager);

        OA_Admin_Menu::_clearCache('TEST');

        $this->assertTrue((bool) $oMockExtensionManager->_cacheMergedMenu('TEST'));

        $oMenuCache = OA_Admin_Menu::_loadFromCache('TEST');

        $this->assertTrue(is_a($oMenuCache, 'OA_Admin_Menu'));
        $this->assertEquals(1, count($oMenuCache->aAllSections));
        $this->assertTrue(array_key_exists('test', $oMenuCache->aAllSections));

        OA_Admin_Menu::_clearCache('TEST');

        TestEnv::restoreConfig();
    }
}
