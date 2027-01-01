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

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/OA/DB/Table.php';
require_once MAX_PATH . '/lib/max/Dal/tests/util/DalUnitTestCase.php';

/**
 * A class for testing the staticGet() method of the generated DataObjects,
 * which doesn't know the prefix of the tables
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
class DataObjects_StaticGetTest extends DalUnitTestCase
{
    private $oTable;

    public function setUp()
    {
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = '';

        $this->oTable = new OA_DB_Table();
        $this->oTable->init(MAX_PATH . '/etc/tables_core.xml');
    }

    public function tearDown()
    {
        TestEnv::restoreConfig();
    }

    public function testLoginAttempts()
    {
        $this->assertTrue($this->oTable->createTable('login_attempts'));

        try {
            $aIds = [];

            foreach (['first' => '1.1.1.1', 'second' => '2.2.2.2'] as $usernameHash => $ip) {
                $doLoginAttempts = OA_Dal::factoryDO('login_attempts');
                $doLoginAttempts->username_hash = $usernameHash;
                $doLoginAttempts->ip = $ip;
                $aIds[$usernameHash] = $doLoginAttempts->insert();
            }

            $this->assertIdentical(DataObjects_Login_attempts::staticGet($aIds['first'])->ip, '1.1.1.1');
            $this->assertEqual(DataObjects_Login_attempts::staticGet('username_hash', 'second')->login_attempt_id, $aIds['second']);
        } finally {
            $this->oTable->dropTable('login_attempts');
        }
    }

    public function testLoginBlocks()
    {
        $this->assertTrue($this->oTable->createTable('login_blocks'));

        try {
            $aIds = [];

            foreach (['user' => 'first', 'ip' => '2.2.2.2'] as $blockType => $subject) {
                $doLoginBlocks = OA_Dal::factoryDO('login_blocks');
                $doLoginBlocks->block_type = $blockType;
                $doLoginBlocks->subject = $subject;
                $aIds[$blockType] = $doLoginBlocks->insert();
            }

            $this->assertIdentical(DataObjects_Login_blocks::staticGet($aIds['user'])->subject, 'first');
            $this->assertEqual(DataObjects_Login_blocks::staticGet('subject', '2.2.2.2')->login_block_id, $aIds['ip']);
        } finally {
            $this->oTable->dropTable('login_blocks');
        }
    }
}
