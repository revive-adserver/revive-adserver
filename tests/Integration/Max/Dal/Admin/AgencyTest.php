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
 * A class for testing DAL Agency methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class AgencyTest extends DalTestCase
{
    public $dalAgency;

    protected function setUp(): void
    {
        $this->dalAgency = OA_Dal::factoryDAL('agency');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testGetLogoutUrl(): void
    {
        // Insert an agency without a logout url
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->logout_url = '';
        $agencyId = DataGenerator::generateOne($doAgency);

        $path = 'serveraddress';
        $GLOBALS['_MAX']['CONF']['webpath']['admin'] = $path;
        $GLOBALS['_MAX']['CONF']['openads']['sslPort'] = 443;
        $GLOBALS['_MAX']['HTTP'] = 'http://';
        $expected = 'http://' . $path . '/index.php';
        $this->assertEquals($expected, $this->dalAgency->getLogoutUrl($agencyId));

        // Insert an agency with a logout url
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->logout_url = 'http://example.com';
        $agencyId = DataGenerator::generateOne($doAgency);

        $expected = 'http://example.com';
        $this->assertEquals($expected, $this->dalAgency->getLogoutUrl($agencyId));
    }
}
