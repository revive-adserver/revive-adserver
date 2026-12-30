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
require_once MAX_PATH . '/lib/max/Dal/tests/util/DalUnitTestCase.php';

/**
 * A class for testing non standard DataObjects_Data_intermediate_ad_connection methods
 */
class DataObjects_Data_intermediate_ad_connectionTest extends DalUnitTestCase
{
    private const OLD_UPDATED = '2007-04-04 17:00:00';

    public function tearDown()
    {
        DataGenerator::cleanUp(['data_intermediate_ad_connection']);
    }

    public function testChangeStatus()
    {
        $id = $this->createConnection(MAX_CONNECTION_STATUS_PENDING);
        $otherId = $this->createConnection(MAX_CONNECTION_STATUS_PENDING);

        $this->assertTrue($this->changeStatus($id, MAX_CONNECTION_STATUS_PENDING, MAX_CONNECTION_STATUS_APPROVED));

        $doConnection = $this->getConnection($id);
        $this->assertEqual($doConnection->connection_status, MAX_CONNECTION_STATUS_APPROVED);
        $this->assertTrue($doConnection->updated > self::OLD_UPDATED);
        $this->assertIdentical($doConnection->comments, 'A comment');

        $doConnection = $this->getConnection($otherId);
        $this->assertEqual($doConnection->connection_status, MAX_CONNECTION_STATUS_PENDING);
        $this->assertTrue(str_starts_with($doConnection->updated, self::OLD_UPDATED));
    }

    /**
     * Two requests have read the same status, and both try to change it
     */
    public function testChangeStatusOnlyOnce()
    {
        $id = $this->createConnection(MAX_CONNECTION_STATUS_PENDING);

        $this->assertTrue($this->changeStatus($id, MAX_CONNECTION_STATUS_PENDING, MAX_CONNECTION_STATUS_APPROVED));
        $this->assertFalse($this->changeStatus($id, MAX_CONNECTION_STATUS_PENDING, MAX_CONNECTION_STATUS_APPROVED));
        $this->assertFalse($this->changeStatus($id, MAX_CONNECTION_STATUS_PENDING, MAX_CONNECTION_STATUS_DISAPPROVED));

        $this->assertEqual($this->getConnection($id)->connection_status, MAX_CONNECTION_STATUS_APPROVED);

        // It can still be changed by a request that has read the new status
        $this->assertTrue($this->changeStatus($id, MAX_CONNECTION_STATUS_APPROVED, MAX_CONNECTION_STATUS_DISAPPROVED));
        $this->assertEqual($this->getConnection($id)->connection_status, MAX_CONNECTION_STATUS_DISAPPROVED);
    }

    public function testChangeStatusSameStatus()
    {
        $id = $this->createConnection(MAX_CONNECTION_STATUS_APPROVED);

        $this->assertFalse($this->changeStatus($id, MAX_CONNECTION_STATUS_APPROVED, MAX_CONNECTION_STATUS_APPROVED));
    }

    private function changeStatus(int $id, int $oldStatus, int $newStatus): bool
    {
        return OA_Dal::factoryDO('data_intermediate_ad_connection')->changeStatus($id, $oldStatus, $newStatus);
    }

    private function createConnection(int $status): int
    {
        $doConnection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doConnection->connection_status = $status;
        $doConnection->comments = 'A comment';
        $id = (int) DataGenerator::generateOne($doConnection);

        // The date is always refreshed by insert()
        $oDbh = OA_DB::singleton();
        $table = $oDbh->quoteIdentifier($GLOBALS['_MAX']['CONF']['table']['prefix'] . 'data_intermediate_ad_connection', true);
        $oDbh->exec("UPDATE {$table} SET updated = '" . self::OLD_UPDATED . "' WHERE data_intermediate_ad_connection_id = {$id}");

        return $id;
    }

    private function getConnection(int $id): DataObjects_Data_intermediate_ad_connection
    {
        $doConnection = OA_Dal::factoryDO('data_intermediate_ad_connection');
        $doConnection->get($id);

        return $doConnection;
    }
}
