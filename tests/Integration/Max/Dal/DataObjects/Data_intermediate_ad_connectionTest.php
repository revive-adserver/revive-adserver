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

use DataGenerator;
use DataObjects_Data_intermediate_ad_connection;
use OA_Dal;
use OA_DB;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;

require_once MAX_PATH . '/lib/OA/Dal.php';

/**
 * A class for testing non standard DataObjects_Data_intermediate_ad_connection methods
 */
#[Group('dal')]
class Data_intermediate_ad_connectionTest extends DalTestCase
{
    private const OLD_UPDATED = '2007-04-04 17:00:00';

    protected function tearDown(): void
    {
        DataGenerator::cleanUp(['data_intermediate_ad_connection']);
    }

    public function testChangeStatus(): void
    {
        $id = $this->createConnection(MAX_CONNECTION_STATUS_PENDING);
        $otherId = $this->createConnection(MAX_CONNECTION_STATUS_PENDING);

        $this->assertTrue($this->changeStatus($id, MAX_CONNECTION_STATUS_PENDING, MAX_CONNECTION_STATUS_APPROVED));

        $doConnection = $this->getConnection($id);
        $this->assertEquals(MAX_CONNECTION_STATUS_APPROVED, $doConnection->connection_status);
        $this->assertGreaterThan(self::OLD_UPDATED, $doConnection->updated);
        $this->assertSame('A comment', $doConnection->comments);

        $doConnection = $this->getConnection($otherId);
        $this->assertEquals(MAX_CONNECTION_STATUS_PENDING, $doConnection->connection_status);
        $this->assertStringStartsWith(self::OLD_UPDATED, $doConnection->updated);
    }

    /**
     * Two requests have read the same status, and both try to change it
     */
    public function testChangeStatusOnlyOnce(): void
    {
        $id = $this->createConnection(MAX_CONNECTION_STATUS_PENDING);

        $this->assertTrue($this->changeStatus($id, MAX_CONNECTION_STATUS_PENDING, MAX_CONNECTION_STATUS_APPROVED));
        $this->assertFalse($this->changeStatus($id, MAX_CONNECTION_STATUS_PENDING, MAX_CONNECTION_STATUS_APPROVED));
        $this->assertFalse($this->changeStatus($id, MAX_CONNECTION_STATUS_PENDING, MAX_CONNECTION_STATUS_DISAPPROVED));

        $this->assertEquals(MAX_CONNECTION_STATUS_APPROVED, $this->getConnection($id)->connection_status);

        // It can still be changed by a request that has read the new status
        $this->assertTrue($this->changeStatus($id, MAX_CONNECTION_STATUS_APPROVED, MAX_CONNECTION_STATUS_DISAPPROVED));
        $this->assertEquals(MAX_CONNECTION_STATUS_DISAPPROVED, $this->getConnection($id)->connection_status);
    }

    public function testChangeStatusSameStatus(): void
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
