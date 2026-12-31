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

require_once MAX_PATH . '/etc/changes/tests/unit/MigrationTest.php';

/**
 * Tests that migration 630 adds the tables of the login rate limiting
 */
class Migration_630Test extends MigrationTest
{
    public function testAddTables(): void
    {
        $this->assertTrue($this->initDatabase(629, ['users']));

        $db = OA_DB::singleton();
        $prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        $aTables = ['login_attempts' => 'login_attempt_id', 'login_blocks' => 'login_block_id'];

        foreach (array_keys($aTables) as $table) {
            $db->exec('DROP TABLE IF EXISTS ' . $db->quoteIdentifier($prefix . $table, true));
        }

        $this->upgradeToVersion(630);

        foreach ($aTables as $table => $key) {
            $qTable = $db->quoteIdentifier($prefix . $table, true);
            $result = $db->queryAll("SELECT {$key} FROM {$qTable}");
            $this->assertFalse(PEAR::isError($result));
            $this->assertIdentical([], $result);
        }
    }
}
