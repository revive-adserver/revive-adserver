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

namespace RV\Tests\Unit\RV;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RV;
use RV\Sync;

/**
 * A class for testing the RV\Sync class.
 *
 * @package    Revive Adserver
 * @subpackage TestSuite
 */
#[Group('cor')]
class SyncCorTest extends TestCase
{
    /**
     * A method to test the getConfigVersion() method.
     */
    public function testGetConfigVersion(): void
    {
        // Prepare sample ascending versions
        $aVersions = [
            'v2.3.32-beta-rc10' => 2332.110,
            '2.3.32-beta-rc11' => 2332.111,
            'v2.3.32-beta' => 2332.200,
            '2.3.33-beta-rc1' => 2333.101,
            'v2.3.33-beta' => 2333.200,
            '2.4.0-rc1' => 2400.301,
            '2.4.0-RC1' => 2400.301, // The plugin framework uses uppercase
            'v2.4.0-rc2' => 2400.302,
            'v2.4.0-RC2' => 2400.302, // The plugin framework uses uppercase
            '2.4.0' => 2400.400,
            'v2.4.0-stable' => 2400.400,
            '2.5.0-dev' => 2499.999,

            '2.5.99-dev-custom' => 2598.999,
            '2.6.0-beta-rc2-custom' => 2600.102,
            '2.6.0-beta-custom' => 2600.200,
            '2.6.0-rc57-custom' => 2600.357,
            '2.6.0-custom' => 2600.400,

            'foo' => false,
        ];

        foreach ($aVersions as $version => $config_version) {
            $this->assertEquals(Sync::getConfigVersion($version), $config_version);
        }
    }

    public function testGetConfigVersionPreReleases(): void
    {
        // Sample ascending versions, mixing legacy and current pre-release naming
        $aVersions = [
            '6.2.0-dev' => 6199.999,
            '6.2.0-alpha' => 6200.000,
            'v6.2.0-alpha1' => 6200.001,
            '6.2.0-alpha2' => 6200.002,
            '6.2.0-beta-rc1' => 6200.101,
            '6.2.0-beta-rc2' => 6200.102,
            '6.2.0-beta' => 6200.200,
            '6.2.0-beta1' => 6200.201,
            '6.2.0-BETA2' => 6200.202,
            '6.2.0-beta10-custom' => 6200.210,
            '6.2.0-rc1' => 6200.301,
            '6.2.0-rc2' => 6200.302,
            '6.2.0' => 6200.400,
            '6.2.1-alpha1' => 6201.001,
        ];

        $previous = null;
        foreach ($aVersions as $version => $config_version) {
            $result = Sync::getConfigVersion($version);
            $this->assertEquals($config_version, $result, "{$version}: %s");

            // Ensure the ordering is consistent with version_compare()
            $normalized = RV::stripVersion(strtolower($version), ['dev']);
            if (null !== $previous) {
                $this->assertTrue($result > $previous, "{$version} should be greater than the previous version");
                $this->assertTrue(version_compare($normalized, $previousNormalized) > 0, "{$version} should be greater than {$previousNormalized} using version_compare");
            }
            $previous = $result;
            $previousNormalized = $normalized;
        }
    }
    public function testNormalizeCachedUpdates(): void
    {
        $release = ['config_version' => '6100.400', 'security_fix' => 1];
        $this->assertEquals([], Sync::normalizeUpdates(false));
        $this->assertEquals([], Sync::normalizeUpdates([]));
        $this->assertEquals([$release], Sync::normalizeUpdates($release));
        $this->assertEquals([$release, $release], Sync::normalizeUpdates([$release, $release]));
    }

}
