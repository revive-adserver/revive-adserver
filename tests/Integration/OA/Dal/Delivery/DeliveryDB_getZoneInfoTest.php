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

namespace RV\Tests\Integration\OA\Dal\Delivery;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_DB;
use OA_Dal;
use DataGenerator;

require_once MAX_PATH . '/lib/max/Dal/Delivery.php';
require_once MAX_PATH . '/lib/max/Delivery/cache.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for performing extended testing on the Delivery Engine DAL class'
 * OA_Dal_Delivery_getZoneInfo() function.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class DeliveryDB_getZoneInfoTest extends TestCase
{
    public $oDbh;
    public $prefix;

    /** @var mixed The delivery cache expiry before the test */
    private mixed $deliveryCacheExpiry;

    protected function tearDown(): void
    {
        // Every cache entry would be expired for the next classes
        $GLOBALS['OA_Delivery_Cache']['expiry'] = $this->deliveryCacheExpiry;
    }

    protected function setUp(): void
    {
        $this->oDbh = OA_DB::singleton();
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];

        // Disable caching
        $this->deliveryCacheExpiry = $GLOBALS['OA_Delivery_Cache']['expiry'];
        $GLOBALS['OA_Delivery_Cache']['expiry'] = -1;

        MAX_Dal_Delivery_Include();

        parent::setUp();
    }

    public function test_DeliveryDB_getZoneInfo(): void
    {
        $GLOBALS['_MAX']['CONF']['defaultBanner']['invalidZoneHtmlBanner'] = '<h1>No-zone!</h1>';
        $GLOBALS['_MAX']['CONF']['defaultBanner']['inactiveAccountHtmlBanner'] = '<h1>Inactive!</h1>';
        $GLOBALS['_MAX']['CONF']['defaultBanner']['suspendedAccountHtmlBanner'] = '<h1>Paused!</h1>';

        // Create the admin account
        /** @var DataObjects_Accounts $doAccounts */
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_name = 'System Administrator';
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        $adminAccountId = DataGenerator::generateOne($doAccounts);

        // Create a manager "agency" and account
        /** @var DataObjects_Agency $doAgency */
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = 'Manager Account';
        $doAgency->contact = 'Andrew Hill';
        $doAgency->email = 'andrew.hill@openads.org';
        $managerAgencyId = DataGenerator::generateOne($doAgency);

        // Get the account ID for the manager "agency"
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->agencyid = $managerAgencyId;
        $doAgency->find();
        $doAgency->fetch();
        $aAgency = $doAgency->toArray();
        $managerAccountId = $aAgency['account_id'];

        // Create a trafficker "affiliate" and account, owned by the manager
        /** @var DataObjects_Affiliates $doAffiliates */
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->name = 'Trafficker Account';
        $doAffiliates->contact = 'Andrew Hill';
        $doAffiliates->email = 'andrew.hill@openads.org';
        $doAffiliates->agencyid = $managerAgencyId;
        $traffickerAffiliateId = DataGenerator::generateOne($doAffiliates);

        // Get the account ID for the trafficker "affiliate"
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->find();
        $doAffiliates->fetch();
        $aTrafficker = $doAffiliates->toArray();
        $traffickerAccountId = $aTrafficker['account_id'];

        // Test 1: Test with no zone present
        $aResult = OA_Dal_Delivery_getZoneInfo(1);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(4, count($aResult));
        $this->assertEquals(true, $aResult['default']);
        $this->assertEquals($GLOBALS['_MAX']['CONF']['defaultBanner']['invalidZoneHtmlBanner'], $aResult['default_banner_html']);
        $this->assertTrue((bool) $aResult['skip_log_request']);
        $this->assertTrue((bool) $aResult['skip_log_blank']);

        // Create a zone
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->zonename = 'Zone 1';
        $doZones->affiliateid = $aTrafficker['affiliateid'];
        $doZones->delivery = 0;
        $doZones->description = 'Zone Description';
        $doZones->width = 468;
        $doZones->height = 60;
        $doZones->chain = 500;
        $doZones->prepend = 'foo!';
        $doZones->append = 'bar!';
        $doZones->appendtype = 0;
        $doZones->forceappend = 't';
        $doZones->inventory_forecast_type = '0';
        $doZones->block = 14400;
        $doZones->capping = 100;
        $doZones->session_capping = 10;
        $zoneId = DataGenerator::generateOne($doZones);

        // Test 2: Test with a non-existing zone
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId + 1);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(4, count($aResult));
        $this->assertEquals(true, $aResult['default']);
        $this->assertEquals($GLOBALS['_MAX']['CONF']['defaultBanner']['invalidZoneHtmlBanner'], $aResult['default_banner_html']);
        $this->assertTrue((bool) $aResult['skip_log_request']);
        $this->assertTrue((bool) $aResult['skip_log_blank']);

        // Test 3: Test with an existing zone, no preferences
        //         or preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(22, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);

        // Add the "default_banner_image_url" preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'default_banner_image_url';
        $doPreferences->account_type = OA_ACCOUNT_TRAFFICKER;
        $defaultBannerImageUrlPrefrenceID = DataGenerator::generateOne($doPreferences);

        // Test 4: Test with an existing zone, one preference but
        //         no preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(22, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);

        // Add a "default_banner_image_url" preference value for the admin user
        $doAccount_preference_assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_preference_assoc->account_id = $adminAccountId;
        $doAccount_preference_assoc->preference_id = $defaultBannerImageUrlPrefrenceID;
        $doAccount_preference_assoc->value = 'http://www.fornax.net/blog/uploads/service_with_a_smile.jpg';
        DataGenerator::generateOne($doAccount_preference_assoc);

        // Test 5: Test with an existing zone, one preference and
        //         one preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(22, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);

        // Add the "default_banner_destination_url" preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'default_banner_destination_url';
        $doPreferences->account_type = OA_ACCOUNT_TRAFFICKER;
        $defaultBannerDestinationUrlPrefrenceID = DataGenerator::generateOne($doPreferences);

        // Test 6: Test with an existing zone, two preferences and
        //         one preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(23, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);
        $this->assertEquals('http://www.fornax.net/blog/uploads/service_with_a_smile.jpg', $aResult['default_banner_image_url']);

        // Overload the "default_banner_image_url" preference value for the admin user
        // with a preference value for the manager
        $doAccount_preference_assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_preference_assoc->account_id = $managerAccountId;
        $doAccount_preference_assoc->preference_id = $defaultBannerImageUrlPrefrenceID;
        $doAccount_preference_assoc->value = 'http://www.fornax.net/blog/uploads/ikea-cat-some-assembly-required.jpg';
        DataGenerator::generateOne($doAccount_preference_assoc);

        // Test 7: Test with an existing zone, two preference and
        //         two preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(23, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);
        $this->assertEquals('http://www.fornax.net/blog/uploads/ikea-cat-some-assembly-required.jpg', $aResult['default_banner_image_url']);

        // Overload the "default_banner_image_url" preference value for the admin and
        // manager users with a preference value for the trafficker
        $doAccount_preference_assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_preference_assoc->account_id = $traffickerAccountId;
        $doAccount_preference_assoc->preference_id = $defaultBannerImageUrlPrefrenceID;
        $doAccount_preference_assoc->value = 'http://www.fornax.net/blog/uploads/bt.jpg';
        DataGenerator::generateOne($doAccount_preference_assoc);

        // Test 8: Test with an existing zone, two preference and
        //         three preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(23, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);
        $this->assertEquals('http://www.fornax.net/blog/uploads/bt.jpg', $aResult['default_banner_image_url']);

        // Add a "default_banner_destination_url" preference value for an account that isn't one of
        // the admin, manager and trafficker accounts created above
        $doAccount_preference_assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_preference_assoc->account_id = $traffickerAccountId + 1;
        $doAccount_preference_assoc->preference_id = $defaultBannerDestinationUrlPrefrenceID;
        $doAccount_preference_assoc->value = 'http://www.fornax.net/';
        DataGenerator::generateOne($doAccount_preference_assoc);

        // Test 9: Test with an existing zone, two preferences and
        //         three preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(23, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);
        $this->assertEquals('http://www.fornax.net/blog/uploads/bt.jpg', $aResult['default_banner_image_url']);

        // Add a "default_banner_destination_url" preference value for the admin account
        $doAccount_preference_assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_preference_assoc->account_id = $adminAccountId;
        $doAccount_preference_assoc->preference_id = $defaultBannerDestinationUrlPrefrenceID;
        $doAccount_preference_assoc->value = 'http://www.fornax.net/';
        DataGenerator::generateOne($doAccount_preference_assoc);

        // Test 10: Test with an existing zone, two preferences and
        //          four preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(24, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);
        $this->assertEquals('http://www.fornax.net/blog/uploads/bt.jpg', $aResult['default_banner_image_url']);
        $this->assertEquals('http://www.fornax.net/', $aResult['default_banner_destination_url']);

        // Overload the "default_banner_destination_url" preference value for the admin user
        // with a preference value for the manager
        $doAccount_preference_assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_preference_assoc->account_id = $managerAccountId;
        $doAccount_preference_assoc->preference_id = $defaultBannerDestinationUrlPrefrenceID;
        $doAccount_preference_assoc->value = 'http://www.fornax.net/blog/';
        DataGenerator::generateOne($doAccount_preference_assoc);

        // Test 11: Test with an existing zone, two preferences and
        //          five preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(24, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);
        $this->assertEquals('http://www.fornax.net/blog/uploads/bt.jpg', $aResult['default_banner_image_url']);
        $this->assertEquals('http://www.fornax.net/blog/', $aResult['default_banner_destination_url']);

        // Overload the "default_banner_destination_url" preference value for the admin and
        // manager users with a preference value for the trafficker
        $doAccount_preference_assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_preference_assoc->account_id = $traffickerAccountId;
        $doAccount_preference_assoc->preference_id = $defaultBannerDestinationUrlPrefrenceID;
        $doAccount_preference_assoc->value = 'http://www.openx.org/';
        DataGenerator::generateOne($doAccount_preference_assoc);

        // Test 12: Test with an existing zone, two preferences and
        //          six preference associations
        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(24, count($aResult));
        $this->assertEquals($zoneId, $aResult['zone_id']);
        $this->assertEquals('Zone 1', $aResult['name']);
        $this->assertEquals(0, $aResult['type']);
        $this->assertEquals('Zone Description', $aResult['description']);
        $this->assertEquals(468, $aResult['width']);
        $this->assertEquals(60, $aResult['height']);
        $this->assertEquals($aTrafficker['affiliateid'], $aResult['publisher_id']);
        $this->assertEquals($aTrafficker['agencyid'], $aResult['agency_id']);
        $this->assertEquals('http://www.fornax.net/blog/uploads/bt.jpg', $aResult['default_banner_image_url']);
        $this->assertEquals('http://www.openx.org/', $aResult['default_banner_destination_url']);

        // Test 13: Test with an existing zone, inactive agency
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->agencyid = $managerAgencyId;
        $doAgency->find();
        $doAgency->fetch();
        $doAgency->status = OA_ENTITY_STATUS_INACTIVE;
        $doAgency->update();

        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals(true, $aResult['default']);
        $this->assertEquals($GLOBALS['_MAX']['CONF']['defaultBanner']['inactiveAccountHtmlBanner'], $aResult['default_banner_html']);
        $this->assertTrue((bool) $aResult['skip_log_blank']);

        // Test 14: Test with an existing zone, inactive agency
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->agencyid = $managerAgencyId;
        $doAgency->find();
        $doAgency->fetch();
        $doAgency->status = OA_ENTITY_STATUS_PAUSED;
        $doAgency->update();

        $aResult = OA_Dal_Delivery_getZoneInfo($zoneId);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals(true, $aResult['default']);
        $this->assertEquals($GLOBALS['_MAX']['CONF']['defaultBanner']['suspendedAccountHtmlBanner'], $aResult['default_banner_html']);
        $this->assertTrue((bool) $aResult['skip_log_blank']);
    }
}
