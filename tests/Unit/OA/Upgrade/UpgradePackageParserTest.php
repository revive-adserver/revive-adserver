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

namespace RV\Tests\Unit\OA\Upgrade;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_UpgradePackageParser;

require_once MAX_PATH . '/lib/OA/Upgrade/UpgradePackageParser.php';
/**
 * A class for testing the OpenX Upgrade Package Parser class.
 *
 * @package    OpenX Upgrade
 * @subpackage TestSuite
 */
#[Group('up')]
class UpgradePackageParserTest extends TestCase
{
    public function test_parse(): void
    {
        $oParser = new OA_UpgradePackageParser();
        $testfile = 'openads_upgrade_1_to_2.xml';
        $testpath = MAX_PATH . '/lib/OA/Upgrade/tests/data/';

        $oParser->setInputFile($testpath . $testfile);
        $this->assertTrue((bool) $oParser->parse(), 'failed to parse input file');
        $aPackage = $oParser->aPackage;

        $this->assertIsArray($aPackage, 'problem with package array');
        $this->assertTrue(array_key_exists('db_pkgs', $aPackage), 'problem with package array: no db_pkgs element');
        $aDBPackages = $aPackage['db_pkgs'];
        $this->assertIsArray($aDBPackages, 'problem with db packages array');

        $this->assertEquals('Openads', $aPackage['name'], 'wrong value: name');
        $this->assertEquals('2007-01-01', $aPackage['creationDate'], 'wrong value: creationDate');
        $this->assertEquals('Test Author', $aPackage['author'], 'wrong value: author');
        $this->assertEquals('test@openads.org', $aPackage['authorEmail'], 'wrong value: authorEmail');
        $this->assertEquals('http://www.openx.org', $aPackage['authorUrl'], 'wrong value: authorUrl');
        $this->assertEquals('LICENSE.txt', $aPackage['license'], 'wrong value: license');
        $this->assertEquals('Openads Upgrade Test 1 to 2', $aPackage['description'], 'wrong value: description');
        $this->assertEquals('1', $aPackage['versionFrom'], 'wrong value: versionFrom');
        $this->assertEquals('2', $aPackage['versionTo'], 'wrong value: versionTo');
        $this->assertEquals('oa', $aPackage['product'], 'wrong value: product');

        $this->assertEquals('prescript_openads_upgrade_1_to_2.php', $aPackage['prescript'], 'wrong value: prescript');
        $this->assertEquals('postscript_openads_upgrade_1_to_2.php', $aPackage['postscript'], 'wrong value: postscript');


        $this->assertEquals('tables_core', $aDBPackages[0]['schema'], '');
        $this->assertEquals('2', $aDBPackages[0]['version'], '');
        $this->assertEquals('100', $aDBPackages[0]['stamp'], '');
        $this->assertEquals('prescript_tables_core_2.php', $aDBPackages[0]['prescript'], '');
        $this->assertEquals('postscript_tables_core_2.php', $aDBPackages[0]['postscript'], '');
        $this->assertEquals('schema_tables_core_2.xml', $aDBPackages[0]['files'][0], '');
        $this->assertEquals('changes_tables_core_2.xml', $aDBPackages[0]['files'][1], '');
        $this->assertEquals('migration_tables_core_2.php', $aDBPackages[0]['files'][2], '');
    }
}
