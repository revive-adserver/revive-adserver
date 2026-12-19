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
/**
 * A class for testing DAL Channel methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class ChannelTest extends DalTestCase
{
    public $dalChannel;

    protected function setUp(): void
    {
        $this->dalChannel = OA_Dal::factoryDAL('channel');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testGetChannelsAndAffiliates(): void
    {
        // Insert 2 channels
        $aData = [
            'acls_updated' => ['2007-04-04 17:27:33'],
        ];

        DataGenerator::setData('channel', $aData);
        $aChannelId = DataGenerator::generate('channel', 2, true);

        // Check the correct number of rows returned
        $expectedRows = 2;
        $rsChannel = $this->dalChannel->getChannelsAndAffiliates();
        $rsChannel->find();
        $actualRows = $rsChannel->getRowCount();
        $this->assertEquals($expectedRows, $actualRows);

        // Check each row has the correct number of fields
        $rsChannel->fetch();
        $aChannel = $rsChannel->export();
        $this->assertEquals(4, count($aChannel));
    }
}
