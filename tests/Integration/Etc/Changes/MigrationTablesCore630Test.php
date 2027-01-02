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

namespace RV\Tests\Integration\Etc\Changes;

use PEAR;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that migration 630 adds the tables of the login rate limiting
 */
#[Group('mig')]
class MigrationTablesCore630Test extends MigrationTestCase
{
    public function testAddTables(): void
    {
        $this->assertTrue($this->initDatabase(629, ['users']));

        $aTables = ['login_attempts' => 'login_attempt_id', 'login_blocks' => 'login_block_id'];

        foreach (array_keys($aTables) as $table) {
            $this->oDbh->exec('DROP TABLE IF EXISTS ' . $this->oDbh->quoteIdentifier($this->getPrefix() . $table, true));
        }

        $this->upgradeToVersion(630);

        foreach ($aTables as $table => $key) {
            $qTable = $this->oDbh->quoteIdentifier($this->getPrefix() . $table, true);
            $result = $this->oDbh->queryAll("SELECT {$key} FROM {$qTable}");
            $this->assertFalse(PEAR::isError($result));
            $this->assertSame([], $result);
        }
    }
}
