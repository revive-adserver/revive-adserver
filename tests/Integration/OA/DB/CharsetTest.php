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

namespace RV\Tests\Integration\OA\DB;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_DB;
use OA_DB_Charset;

require_once RV_PATH . '/lib/RV.php';
require_once MAX_PATH . '/lib/OA.php';
require_once MAX_PATH . '/lib/OA/DB/Charset.php';
/**
 * A class for testing the OA_DB_Charset class.
 *
 * @package    OpenXDB
 * @subpackage TestSuite
 */
#[Group('db')]
class CharsetTest extends TestCase
{
    public function testMySQL(): void
    {
        $oDbh = OA_DB::singleton();

        if ($oDbh->dbsyntax !== 'mysql' && $oDbh->dbsyntax !== 'mysqli') {
            $this->markTestSkipped('The test needs MySQL');
        }

        $oDbc = OA_DB_Charset::factory($oDbh);
        $this->assertTrue((bool) $oDbc);

        $aVersion = $oDbh->getServerVersion();
        if (version_compare($aVersion['native'], '4.1.2', '<')) {
            return;
        }

        $this->assertTrue((bool) $oDbc->oDbh);

        //TODO: set the charset during database creation.
        //      Currently the character_set_server from my.ini
        //      is used as default during creation and the result
        //      of getDatabaseCharset() also depends on that value.
        //$this->assertEqual($oDbc->getDatabaseCharset(), 'utf8');

        $this->assertTrue((bool) $oDbc->getDatabaseCharset());
        $this->assertTrue((bool) $oDbc->getClientCharset());

        foreach (['utf8', 'latin1', 'utf8mb4', 'cp1251'] as $charset) {
            $this->assertTrue((bool) $oDbc->setClientCharset($charset));
            $this->assertEquals($oDbc->getClientCharset(), $charset);
        }

        $this->assertEquals($oDbc->getDatabaseCharset(), $oDbc->getConfigurationValue());
    }

    public function testPgSQL(): void
    {
        $oDbh = OA_DB::singleton();

        if ($oDbh->dbsyntax !== 'pgsql') {
            $this->markTestSkipped('The test needs PostgreSQL');
        }

        $oDbc = OA_DB_Charset::factory($oDbh);
        $this->assertTrue((bool) $oDbc);

        $this->assertTrue((bool) $oDbc->oDbh);
        $this->assertEquals('UTF8', $oDbc->getDatabaseCharset());
        $this->assertEquals('UTF8', $oDbc->getClientCharset());

        foreach (['LATIN1', 'UTF8', 'SJIS'] as $charset) {
            $this->assertTrue((bool) $oDbc->setClientCharset($charset));
            $this->assertEquals($oDbc->getClientCharset(), $charset);
        }

        $this->assertEquals($oDbc->getDatabaseCharset(), $oDbc->getConfigurationValue());
    }
}
