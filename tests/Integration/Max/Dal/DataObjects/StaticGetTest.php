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

namespace RV\Tests\Integration\Max\Dal\DataObjects;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use DataObjects_Login_attempts;
use DataObjects_Login_blocks;
use OA_Dal;
use OA_DB_Table;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/OA/DB/Table.php';
/**
 * A class for testing the staticGet() method of the generated DataObjects,
 * which doesn't know the prefix of the tables
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class StaticGetTest extends DalTestCase
{
    private OA_DB_Table $oTable;

    protected function setUp(): void
    {
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = '';

        $this->oTable = new OA_DB_Table();
        $this->oTable->init(MAX_PATH . '/etc/tables_core.xml');
    }

    public function testLoginAttempts(): void
    {
        $this->assertTrue((bool) $this->oTable->createTable('login_attempts'));

        try {
            foreach (['first' => '1.1.1.1', 'second' => '2.2.2.2'] as $usernameHash => $ip) {
                $doLoginAttempts = OA_Dal::factoryDO('login_attempts');
                $doLoginAttempts->username_hash = $usernameHash;
                $doLoginAttempts->ip = $ip;
                $aIds[$usernameHash] = $doLoginAttempts->insert();
            }

            $this->assertSame('1.1.1.1', DataObjects_Login_attempts::staticGet($aIds['first'])->ip);
            $this->assertEquals($aIds['second'], DataObjects_Login_attempts::staticGet('username_hash', 'second')->login_attempt_id);
        } finally {
            $this->oTable->dropTable('login_attempts');
        }
    }

    public function testLoginBlocks(): void
    {
        $this->assertTrue((bool) $this->oTable->createTable('login_blocks'));

        try {
            foreach (['user' => 'first', 'ip' => '2.2.2.2'] as $blockType => $subject) {
                $doLoginBlocks = OA_Dal::factoryDO('login_blocks');
                $doLoginBlocks->block_type = $blockType;
                $doLoginBlocks->subject = $subject;
                $aIds[$blockType] = $doLoginBlocks->insert();
            }

            $this->assertSame('first', DataObjects_Login_blocks::staticGet($aIds['user'])->subject);
            $this->assertEquals($aIds['ip'], DataObjects_Login_blocks::staticGet('subject', '2.2.2.2')->login_block_id);
        } finally {
            $this->oTable->dropTable('login_blocks');
        }
    }
}
