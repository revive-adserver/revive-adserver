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
use DataGenerator;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dal.php';
/**
 * A class for testing non standard DataObjects_Agency methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class AgencyTest extends DalTestCase
{
    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testInsert(): void
    {
        // Insert an agency

        $agencyName = 'Agency name';
        $agencyContact = 'Agency contact';
        $agencyContactEmail = 'agencycontact@example.com';

        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = $agencyName;
        $doAgency->contact = $agencyContact;
        $doAgency->email = $agencyContactEmail;

        $agencyId = $doAgency->insert();

        $doAgencyResult = OA_Dal::factoryDO('agency');
        $doAgencyResult->get($agencyId);

        $this->assertTrue((bool) $doAgencyResult->getRowCount(), 1);
        $this->assertEquals($agencyName, $doAgencyResult->name);
        $this->assertEquals($agencyContact, $doAgencyResult->contact);
        $this->assertEquals($agencyContactEmail, $doAgencyResult->email);

        DataGenerator::cleanUp(['agency']);
    }

    public function testUpdate(): void
    {
        // Insert an agency
        $doAgency = OA_Dal::factoryDO('agency');
        $agencyId = $doAgency->insert();

        // Update the agency
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);
        $doAgency->name = 'bar';
        $doAgency->contact = 'baz';
        $doAgency->email = 'quux';
        $doAgency->update();

        $doAgencyResult = OA_Dal::staticGetDO('agency', $agencyId);

        $this->assertTrue((bool) $doAgencyResult->getRowCount(), 1);
        $this->assertEquals('bar', $doAgencyResult->name);
        $this->assertEquals('baz', $doAgencyResult->contact);
        $this->assertEquals('quux', $doAgencyResult->email);

        DataGenerator::cleanUp(['agency']);
    }
}
