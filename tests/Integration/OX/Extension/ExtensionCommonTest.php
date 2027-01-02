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

namespace RV\Tests\Integration\OX\Extension;

use OA_Cache;
use OX_Extension_Common;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use TestEnv;

require_once(LIB_PATH . '/Extension/ExtensionCommon.php');
#[Group('ext')]
class ExtensionCommonTest extends TestCase
{
    protected function setUp(): void
    {
    }

    protected function tearDown(): void
    {
    }

    public function test_cacheComponentHooks(): void
    {
        $oExtension = new OX_Extension_Common();
        $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'] = '/lib/OX/Plugin/tests/data/plugins/etc/';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'] = '/lib/OX/Plugin/tests/data/www/admin/plugins/';
        $GLOBALS['_MAX']['CONF']['plugins'] = ['testPluginPackage' => 1];
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testPlugin' => 1];

        $this->_backupCacheFile('ComponentHooks_Plugins');

        $oExtension->cacheComponentHooks();

        $oCache = new OA_Cache('Plugins', 'ComponentHooks');
        $oCache->setFileNameProtection(false);
        $aHooks = $oCache->load(true);

        $this->assertIsArray($aHooks);
        $this->assertEquals(1, count($aHooks));
        $this->assertTrue(isset($aHooks['duringTest']));
        $this->assertEquals(1, count($aHooks['duringTest']));
        $this->assertEquals('admin:testPlugin:testPlugin', $aHooks['duringTest'][0]);

        $this->_restoreCacheFile('ComponentHooks_Plugins');

        TestEnv::restoreConfig();
    }

    public function test_cachePreferenceOptions(): void
    {
        $oExtension = new OX_Extension_Common();
        $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'] = '/lib/OX/Extension/tests/data/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testPlugin' => 1];

        $this->_backupCacheFile('PrefOptions_Plugins');

        $oExtension->cachePreferenceOptions();

        $oCache = new OA_Cache('Plugins', 'PrefOptions');
        $oCache->setFileNameProtection(false);
        $aPrefOptions = $oCache->load(true);

        $this->assertIsArray($aPrefOptions);
        $this->assertEquals(1, count($aPrefOptions));
        $this->assertTrue(isset($aPrefOptions['testPlugin']));
        $this->assertTrue(isset($aPrefOptions['testPlugin']['value']));
        $this->assertTrue(isset($aPrefOptions['testPlugin']['name']));
        $this->assertTrue(isset($aPrefOptions['testPlugin']['perm']));
        $this->assertEquals('testPlugin', $aPrefOptions['testPlugin']['name']);
        $this->assertEquals('Option Text', $aPrefOptions['testPlugin']['text']);
        $this->assertEquals('account-preferences-plugin.php?group=testPlugin', $aPrefOptions['testPlugin']['value']);
        $this->assertEquals(4, count($aPrefOptions['testPlugin']['perm']));

        $this->_restoreCacheFile('PrefOptions_Plugins');

        TestEnv::restoreConfig();
    }

    public function _backupCacheFile($name)
    {
        $filename = MAX_PATH . '/var/cache/cache_' . $name;
        if (file_exists($filename . '.bak')) {
            unlink($filename . '.bak');
        }
        if (file_exists($filename)) {
            copy($filename, $filename . '.bak');
        }
    }

    public function _restoreCacheFile($name)
    {
        $filename = MAX_PATH . '/var/cache/cache_' . $name;
        if (file_exists($filename)) {
            copy($filename . '.bak', $filename);
        }
        if (file_exists($filename . '.bak')) {
            unlink($filename . '.bak');
        }
    }
}
