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

namespace RV\Tests\Integration\OA\Upgrade;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use OA_Upgrade;
use OA_DB_UpgradeAuditor;
use OA_UpgradeAuditor;
use OA_UpgradeLogger;
use OA_UpgradePackageParser;
use OA_Version_Controller;
use OA_DB_Upgrade;
use OA_Dal_ApplicationVariables;
use OA_DB_Charset;
use stdClass;
use OA_DB;
use OA_Dal;
use ReflectionMethod;
use RV\Manager\PasswordManager;
use OA_Preferences;
use DataGenerator;

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/lib/OA/Upgrade/VersionController.php';
require_once MAX_PATH . '/lib/OA/Upgrade/DB_Upgrade.php';
require_once MAX_PATH . '/lib/OA/Upgrade/UpgradePackageParser.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the OpenX Upgrade class.
 *
 * @package    OpenX Upgrade
 * @subpackage TestSuite
 */
#[Group('up')]
class UpgradeTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function test_versionCompare(): void
    {
        $aFiles[] = '2.3.32-beta-rc2';
        $aFiles[] = '2.3.32-beta-rc5';
        $aFiles[] = '2.3.32-beta-rc10';
        $aFiles[] = '2.3.32-beta-rc21';
        $aFiles[] = '2.3.32-beta';
        $aFiles[] = '2.3.32';
        $aFiles[] = '2.3.33-dev';
        $aFiles[] = '2.3.33-alpha';
        $aFiles[] = '2.3.33-beta-rc1';
        $aFiles[] = '2.3.33-beta-rc2';
        $aFiles[] = '2.3.33-beta';
        $aFiles[] = '2.3.33';
        $aFiles[] = '2.4.0-dev';
        $aFiles[] = '2.4.0-alpha';
        $aFiles[] = '2.4.0-beta';
        $aFiles[] = '2.4.0';
        $aFiles[] = '2.4.1-dev';
        $aFiles[] = '2.4.1-alpha';
        $aFiles[] = '2.4.1-beta-rc1';
        $aFiles[] = '2.4.1-beta-rc2';
        $aFiles[] = '2.4.1-beta';
        //$aFiles[] = '2.4.1-rc1';  // THIS FAILS
        $aFiles[] = '2.4.1-RC1';
        $aFiles[] = '2.4.1';
        $aFiles[] = '2.5.5';
        $aFiles[] = '2.5.50-dev';
        $aFiles[] = '2.5.50-beta-rc1';
        $aFiles[] = '2.5.50';
        $aFiles[] = '2.5.51-beta-rc1';
        $aFiles[] = '2.5.51-beta';
        $aFiles[] = '2.5.51-beta1';
        $aFiles[] = '2.5.51-beta2';
        $aFiles[] = '2.5.51-rc1';
        $aFiles[] = '2.5.51';
        $aFiles[] = '2.5.52-dev';
        $aFiles[] = '2.5.52-alpha';
        $aFiles[] = '2.5.52-alpha1';
        $aFiles[] = '2.5.52-alpha2';
        $aFiles[] = '2.5.52-beta1';
        $aFiles[] = '2.5.52-beta10';
        $aFiles[] = '2.5.52-rc1';
        $aFiles[] = '2.5.52-rc10';
        $aFiles[] = '2.5.52';

        $count = count($aFiles);

        for ($prevIdx = 0;$prevIdx < $count;$prevIdx++) {
            for ($curIdx = 0;$curIdx < $count;$curIdx++) {
                $result = version_compare($aFiles[$prevIdx], $aFiles[$curIdx]);
                if ($prevIdx < $curIdx) {
                    $this->assertTrue($result < 0, 'should upgrade: prev : ' . $aFiles[$prevIdx] . ' / curr: ' . $aFiles[$curIdx]);
                } elseif ($prevIdx > $curIdx) {
                    $this->assertTrue($result > 0, 'should not upgrade: prev : ' . $aFiles[$prevIdx] . ' / curr: ' . $aFiles[$curIdx]);
                } elseif ($curIdx == $prevIdx) {
                    $this->assertTrue($result == 0, 'should be current: prev : ' . $aFiles[$prevIdx] . ' / curr: ' . $aFiles[$curIdx]);
                }
            }
        }
    }

    public function _writeUpgradePackagesArray()
    {
        global $readPath, $writeFile;
        $readPath = MAX_PATH . '/lib/OA/Upgrade/tests/data/changes';
        $writeFile = MAX_PATH . '/var/openads_upgrade_array.txt';
        include MAX_PATH . '/scripts/upgrade/buildPackagesArray.php';
        $this->assertTrue(file_exists($writeFile), 'array file was not written');
        return $aVersions;
    }

    //    function _readUpgradePackagesArray()
    //    {
    //        global $readPath, $writeFile;
    //
    //        $this->assertTrue(file_exists($writeFile),'array file not found');
    //        $array = file_get_contents($writeFile);
    //        $aVersions = unserialize($array);
    //        $this->assertIsA($aVersions,'array','aVersions is not an array');
    //        return $aVersions;
    //    }

    public function test_writeUpgradePackagesArray(): void
    {
        $aVersions = $this->_writeUpgradePackagesArray();

        $this->assertEquals(1, count($aVersions), '');
        $this->assertEquals(2, count($aVersions[2]), '');
        $this->assertEquals(2, count($aVersions[2][3]), '');

        $this->assertEquals(2, count($aVersions[2][3][32]), '');
        $this->assertEquals(1, count($aVersions[2][3][32]['-beta']), '');
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aVersions[2][3][32]['-beta']['file'], '');
        $this->assertEquals(4, count($aVersions[2][3][32]['-beta-rc']), '');
        $this->assertEquals(1, count($aVersions[2][3][32]['-beta-rc'][2]), '');
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc2.xml', $aVersions[2][3][32]['-beta-rc'][2]['file'], '');
        $this->assertEquals(1, count($aVersions[2][3][32]['-beta-rc'][5]), '');
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc5.xml', $aVersions[2][3][32]['-beta-rc'][5]['file'], '');
        $this->assertEquals(1, count($aVersions[2][3][32]['-beta-rc'][10]), '');
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aVersions[2][3][32]['-beta-rc'][10]['file'], '');
        $this->assertEquals(1, count($aVersions[2][3][32]['-beta-rc'][21]), '');
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aVersions[2][3][32]['-beta-rc'][21]['file'], '');

        $this->assertEquals(2, count($aVersions[2][3][33]), '');
        $this->assertEquals(1, count($aVersions[2][3][33]['-beta']), '');
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aVersions[2][3][33]['-beta']['file'], '');
        $this->assertEquals(2, count($aVersions[2][3][33]['-beta-rc']), '');
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aVersions[2][3][33]['-beta-rc'][1]['file'], '');
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aVersions[2][3][33]['-beta-rc'][2]['file'], '');

        $this->assertEquals(2, count($aVersions[2][4]), '');
        $this->assertEquals(1, count($aVersions[2][4][0]), '');
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aVersions[2][4][0]['file'], '');
        $this->assertEquals(2, count($aVersions[2][4][1]), '');
        $this->assertEquals(2, count($aVersions[2][4][1]['-rc']), '');
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aVersions[2][4][1]['-rc'][1]['file'], '');
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aVersions[2][4][1]['-rc'][5]['file'], '');
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aVersions[2][4][1]['file'], '');
    }

    public function test_getUpgradePackagesListPreReleases(): void
    {
        global $readPath, $writeFile;

        // Other tests rely on these globals
        $oldReadPath = $readPath;
        $oldWriteFile = $writeFile;

        $readPath = MAX_PATH . '/var/test_upgrade_changes_' . uniqid();
        $writeFile = $readPath . '/openads_upgrade_array.txt';
        mkdir($readPath);

        $aPackages = [
            'openads_upgrade_6.0.0-beta-rc1.xml',
            'openads_upgrade_6.0.0.xml',
            'openads_upgrade_6.1.0-alpha.xml',
            'openads_upgrade_6.1.0-beta.xml',
            'openads_upgrade_6.2.0-alpha1.xml',
            'openads_upgrade_6.2.0-alpha2.xml',
            'openads_upgrade_6.2.0-beta1.xml',
            'openads_upgrade_6.2.0-beta10.xml',
            'openads_upgrade_6.2.0-beta2.xml',
            'openads_upgrade_6.2.0-rc1.xml',
            'openads_upgrade_6.2.0.xml',
        ];
        foreach ($aPackages as $file) {
            touch($readPath . '/' . $file);
        }

        try {
            include MAX_PATH . '/scripts/upgrade/buildPackagesArray.php';
        } finally {
            foreach (glob($readPath . '/*') as $file) {
                unlink($file);
            }
            rmdir($readPath);
            $readPath = $oldReadPath;
            $writeFile = $oldWriteFile;
        }

        $this->assertEquals('openads_upgrade_6.0.0-beta-rc1.xml', $aVersions[6][0][0]['-beta-rc'][1]['file']);
        $this->assertEquals('openads_upgrade_6.0.0.xml', $aVersions[6][0][0]['file']);
        $this->assertEquals('openads_upgrade_6.1.0-alpha.xml', $aVersions[6][1][0]['-alpha']['file']);
        $this->assertEquals('openads_upgrade_6.1.0-beta.xml', $aVersions[6][1][0]['-beta']['file']);
        $this->assertEquals('openads_upgrade_6.2.0-alpha1.xml', $aVersions[6][2][0]['-alpha'][1]['file']);
        $this->assertEquals('openads_upgrade_6.2.0-beta10.xml', $aVersions[6][2][0]['-beta'][10]['file']);
        $this->assertEquals('openads_upgrade_6.2.0-rc1.xml', $aVersions[6][2][0]['-rc'][1]['file']);

        $oUpgrade = new OA_Upgrade();

        $aExpected = [
            'openads_upgrade_6.1.0-alpha.xml',
            'openads_upgrade_6.1.0-beta.xml',
            'openads_upgrade_6.2.0-alpha1.xml',
            'openads_upgrade_6.2.0-alpha2.xml',
            'openads_upgrade_6.2.0-beta1.xml',
            'openads_upgrade_6.2.0-beta2.xml',
            'openads_upgrade_6.2.0-beta10.xml',
            'openads_upgrade_6.2.0-rc1.xml',
            'openads_upgrade_6.2.0.xml',
        ];
        $this->assertEquals($aExpected, $oUpgrade->getUpgradePackageList('6.0.0', $aVersions));
        $this->assertEquals($oUpgrade->getUpgradePackageList('6.0.0-beta', $aVersions), array_merge(['openads_upgrade_6.0.0.xml'], $aExpected));
        $this->assertEquals($oUpgrade->getUpgradePackageList('6.2.0-alpha1', $aVersions), array_slice($aExpected, 3));
        $this->assertEquals($oUpgrade->getUpgradePackageList('6.2.0-beta2-custom', $aVersions), array_slice($aExpected, 6));
        $this->assertEquals($oUpgrade->getUpgradePackageList('6.2.0-beta3', $aVersions), array_slice($aExpected, 6));
        $this->assertEquals(['openads_upgrade_6.2.0.xml'], $oUpgrade->getUpgradePackageList('6.2.0-rc1', $aVersions));
        $this->assertEquals([], $oUpgrade->getUpgradePackageList('6.2.0', $aVersions));

        // Development versions come before the packages of the same version
        $this->assertEquals(array_slice($aExpected, 2), $oUpgrade->getUpgradePackageList('6.2.0-dev', $aVersions));
        $this->assertEquals(array_slice($aExpected, 2), $oUpgrade->getUpgradePackageList('6.1.1-dev', $aVersions));
        $this->assertEquals(array_slice($aExpected, 8), $oUpgrade->getUpgradePackageList('6.2.0-rc1-dev', $aVersions));
    }

    /**
     * the given version is tested against an array of available upgrade versions
     * only relevant upgrade versions should be returned
     * they MUST be returned in order
     *
     */
    public function test_getUpgradePackagesList(): void
    {
        global $writeFile;

        // The array of the test packages, which test_writeUpgradePackagesArray()
        // also writes
        $this->_writeUpgradePackagesArray();

        $oUpgrade = new OA_Upgrade();

        $aVersions = $oUpgrade->_readUpgradePackagesArray($writeFile);

        $verPrev = '2.3.32-beta-rc1';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(12, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc2.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc5.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[9]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[10]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[11]);

        $verPrev = '2.3.32-beta-rc2';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(11, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc5.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[9]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[10]);

        $verPrev = '2.3.32-beta-rc3';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(11, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc5.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[9]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[10]);


        $verPrev = '2.3.32-beta-rc4';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(11, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc5.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[9]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[10]);

        $verPrev = '2.3.32-beta-rc5';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(10, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[9]);

        $verPrev = '2.3.32-beta-rc6';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(10, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[9]);


        $verPrev = '2.3.32-beta-rc7';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(10, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[9]);

        $verPrev = '2.3.32-beta-rc8';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(10, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[9]);

        $verPrev = '2.3.32-beta-rc9';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(10, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc10.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[8]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[9]);

        $verPrev = '2.3.32-beta-rc10';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(9, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[8]);

        $verPrev = '2.3.32-beta-rc20';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(9, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta-rc21.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[7]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[8]);

        $verPrev = '2.3.32-beta-rc21';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(8, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.32-beta.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[6]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[7]);

        $verPrev = '2.3.32-beta';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(7, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc1.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[5]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[6]);

        $verPrev = '2.3.33-beta-rc1';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(6, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.33-beta-rc2.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[4]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[5]);

        $verPrev = '2.3.33-beta-rc2';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(5, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.3.33-beta.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[3]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[4]);

        $verPrev = '2.3.33-beta';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(4, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.4.0.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[2]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[3]);

        $verPrev = '2.4.0';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(3, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.4.1-rc1.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[1]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[2]);

        $verPrev = '2.4.1-rc1';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(2, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.4.1-rc5.xml', $aFiles[0]);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[1]);

        $verPrev = '2.4.1-rc5';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(1, count($aFiles), $verPrev);
        $this->assertEquals('openads_upgrade_2.4.1.xml', $aFiles[0]);

        $verPrev = '2.4.1';
        $aFiles = $oUpgrade->getUpgradePackageList($verPrev, $aVersions);
        $this->assertEquals(0, count($aFiles), $verPrev);

        if (file_exists($writeFile)) {
            unlink($writeFile);
        }
    }

    public function test_runScript(): void
    {
        $oUpgrade = new OA_Upgrade();
        $oUpgrade->upgradePath = MAX_PATH . '/lib/OA/Upgrade/tests/data/';
        $this->assertTrue((bool) $oUpgrade->runScript('prescript_openads_upgrade_1_to_2.php'));
    }

    public function test_doBackups_and_pickupNoBackupsFile(): void
    {
        $oUpgrade = new OA_Upgrade();
        if (file_exists($oUpgrade->nobackupsFile)) {
            unlink($oUpgrade->nobackupsFile);
        }
        copy(MAX_PATH . '/lib/OA/Upgrade/tests/data/NOBACKUPS', $oUpgrade->nobackupsFile);

        $this->assertFalse((bool) $oUpgrade->_doBackups(), 'nobackups file wrongly detected');

        $this->assertTrue((bool) $oUpgrade->_pickupNoBackupsFile(), 'failed to pickup up nobackups file');
        $this->assertFalse(file_exists($oUpgrade->nobackupsFile), 'nobackups file not removed');
    }

    public function test_writeRecoveryFile(): void
    {
        $oUpgrade = new OA_Upgrade();
        $oUpgrade->_pickupRecoveryFile();

        $oUpgrade->oAuditor->oDBAuditor = $this->createPartialMock(OA_DB_UpgradeAuditor::class, ['logAuditAction']);

        for ($i = 1; $i < 4; $i++) {
            $oUpgrade->oAuditor->oDBAuditor->auditId = $i;
            $oUpgrade->package_file = "openads_upgrade_0.0.0{$i}-beta";
            $this->assertTrue((bool) $oUpgrade->_writeRecoveryFile(), 'failed to write recovery file');
        }
    }

    public function test_seekRecoveryFile(): void
    {
        $oUpgrade = new OA_Upgrade();

        $oUpgrade->_pickupRecoveryFile();
        $this->test_writeRecoveryFile();
        $aResult = $oUpgrade->seekRecoveryFile();
        $this->assertIsArray($aResult, 'failed to find recovery file');

        for ($i = 1; $i < 4; $i++) {
            $this->assertEquals($i, $aResult[$i - 1]['auditId'], 'error in recovery array: auditId');
            $this->assertEquals("openads_upgrade_0.0.0{$i}-beta", $aResult[$i - 1]['package'], 'error in recovery array: package');
            $this->assertTrue(isset($aResult[$i - 1]['updated']), 'error in recovery array: updated');
        }
    }

    public function test_pickupRecoveryFile(): void
    {
        $oUpgrade = new OA_Upgrade();
        $this->assertTrue((bool) $oUpgrade->_pickupRecoveryFile(), 'failed to remove recovery file');
        $oUpgrade->_pickupRecoveryFile();
    }

    public function test_getOriginalApplicationVersion(): void
    {
        $oUpgrade = new OA_Upgrade();
        $oUpgrade->oAuditor = $this->createPartialMock(OA_UpgradeAuditor::class, ['queryAuditByUpgradeId', "getUpgradeActionId"]);

        $oUpgrade->oAuditor->method('getUpgradeActionId')->willReturnOnConsecutiveCalls(1, 2, 3);
        $this->assertTrue((bool) $oUpgrade->_writeRecoveryFile(), 'failed to write recovery file');
        $this->assertTrue((bool) $oUpgrade->_writeRecoveryFile(), 'failed to write recovery file');
        $this->assertTrue((bool) $oUpgrade->_writeRecoveryFile(), 'failed to write recovery file');

        $aAudit = [0 => ['upgrade_action_id' => 1,
            'upgrade_name' => 'openads_upgrade_2.0.11_to_2.3.0',
            'version_to' => '2.3.0',
            'version_from' => '2.0.11',
        ]];
        $oUpgrade->oAuditor->method('queryAuditByUpgradeId')->willReturn($aAudit);

        $this->assertEquals('2.0.11', $oUpgrade->getOriginalApplicationVersion());

        $oUpgrade->_pickupRecoveryFile();
    }

    public function testGetPostUpgradeTasks(): void
    {
        // create upgrade file
        $oUpgrade = new OA_Upgrade();
        $oUpgrade->addPostUpgradeTask('Test_1');
        $oUpgrade->addPostUpgradeTask('Test_2');
        $oUpgrade->addPostUpgradeTask('Test_3');
        $this->assertTrue((bool) $oUpgrade->_writePostUpgradeTasksFile());

        $result = $oUpgrade->getPostUpgradeTasks();
        $this->assertEquals(['Test_1', 'Test_2', 'Test_3'], $result);

        // clean upgrade file
        $this->assertTrue((bool) $oUpgrade->pickupPostUpgradeTasksFile());
    }


    public function testRunPostUpgradeTask(): void
    {
        $oUpgrade = new OA_Upgrade();
        $oUpgrade->upgradePath = MAX_PATH . '/lib/OA/Upgrade/tests/data/';


        $file = $oUpgrade->upgradePath . 'tasks/openads_upgrade_task_Test_1.php';
        $oLogger1 = $this->createPartialMock(OA_UpgradeLogger::class, ['logError', 'logOnly']);
        $oLogger1->expects($this->once())->method('logError')->with('Error from Test_1');
        $this->expectCalls($oLogger1, 'logOnly', [[['attempting to include file ' . $file]], [['Message from Test_1']], [['executed file ' . $file]]]);
        $oUpgrade->oLogger = $oLogger1;
        $result = $oUpgrade->runPostUpgradeTask('Test_1');
        $expected = [
            'task' => 'Test_1',
            'file' => $file,
            'result' => 'Result from Test_1',
            'errors' => ['Error from Test_1']];
        $this->assertEquals($expected, $result);

        $file = $oUpgrade->upgradePath . 'tasks/openads_upgrade_task_Test_2.php';
        $oLogger2 = $this->createPartialMock(OA_UpgradeLogger::class, ['logError', 'logOnly']);
        $oLogger2->expects($this->never())->method('logError');
        $this->expectCalls($oLogger2, 'logOnly', [[['attempting to include file ' . $file]], [['Message from Test_2']], [['executed file ' . $file]]]);
        $oUpgrade->oLogger = $oLogger2;
        $result = $oUpgrade->runPostUpgradeTask('Test_2');
        $expected = [
            'task' => 'Test_2',
            'file' => $file,
            'result' => 'Result from Test_2',
            'errors' => []];
        $this->assertEquals($expected, $result);

        $file = $oUpgrade->upgradePath . 'tasks/openads_upgrade_task_Test_3.php';
        $oLogger3 = $this->createPartialMock(OA_UpgradeLogger::class, ['logError', 'logOnly']);
        $oLogger3->expects($this->once())->method('logError')->with('Error from Test_3');
        $this->expectCalls($oLogger3, 'logOnly', [[['attempting to include file ' . $file]], [['executed file ' . $file]]]);
        $oUpgrade->oLogger = $oLogger3;
        $result = $oUpgrade->runPostUpgradeTask('Test_3');
        $expected = [
            'task' => 'Test_3',
            'file' => $oUpgrade->upgradePath . 'tasks/openads_upgrade_task_Test_3.php',
            'result' => null,
            'errors' => ['Error from Test_3']];
        $this->assertEquals($expected, $result);
    }

    public function test_createEmptyVarFile(): void
    {
        $oUpgrade = new OA_Upgrade();
        $this->assertTrue((bool) $oUpgrade->_createEmptyVarFile('TESTEMPTYVARFILE'), 'TESTEMPTYVARFILE');
        $this->assertTrue(file_exists(MAX_PATH . '/var/TESTEMPTYVARFILE'), '');
        if (file_exists(MAX_PATH . '/var/TESTEMPTYVARFILE')) {
            @unlink(MAX_PATH . '/var/TESTEMPTYVARFILE');
        }
    }

    public function test_parseUpgradePackageFile(): void
    {
        $oUpgrade = new OA_Upgrade();

        $aExpected = [];
        $aExpected['db_pkgs'] = [];
        $aExpected['name'] = 'Openads';
        $aExpected['creationDate'] = '2007-01-01';
        $aExpected['author'] = 'Test Author';

        $oUpgrade->oParser = $this->createPartialMock(OA_UpgradePackageParser::class, ['setInputFile', 'parse']);
        $oUpgrade->oParser->expects($this->once())->method('setInputFile')->willReturn(true);
        $oUpgrade->oParser->expects($this->once())->method('parse')->willReturn($aExpected);

        $this->assertTrue((bool) $oUpgrade->_parseUpgradePackageFile('test_file'), 'upgrade package parse method failed');
    }

    public function test_upgradeSchemasPass(): void
    {
        $oUpgrade = new OA_Upgrade();

        $oUpgrade->oVersioner = $this->createPartialMock(OA_Version_Controller::class, ['getSchemaVersion', 'putSchemaVersion']);
        $oUpgrade->oVersioner->expects($this->once())->method('getSchemaVersion')->willReturn(1);
        $oUpgrade->oVersioner->expects($this->once())->method('putSchemaVersion')->willReturn(null);

        $oUpgrade->oDBUpgrader = $this->createPartialMock(OA_DB_Upgrade::class, ['upgrade', 'init']);
        $oUpgrade->oDBUpgrader->expects($this->exactly(2))->method('upgrade')->willReturn(true);
        $oUpgrade->oDBUpgrader->expects($this->exactly(2))->method('init')->willReturn(true);

        $oUpgrade->oAuditor->oDBAuditor = $this->createPartialMock(OA_DB_UpgradeAuditor::class, ['logAuditAction']);
        $oUpgrade->oAuditor->oDBAuditor->method('logAuditAction')->willReturn(true);

        $oUpgrade->aDBPackages = [0 => ['version' => '2', 'schema' => 'test_tables', 'files' => '']];

        $this->assertTrue((bool) $oUpgrade->upgradeSchemas(), 'schema upgrade method failed');
        $this->assertEquals(1, $oUpgrade->versionInitialSchema['test_tables'], 'error setting initial schema version');
    }

    public function test_upgradeSchemasFail(): void
    {
        $oUpgrade = new OA_Upgrade();

        $oUpgrade->oVersioner = $this->createPartialMock(OA_Version_Controller::class, ['getSchemaVersion', 'putSchemaVersion']);
        $this->expectCalls($oUpgrade->oVersioner, 'getSchemaVersion', [[null, 1]]);
        $oUpgrade->oVersioner->expects($this->never())->method('putSchemaVersion')->willReturn(null);

        $oUpgrade->oDBUpgrader = $this->createPartialMock(OA_DB_Upgrade::class, ['init', 'upgrade', 'rollback', 'prepPrescript']);
        $oUpgrade->oDBUpgrader->expects($this->once())->method('init')->willReturn(true);
        $oUpgrade->oDBUpgrader->expects($this->never())->method('prepPrescript')->willReturn(true);
        $oUpgrade->oDBUpgrader->expects($this->once())->method('upgrade')->willReturn(false);

        $oUpgrade->oAuditor->oDBAuditor = $this->createPartialMock(OA_DB_UpgradeAuditor::class, ['logAuditAction']);
        $oUpgrade->oAuditor->oDBAuditor->method('logAuditAction')->willReturn(true);

        $oUpgrade->aDBPackages = [0 => ['version' => '2', 'schema' => 'test_tables', 'files' => '']];

        $this->assertFalse((bool) $oUpgrade->upgradeSchemas(), 'schema upgrade method failed (testing failure.  it was supposed to fail and it didn\'t)');

        $this->assertEquals(1, $oUpgrade->versionInitialSchema['test_tables'], 'error setting initial schema version');
    }

    public function test_upgradeExecute(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function test_upgradeCharset(): void
    {
        $aCharsetConf = $GLOBALS['_MAX']['CONF']['databaseCharset'];

        $oUpgrade = new OA_Upgrade();
        $oUpgrade->initDatabaseConnection();

        $oLogger = $this->createMock(OA_UpgradeLogger::class);
        $oLogger->expects($this->once())->method('logWarning')->with($this->stringContains('LATIN1'));
        $oUpgrade->oLogger = $oLogger;

        $upgradeCharset = new ReflectionMethod($oUpgrade, 'upgradeCharset');

        try {
            // Not set: detected, and never left empty
            $GLOBALS['_MAX']['CONF']['databaseCharset'] = ['checkComplete' => true, 'clientCharset' => ''];
            $upgradeCharset->invoke($oUpgrade);
            $aCharset = $oUpgrade->initDatabaseParameters([])['databaseCharset'];
            $this->assertTrue($aCharset['checkComplete']);
            $this->assertStringStartsWith('utf8', strtolower($aCharset['clientCharset']));
            // Or it would never be written to the configuration file
            $this->assertSame('', $GLOBALS['_MAX']['CONF']['databaseCharset']['clientCharset']);

            // Set to something else: kept, with a warning
            $GLOBALS['_MAX']['CONF']['databaseCharset']['clientCharset'] = 'LATIN1';
            $upgradeCharset->invoke($oUpgrade);
            $this->assertEquals('LATIN1', $GLOBALS['_MAX']['CONF']['databaseCharset']['clientCharset']);
        } finally {
            $GLOBALS['_MAX']['CONF']['databaseCharset'] = $aCharsetConf;
            OA_DB::setCharset($oUpgrade->oDbh);
        }
    }

    public function test_checkDataCharset(): void
    {
        $aCharsetConf = $GLOBALS['_MAX']['CONF']['databaseCharset'];

        $oUpgrade = new OA_Upgrade();
        $oUpgrade->initDatabaseConnection();
        $prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        $addClient = static function (string $name) use ($oUpgrade, $prefix): void {
            $doClients = OA_Dal::factoryDO('clients');
            $doClients->clientname = $name;
            DataGenerator::generateOne($doClients);
        };

        try {
            $GLOBALS['_MAX']['CONF']['databaseCharset'] = ['checkComplete' => true, 'clientCharset' => 'utf8'];

            $this->assertNull($oUpgrade->checkDataCharset());

            $addClient('Perché');
            $this->assertNull($oUpgrade->checkDataCharset());

            // Everything encoded twice
            $oUpgrade->oDbh->exec("UPDATE {$prefix}clients SET clientname = 'PerchÃ©'");
            $aCheck = $oUpgrade->checkDataCharset();
            $this->assertSame(OA_DB_Charset::DATA_WRONG, $aCheck['status']);
            $this->assertSame('latin1', strtolower($aCheck['suggestion']));
            $this->assertSame(['PerchÃ©'], $aCheck['samples']);

            // Fixed when upgrading. The configuration in memory is changed only when saving it
            $upgradeCharset = new ReflectionMethod($oUpgrade, 'upgradeCharset');
            $upgradeCharset->invoke($oUpgrade);
            $this->assertSame('latin1', strtolower($oUpgrade->initDatabaseParameters([])['databaseCharset']['clientCharset']));
            $this->assertSame('utf8', $GLOBALS['_MAX']['CONF']['databaseCharset']['clientCharset']);
            $this->assertSame('Perché', $oUpgrade->oDbh->queryOne("SELECT clientname FROM {$prefix}clients"));

            // Just some of it
            OA_DB::setCharset($oUpgrade->oDbh);
            $addClient('Müller');
            $aCheck = $oUpgrade->checkDataCharset();
            $this->assertSame(OA_DB_Charset::DATA_MIXED, $aCheck['status']);
            $this->assertNull($aCheck['suggestion']);
            $this->assertSame(['PerchÃ©'], $aCheck['samples']);

            // Nothing to fix it with
            $upgradeCharset->invoke($oUpgrade);
            $this->assertSame('utf8', $oUpgrade->initDatabaseParameters([])['databaseCharset']['clientCharset']);
        } finally {
            $GLOBALS['_MAX']['CONF']['databaseCharset'] = $aCharsetConf;
            OA_DB::setCharset($oUpgrade->oDbh);
            DataGenerator::cleanUp(['clients']);
        }
    }

    public function test_upgradeClearsUpdateCacheAfterSuccess(): void
    {
        $originalCache = OA_Dal_ApplicationVariables::get('sync_cache');
        $originalTimestamp = OA_Dal_ApplicationVariables::get('sync_timestamp');
        OA_Dal_ApplicationVariables::set('sync_cache', serialize(['stale-update']));
        OA_Dal_ApplicationVariables::set('sync_timestamp', 123);

        $oUpgrade = new OA_UpgradeCacheTestDouble();
        $oUpgrade->oDbh = new stdClass();
        $oUpgrade->recoveryFile = sys_get_temp_dir() . '/revive-upgrade-recovery-' . uniqid();
        $oUpgrade->postTaskFile = sys_get_temp_dir() . '/revive-upgrade-tasks-' . uniqid();

        $this->assertTrue((bool) $oUpgrade->upgrade());
        $this->assertNull(OA_Dal_ApplicationVariables::get('sync_cache'));
        $this->assertNull(OA_Dal_ApplicationVariables::get('sync_timestamp'));

        if ($originalCache === null) {
            OA_Dal_ApplicationVariables::delete('sync_cache');
        } else {
            OA_Dal_ApplicationVariables::set('sync_cache', $originalCache);
        }
        if ($originalTimestamp === null) {
            OA_Dal_ApplicationVariables::delete('sync_timestamp');
        } else {
            OA_Dal_ApplicationVariables::set('sync_timestamp', $originalTimestamp);
        }
    }

    public function test_upgradePreservesUpdateCacheWhenUpgradeFails(): void
    {
        $originalCache = OA_Dal_ApplicationVariables::get('sync_cache');
        $originalTimestamp = OA_Dal_ApplicationVariables::get('sync_timestamp');
        OA_Dal_ApplicationVariables::set('sync_cache', serialize(['stale-update']));
        OA_Dal_ApplicationVariables::set('sync_timestamp', 123);

        $oUpgrade = new OA_UpgradeCacheTestDouble();
        $oUpgrade->oDbh = new stdClass();
        $oUpgrade->allowUpgrade = false;

        $this->assertFalse((bool) $oUpgrade->upgrade());
        $this->assertEquals(OA_Dal_ApplicationVariables::get('sync_cache'), serialize(['stale-update']));
        $this->assertEquals(123, OA_Dal_ApplicationVariables::get('sync_timestamp'));

        if ($originalCache === null) {
            OA_Dal_ApplicationVariables::delete('sync_cache');
        } else {
            OA_Dal_ApplicationVariables::set('sync_cache', $originalCache);
        }
        if ($originalTimestamp === null) {
            OA_Dal_ApplicationVariables::delete('sync_timestamp');
        } else {
            OA_Dal_ApplicationVariables::set('sync_timestamp', $originalTimestamp);
        }
    }

    public function test_recoverUpgrade(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function testPutAdmin(): void
    {
        try {
            $oUpgrade = new OA_Upgrade();

            // Prepare test data
            $aAdmin = [
                'email' => 'email@test.org',
                'name' => 'testadmin',
                'pword' => 'testpass',
                'language' => 'es',
            ];
            $aPrefs = [
                'timezone' => 'Europe/Madrid',
            ];

            // there shouldn't be admin account
            $adminAccountId = OA_Dal_ApplicationVariables::get('admin_account_id');
            $this->assertNull($adminAccountId);

            // create admin
            $result = $oUpgrade->putAdmin($aAdmin, $aPrefs);
            $this->assertTrue((bool) $result);

            // admin account is set
            $adminAccountId = OA_Dal_ApplicationVariables::get('admin_account_id');
            $this->assertNotNull($adminAccountId);

            $doAccount = OA_Dal::factoryDO('accounts');
            $doAccount->get($adminAccountId);
            $this->assertEquals(OA_ACCOUNT_ADMIN, $doAccount->account_type);
            $this->assertEquals('Administrator account', $doAccount->account_name);

            // user exists
            $doUser = OA_Dal::factoryDO('users');
            $doUserAssoc = OA_Dal::factoryDO('account_user_assoc');
            $doUserAssoc->account_id = $adminAccountId;
            $doUser->joinAdd($doUserAssoc);
            $doUser->find();
            $this->assertTrue((bool) $doUser->fetch());
            $this->assertEquals('Administrator', $doUser->contact_name);
            $this->assertEquals($doUser->email_address, $aAdmin['email']);
            $this->assertEquals($doUser->username, $aAdmin['name']);
            $this->assertTrue(PasswordManager::verifyPassword($aAdmin['pword'], $doUser->password));
            $this->assertEquals($doUser->language, $aAdmin['language']);

            // agency was created
            $doAgency = OA_Dal::factoryDO('agency');
            $doAccount = OA_Dal::factoryDO('accounts');
            $doAccount->account_id = $doUser->default_account_id;
            $doAgency->joinAdd($doAccount);
            $doAgency->find();
            $this->assertTrue((bool) $doAgency->fetch());
            $this->assertEquals('Default manager', $doAgency->name);
            $this->assertEquals($doAgency->email, $aAdmin['email']);
            $this->assertEquals(0, $doAgency->status);

            // Default preferences + custom timezone are set
            $oPreferences = new OA_Preferences();
            $aDefPrefs = $oPreferences->getPreferenceDefaults();
            $aExpected = [];
            foreach ($aDefPrefs as $name => $values) {
                $aExpected[$name] = $values['default'];
            }
            $aExpected['timezone'] = $aPrefs['timezone'];
            $aExpected['language'] = 'en'; //added by get admin account preferences

            $aAdminPreferences = OA_Preferences::loadAdminAccountPreferences(true);
            $this->assertEquals($aExpected, $aAdminPreferences);

        } finally {
            // Truncate the tables even when an assertion fails, for the next tests
            DataGenerator::cleanUp(['account_preference_assoc', 'preferences',
                'account_user_assoc', 'users', 'agency', 'accounts']);
            // remove admin_account_id from application variables
            OA_Dal_ApplicationVariables::delete('admin_account_id');
        }
    }


    public function test_rollbackPutAdmin(): void
    {
        $oUpgrade = new OA_UpgradeRollbackTestDouble();

        // Call putAdmin method
        $aAdmin = [
            'email' => 'email@test.org',
            'name' => 'testadmin',
            'pword' => 'testpass',
            'language' => 'es',
        ];
        $aPrefs = [
            'timezone' => 'Europe/Madrid',
        ];
        $oUpgrade->putAdmin($aAdmin, $aPrefs);

        // call rollback method
        $oUpgrade->_rollbackPutAdmin();

        // check tables
        $doPreferencesAssoc = OA_Dal::factoryDO('account_preference_assoc');
        $this->assertEquals([], $doPreferencesAssoc->getAll());
        $doPreferences = OA_Dal::factoryDO('preferences');
        $this->assertEquals([], $doPreferences->getAll());
        $doUserAssoc = OA_Dal::factoryDO('account_user_assoc');
        $this->assertEquals([], $doUserAssoc->getAll());
        $doUser = OA_Dal::factoryDO('users');
        $this->assertEquals([], $doUser->getAll());
        $doAgency = OA_Dal::factoryDO('agency');
        $this->assertEquals([], $doAgency->getAll());
        $doAccount = OA_Dal::factoryDO('accounts');
        $this->assertEquals([], $doAccount->getAll());
        // admin_account_id in appliation variables should be deleted
        $this->assertNull(OA_Dal_ApplicationVariables::get('admin_account_id'));
    }


    public function testCanUpgradeOrInstall(): void
    {
        // run once upgrade or install
        $oUpgrade = new OA_Upgrade();
        $firstResult = $oUpgrade->canUpgradeOrInstall();
        $existing_installation_status = $oUpgrade->existing_installation_status;
        $aPackageList = $oUpgrade->aPackageList;
        $aMessages = $oUpgrade->getMessages();
        $oUpgrade->oLogger->logClear();
        $oUpgrade->aPackageList = [];
        $oUpgrade->existing_installation_status = 235234;

        // run another one and check values
        $this->assertEquals($oUpgrade->canUpgradeOrInstall(), $firstResult);
        $this->assertEquals($oUpgrade->existing_installation_status, $existing_installation_status);
        $this->assertEquals($oUpgrade->aPackageList, $aPackageList);
        $this->assertEquals($oUpgrade->getMessages(), $aMessages);
    }
}
