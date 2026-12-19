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

namespace RV\Tests\Integration\Max\Admin\UI\Field;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use DataGenerator;
use OA_Dal;
use Admin_UI_OrganisationSelectionField;
use OA_Permission_User;

require_once MAX_PATH . '/lib/max/Admin/UI/FieldFactory.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Permission.php';
require_once MAX_PATH . '/lib/OA/Permission/User.php';
/**
 * Tests the websites listed for advertiser users in the report scope field.
 */
#[Group('dal')]
class OrganisationSelectionFieldPublishersTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['session']['user']);
        DataGenerator::cleanUp();
    }

    public function testAdvertiserOnlySeesWebsitesOfLinkedZones(): void
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->acls_updated = '2007-04-05 16:18:00';
        $bannerId = DataGenerator::generateOne($doBanners, true);
        $doClients = OA_Dal::staticGetDO('clients', DataGenerator::getReferenceId('clients'));

        $publisherId = DataGenerator::generateOne('affiliates');
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->affiliateid = $publisherId;
        $zoneId = DataGenerator::generateOne($doZones);

        // A website of another agency
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = DataGenerator::generateOne('agency');
        $otherPublisherId = DataGenerator::generateOne($doAffiliates);

        $this->_loginAs($doClients->account_id);

        // The banner is only linked to the default zone 0
        $field = new Admin_UI_OrganisationSelectionField('example');
        $this->assertEquals([], $field->_getPublishers());

        $field->setValueFromArray(['example_publisher' => $otherPublisherId]);
        $this->assertFalse((bool) $field->getValue()->getPublisherId());

        // Linked to a real zone
        $doAdZoneAssoc = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZoneAssoc->ad_id = $bannerId;
        $doAdZoneAssoc->zone_id = $zoneId;
        $doAdZoneAssoc->link_type = 1;
        DataGenerator::generateOne($doAdZoneAssoc);

        $field = new Admin_UI_OrganisationSelectionField('example');
        $this->assertEquals([$publisherId], array_keys($field->_getPublishers()));
    }

    private function _loginAs($accountId)
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'scope-test-' . $accountId;
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);

        $doAccountUserAssoc = OA_Dal::factoryDO('account_user_assoc');
        $doAccountUserAssoc->account_id = $accountId;
        $doAccountUserAssoc->user_id = $userId;
        $doAccountUserAssoc->insert();

        $oUser = new OA_Permission_User(OA_Dal::staticGetDO('users', $userId));
        // Without an admin account in the test database, any linked user would be seen as admin
        $oUser->aUser['is_admin'] = false;
        $GLOBALS['session']['user'] = $oUser;
    }
}
