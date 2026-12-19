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

/**
 * Tests for OA_DB_Sql class.
 *
 * @package    OpenXDB
 * @subpackage TestSuite
 */

namespace RV\Tests\Integration\OA\DB;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_DB_Sql;
use OA_DB;

require_once MAX_PATH . '/lib/OA/DB/Sql.php';

#[Group('tbl')]
class SqlTest extends TestCase
{
    public function testSqlForInsert(): void
    {
        $sql = OA_DB_Sql::sqlForInsert('zones', ['zonetype' => 1, 'name' => "120x72"]);
        $oDbh = OA_DB::singleton();
        $table = $oDbh->quoteIdentifier($GLOBALS['_MAX']['CONF']['table']['prefix'] . 'zones', true);
        $this->assertEquals("INSERT INTO {$table} (zonetype,name) VALUES (1,'120x72')", $sql);
    }
}
