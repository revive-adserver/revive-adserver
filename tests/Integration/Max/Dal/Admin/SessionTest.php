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

namespace RV\Tests\Integration\Max\Dal\Admin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use OA_Dal;
use OA_DB;
use DataGenerator;

require_once MAX_PATH . '/lib/OA/Dal.php';
define('SDATA', 'blahblah');
define('SDATA2', 'bumtratata');
define('SESSIONID', '54');
/**
 * A class for testing DAL Session methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class SessionTest extends DalTestCase
{
    /**
     * The Session DAL to be tested
     *
     * @var MAX_Dal_Admin_Session
     */
    public $dalSession;

    /**
     * MDB2 handle.
     *
     * @var MDB2_Driver_Common
     */
    public $dbh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dalSession = OA_Dal::factoryDAL('session');
        $this->dbh = OA_DB::singleton();
    }


    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }


    public function testGetSerializedSession(): void
    {
        $actualSerializedData = $this->dalSession->getSerializedSession(SESSIONID);
        $this->assertFalse((bool) $actualSerializedData, 'The serialized data is false for non-existent session id.');

        $this->generateSession();
        $this->assertSessionData();

        $this->outdateSession(SESSIONID);
        $actualSerializedData = $this->dalSession->getSerializedSession(SESSIONID);
        $this->assertFalse((bool) $actualSerializedData, 'The serialized data is false for out-of-date session id.');
    }


    public function testRefreshSession(): void
    {
        $this->generateSession();
        $this->outdateSession(SESSIONID);
        $this->dalSession->refreshSession(SESSIONID);
        $this->assertSessionData();
    }


    public function testStoreSessionData(): void
    {
        $this->dalSession->storeSerializedSession(SDATA, SESSIONID);
        $this->assertSessionData();
        $this->dalSession->storeSerializedSession(SDATA2, SESSIONID);
        $actualSerializedData = $this->dalSession->getSerializedSession(SESSIONID);
        $this->assertEquals(SDATA2, $actualSerializedData);
        $prefix = OA_Dal::getTablePrefix();
        $table = $this->dbh->quoteIdentifier($prefix . 'session');
        $this->dbh->exec("DELETE FROM {$table}");
    }


    public function testPruneOldSessions(): void
    {
        $this->generateSession();
        $this->dalSession->pruneOldSessions();
        $this->assertSessionData();

        $this->outdateSession();
        $actualSerializedData = $this->dalSession->getSerializedSession(SESSIONID);
        $this->assertFalse((bool) $actualSerializedData, 'The serialized data is false for non-existent session id.');
        $this->dalSession->pruneOldSessions();
        $prefix = OA_Dal::getTablePrefix();
        $table = $this->dbh->quoteIdentifier($prefix . 'session');
        $cSessions = $this->dbh->queryOne("SELECT count(*) AS c FROM {$table}");
        $this->assertEquals(0, $cSessions);
    }


    public function testDeleteSession(): void
    {
        $this->generateSession();
        $this->dalSession->deleteSession(SESSIONID);
        $prefix = OA_Dal::getTablePrefix();
        $table = $this->dbh->quoteIdentifier($prefix . 'session');
        $cSessions = $this->dbh->queryOne("SELECT count(*) AS c FROM {$table}");
        $this->assertEquals(0, $cSessions);
    }


    public function assertSessionData($data = SDATA)
    {
        $actualSerializedData = $this->dalSession->getSerializedSession(SESSIONID);
        $this->assertEquals($data, $actualSerializedData);
    }


    public function generateSession()
    {
        DataGenerator::setDataOne('session', ['sessionid' => SESSIONID, 'sessiondata' => SDATA]);
        DataGenerator::generateOne('session');
    }


    public function outdateSession()
    {
        $sessionId = SESSIONID;
        $prefix = OA_Dal::getTablePrefix();
        $table = $this->dbh->quoteIdentifier($prefix . 'session');
        $this->dbh->exec("UPDATE {$table} set lastused = '2005-01-01 01:00:00' WHERE sessionid = '$sessionId'");
    }
}
