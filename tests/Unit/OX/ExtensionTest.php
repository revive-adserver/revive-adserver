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

namespace RV\Tests\Unit\OX;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Extension;
use TestEnv;

require_once(LIB_PATH . '/Extension.php');
#[Group('ext')]
class ExtensionTest extends TestCase
{
    public function test_runTasksForEvent(): void
    {
        $oExtension = new OX_Extension();

        // Test 1 : non-existant extension
        $oExtension->aExtensions = ['foo'];
        $this->assertTrue((bool) $oExtension->runTasksForEvent('TestEvent'));

        // Test 2 : non-existant extension task file
        $oExtension->aExtensions = ['foo'];
        $GLOBALS['_MAX']['CONF']['pluginPaths']['foo'] = '/lib/OX/tests/data/plugins/test/';
        $this->assertTrue((bool) $oExtension->runTasksForEvent('TestEvent'));

        // Test 3 : non-existant extension task class
        $oExtension->aExtensions = ['test1'];
        $GLOBALS['_MAX']['CONF']['pluginPaths']['test'] = '/lib/OX/tests/data/plugins/test1/';
        $this->assertTrue((bool) $oExtension->runTasksForEvent('TestEvent'));

        // Test 4 : non-existant extension task method
        $oExtension->aExtensions = ['test'];
        $GLOBALS['_MAX']['CONF']['pluginPaths']['test'] = '/lib/OX/tests/data/plugins/test/';
        $this->assertTrue((bool) $oExtension->runTasksForEvent('TestEventOther'));

        // Test 4 : handler exists
        $oExtension->aExtensions = ['test'];
        $GLOBALS['_MAX']['CONF']['pluginPaths']['test'] = '/lib/OX/tests/data/plugins/test/';
        $this->assertEquals('Test Task OK', $oExtension->runTasksForEvent('TestEvent'));

        TestEnv::restoreConfig();
    }

    /**
     * a list of all known plugins
     */
    public function test_getAllExtensionsArray(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'] = '/lib/OX/tests/data/plugins/etc/';

        $aResult = OX_Extension::getAllExtensionsArray();

        $this->assertEquals(3, count($aResult));
        sort($aResult);
        $this->assertEquals('admin', $aResult[0]);
        $this->assertEquals('test', $aResult[1]);
        $this->assertEquals('test1', $aResult[2]);

        TestEnv::restoreConfig();
    }

    public function test_setAllExtensions(): void
    {
        $oExtension = new OX_Extension();
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'] = '/lib/OX/tests/data/plugins/etc/';

        $oExtension->setAllExtensions();

        $aResult = $oExtension->aExtensions;

        $this->assertEquals(3, count($aResult));
        sort($aResult);
        $this->assertEquals('admin', $aResult[0]);
        $this->assertEquals('test', $aResult[1]);
        $this->assertEquals('test1', $aResult[2]);

        TestEnv::restoreConfig();
    }
}
