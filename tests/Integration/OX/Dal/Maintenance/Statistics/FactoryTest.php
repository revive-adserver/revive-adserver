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

namespace RV\Tests\Integration\OX\Dal\Maintenance\Statistics;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_DB;
use OX_Dal_Maintenance_Statistics_Factory;

require_once MAX_PATH . '/lib/OA/DB.php';
require_once MAX_PATH . '/lib/OX/Dal/Maintenance/Statistics/Factory.php';
/**
 * A class for testing the OX_Dal_Maintenance_Statistics_Factory class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class FactoryTest extends TestCase
{
    /**
     * The database type in use.
     *
     * @var string
     */
    public $dbType = '';

    protected function setUp(): void
    {
        $oDbh = OA_DB::singleton();
        $this->dbType = $oDbh->dsn['phptype'];

        parent::setUp();
    }

    /**
     * Test the creation.
     */
    public function testCreate(): void
    {
        $oFactory = new OX_Dal_Maintenance_Statistics_Factory();
        $classname = $oFactory->deriveClassName();
        $this->assertEquals($classname, 'OX_Dal_Maintenance_Statistics_' . ucfirst(strtolower($this->dbType)));
    }
}
