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

namespace RV\Tests\Integration\OX\Plugin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Dal;
use ReflectionClass;
use OX_Plugin_UpgradeComponentGroup;
use OA_DB;
use OX_Plugin_PreferenceUpgrade_TestManager;

require_once LIB_PATH . '/Plugin/ComponentGroupManager.php';
require_once MAX_PATH . '/lib/OX/Plugin/tests/util/OX_Plugin_PreferenceUpgrade_TestManager.php';
#[Group('plg')]
class UpgradeComponentGroupPreferencesTest extends TestCase
{
    private $storedPreferences = [];

    protected function tearDown(): void
    {
        foreach ($this->storedPreferences as $preference) {
            $preference->delete();
        }
        $this->storedPreferences = [];
    }

    private function storePreference($name)
    {
        $preference = OA_Dal::factoryDO('preferences');
        $preference->preference_name = 'testPreferenceUpgrade_' . $name;
        $preference->account_type = 'ADMIN';
        $this->assertTrue((bool) $preference->insert());
        $this->storedPreferences[] = $preference;
    }

    private function createUpgrader($manager)
    {
        // Exercise preference reconciliation without initializing the full schema upgrader.
        $upgrader = (new ReflectionClass(OX_Plugin_UpgradeComponentGroup::class))->newInstanceWithoutConstructor();
        $upgrader->oDbh = OA_DB::singleton();
        $upgrader->oComponentGroupManager = $manager;
        $upgrader->aComponentGroup = [
            'name' => 'testPreferenceUpgrade',
            'install' => ['conf' => ['preferences' => [
                ['name' => 'first', 'value' => 'one'],
                ['name' => 'second', 'value' => 'two'],
            ]]],
        ];
        return $upgrader;
    }

    public function testNewAndDeletedPreferenceBatchesAreAppliedOnce(): void
    {
        $this->storePreference('obsolete1');
        $this->storePreference('obsolete2');
        $manager = new OX_Plugin_PreferenceUpgrade_TestManager();
        $upgrader = $this->createUpgrader($manager);

        $this->assertTrue((bool) $upgrader->_upgradePreferences());
        $this->assertEquals(['register', 'unregister'], array_column($manager->calls, 0));
        $this->assertEquals(['register', 'testPreferenceUpgrade', [
            'first' => ['name' => 'first', 'value' => 'one'],
            'second' => ['name' => 'second', 'value' => 'two'],
        ]], $manager->calls[0]);
        $this->assertEquals('testPreferenceUpgrade', $manager->calls[1][1]);
        $deletedNames = array_column($manager->calls[1][2], 'name');
        sort($deletedNames);
        $this->assertEquals(['obsolete1', 'obsolete2'], $deletedNames);
    }

    public function testExistingPreferencesAreNotRegisteredAgain(): void
    {
        $this->storePreference('first');
        $manager = new OX_Plugin_PreferenceUpgrade_TestManager();

        $this->assertTrue((bool) $this->createUpgrader($manager)->_upgradePreferences());
        $this->assertEquals([
            ['register', 'testPreferenceUpgrade', ['second' => ['name' => 'second', 'value' => 'two']]],
            ['unregister', 'testPreferenceUpgrade', []],
        ], $manager->calls);
    }

    public function testRegistrationFailureStopsUpgradeBeforeDeletingPreferences(): void
    {
        $manager = new OX_Plugin_PreferenceUpgrade_TestManager();
        $manager->registerResult = false;

        $this->assertFalse((bool) $this->createUpgrader($manager)->_upgradePreferences());
        $this->assertEquals(['register'], array_column($manager->calls, 0));
    }

    public function testRemovalFailureIsReturned(): void
    {
        $this->storePreference('obsolete');
        $manager = new OX_Plugin_PreferenceUpgrade_TestManager();
        $manager->unregisterResult = false;

        $this->assertFalse((bool) $this->createUpgrader($manager)->_upgradePreferences());
        $this->assertEquals(['register', 'unregister'], array_column($manager->calls, 0));
        $this->assertEquals([['name' => 'obsolete']], $manager->calls[1][2]);
    }

    public function testEmptyPreferenceBatchesSucceed(): void
    {
        $manager = new OX_Plugin_PreferenceUpgrade_TestManager();
        $upgrader = $this->createUpgrader($manager);
        $upgrader->aComponentGroup['install']['conf']['preferences'] = [];

        $this->assertTrue((bool) $upgrader->_upgradePreferences());
        $this->assertEquals([
            ['register', 'testPreferenceUpgrade', []],
            ['unregister', 'testPreferenceUpgrade', []],
        ], $manager->calls);
    }
}
