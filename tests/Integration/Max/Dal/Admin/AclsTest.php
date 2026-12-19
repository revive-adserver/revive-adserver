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
use DataGenerator;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/max/Dal/Admin/Acls.php';
/**
 * A class for testing DAL Acls methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class AclsTest extends DalTestCase
{
    /**
     * @var MAX_Dal_Admin_Acls
     */
    public $dalAcls;

    protected function setUp(): void
    {
        $this->dalAcls = OA_Dal::factoryDAL('acls');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testGetAclsByDataValueType(): void
    {
        $type = 'Site:Channel';
        $bannerId = 1;
        $channelId = 1;

        // Test it returns empty set if no data exists
        $rsChannel = $this->dalAcls->getAclsByDataValueType($bannerId, $type);
        $rsChannel->reset();
        $this->assertEquals(0, $rsChannel->getRowCount());

        // Generate acls, two of them with the same $bannerId
        $data = [
            'bannerid' => [$bannerId, $bannerId, 3],
            'data' => ["$channelId,2,3", '4,5,6', "$channelId"],
            'executionorder' => [1, 2, 3],
        ];

        DataGenerator::setData('acls', $data);

        // Add test data
        $doAcls = OA_Dal::factoryDO('acls');
        $doAcls->type = $type;
        DataGenerator::generate($doAcls, 3, true);

        // Test that $bannerId is in two sets
        $rsChannel = $this->dalAcls->getAclsByDataValueType($channelId, $type);
        $rsChannel->reset();
        $this->assertEquals(2, $rsChannel->getRowCount());
    }
}
