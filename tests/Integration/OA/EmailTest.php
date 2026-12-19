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

namespace RV\Tests\Integration\OA;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use OA_Dal;
use Date;
use DataGenerator;
use OA_Admin_UI_UserAccess;
use OA_Email;
use TestEnv;
use Date_TimeZone;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Email.php';
require_once MAX_PATH . '/lib/OA/Admin/UI/UserAccess.php';
/**
 * A class for testing the OA_Email class.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('mtc')]
class EmailTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    /**
     * Local storage for retaining the value of $GLOBALS['_MAX']['HTTP']
     * during testing.
     *
     * @var string
     */
    public $http;

    protected function setUp(): void
    {
        // Store the current value of $GLOBALS['_MAX']['HTTP']
        // and set the required value for testing
        $this->http = $GLOBALS['_MAX']['HTTP'];
        $GLOBALS['_MAX']['HTTP'] = 'http://';
    }

    protected function tearDown(): void
    {
        // Restore the original value of $GLOBALS['_MAX']['HTTP']
        $GLOBALS['_MAX']['HTTP'] = $this->http;
        // Clean up userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->whereAdd('1=1');
        $doUserLog->delete(DB_DATAOBJECT_WHEREADD_ONLY);
        // A failed test leaves its data behind: the next one would add the
        // same users again
        TestEnv::restoreEnv();
    }

    /**
     * Tests that an e-mail reporting on placement delivery is able to be
     * generated correctly.
     */
    public function testPrepareCampaignDeliveryEmail(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['webpath']['admin'] = 'example.com';
        $aConf['email']['fromAddress'] = 'send@example.com';
        $aConf['email']['fromName'] = 'Miguel Correa';
        $aConf['email']['fromCompany'] = 'OpenX Limited';
        $aConf['email']['useManagerDetails'] = true;

        $oEmail = $this->createPartialMock(OA_Email::class, ['sendMail']);
        $oEmail->method('sendMail')->willReturn(true);

        // Prepare valid test data
        $advertiserId = 1;
        $oStartDate = new Date('2007-05-13 00:00:00');
        $oEndDate = new Date('2007-05-19 23:59:59');
        $email = 'andrew.hill@openx.org';
        $user_name = 'Andrew Hill';
        $clientName = 'Foo Client';

        // Setup a User array, but with no data
        $aUser = ['user_id' => '', 'username' => '', 'contact_name' => '', 'email_address' => ''];

        // Test with no advertiser data in the database, and ensure that
        // false is returned
        $result = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $this->assertFalse((bool) $result);

        // Generate an advertiser with reports disabled and test, ensuring
        // that false is returned
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = $clientName;
        $doClients->email = '';
        $doClients->contact = '';
        $doClients->report = 'f';
        $advertiserId = DataGenerator::generateOne($doClients);
        $result = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $this->assertFalse((bool) $result);

        // Generate an advertiser with reports enabled, but no other data,
        // and test, ensuring that false is returned
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = $clientName;
        $doClients->email = '';
        $doClients->contact = '';
        $doClients->report = 't';
        $advertiserId = DataGenerator::generateOne($doClients);
        $result = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $this->assertFalse((bool) $result);

        // Generate an advertiser with reports enabled, and a sigle placement,
        // but no ads, ensuring that false is returned
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = $clientName;
        $doClients->email = $email;
        $doClients->contact = '';
        $doClients->report = 't';
        $advertiserId = DataGenerator::generateOne($doClients);
        $doPlacements = OA_Dal::factoryDO('campaigns');
        $doPlacements->clientid = $advertiserId;
        $placementId = DataGenerator::generateOne($doPlacements);
        $result = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $this->assertFalse((bool) $result);

        // Generate an advertiser with reports enabled & an email address,
        // and a sigle placement, but no ads, ensuring that the correct report
        // is generated
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = $clientName;
        $doClients->email = $email;
        $doClients->contact = $user_name;
        $doClients->report = 't';
        $advertiserId = DataGenerator::generateOne($doClients);

        // Create a user to link to this account
        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = $user_name;
        $doUser->email_address = $email;
        $doUser->language = 'en';
        $userId = DataGenerator::generateOne($doUser);
        $aUser = $doUser->toArray();

        // Link the user to the account
        OA_Admin_UI_UserAccess::linkUserToAccount($userId, $advertiserId, [], []);

        $doPlacements = OA_Dal::factoryDO('campaigns');
        $doPlacements->clientid = $advertiserId;
        $doPlacements->status = '0';
        $doPlacements->campaignname = 'Default Campaign';
        $placementId1 = DataGenerator::generateOne($doPlacements);

        Language_Loader::load('default', $doUser->language);
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);

        $expectedSubject = "Advertiser report: $clientName";
        $expectedContents = "Dear $user_name,\n\n";
        $expectedContents .= "Below you will find the banner statistics for $clientName:\n";
        global $date_format;
        $startDate = $oStartDate->format($date_format);
        $endDate = $oEndDate->format($date_format);
        $expectedContents .= "This report includes statistics from $startDate up to $endDate.\n\n";
        $expectedContents .= "\nCampaign [id$placementId1] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId1&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= "There are no statistics available for this campaign\n\n\n\n";
        $expectedContents .= "Regards,\n   Miguel Correa, OpenX Limited";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Add another placement with no ads to the above advertiser, and test
        // that the correct report is generated
        $doPlacements = OA_Dal::factoryDO('campaigns');
        $doPlacements->clientid = $advertiserId;
        $doPlacements->campaignname = 'Default Campaign';
        $placementId2 = DataGenerator::generateOne($doPlacements);
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $expectedSubject = "Advertiser report: $clientName";
        $expectedContents = "Dear $user_name,\n\n";
        $expectedContents .= "Below you will find the banner statistics for $clientName:\n";
        global $date_format;
        $startDate = $oStartDate->format($date_format);
        $endDate = $oEndDate->format($date_format);
        $expectedContents .= "This report includes statistics from $startDate up to $endDate.\n\n";
        $expectedContents .= "\nCampaign [id$placementId1] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId1&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= "There are no statistics available for this campaign\n\n\n";
        $expectedContents .= "\nCampaign [id$placementId2] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId2&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= "There are no statistics available for this campaign\n\n\n\n";
        $expectedContents .= "Regards,\n   Miguel Correa, OpenX Limited";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Add an ad to the second placements, but with no delivery data, and
        // ensure the correct email is generated (no change to previous!)
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId2;
        $doPlacements->campaignname = 'Default Campaign';
        $adId1 = DataGenerator::generateOne($doBanners);
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Add an ad to the second placements, with delivery data outside
        // the current date range, and ensure the correct email is generated
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId2;
        $doBanners->description = 'Test Banner';
        $adId2 = DataGenerator::generateOne($doBanners);
        $doDataSummaryAdHourly = OA_Dal::factoryDO('data_summary_ad_hourly');
        $doDataSummaryAdHourly->date_time = '2007-05-12 12:00:00';
        $doDataSummaryAdHourly->ad_id = $adId2;
        $doDataSummaryAdHourly->impressions = 5000;
        $doDataSummaryAdHourly->clicks = 0;
        $doDataSummaryAdHourly->conversions = 0;
        DataGenerator::generateOne($doDataSummaryAdHourly);
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $expectedSubject = "Advertiser report: $clientName";
        $expectedContents = "Dear $user_name,\n\n";
        $expectedContents .= "Below you will find the banner statistics for $clientName:\n";
        global $date_format;
        $startDate = $oStartDate->format($date_format);
        $endDate = $oEndDate->format($date_format);
        $expectedContents .= "This report includes statistics from $startDate up to $endDate.\n\n";
        $expectedContents .= "\nCampaign [id$placementId1] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId1&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= "There are no statistics available for this campaign\n\n\n";
        $expectedContents .= "\nCampaign [id$placementId2] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId2&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$adId2] Test Banner\n";
        $expectedContents .= " ------------------------------------------------------\n";
        $expectedContents .= " Impressions (Total):           5,000\n";
        $expectedContents .= "  No Impressions were logged during the span of this report\n";
        $expectedContents .= "\n\n";
        $expectedContents .= "Regards,\n   Miguel Correa, OpenX Limited";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Add an ad to the second placements, with delivery data in the
        // report range, and ensure the correct email is generated
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId2;
        $doBanners->description = 'Test Banner';
        $adId3 = DataGenerator::generateOne($doBanners);
        $doDataSummaryAdHourly = OA_Dal::factoryDO('data_summary_ad_hourly');
        $doDataSummaryAdHourly->date_time = '2007-05-14 12:00:00';
        $doDataSummaryAdHourly->ad_id = $adId3;
        $doDataSummaryAdHourly->impressions = 5000;
        $doDataSummaryAdHourly->clicks = 0;
        $doDataSummaryAdHourly->conversions = 0;
        DataGenerator::generateOne($doDataSummaryAdHourly);
        $doDataSummaryAdHourly->date_time = '2007-05-14 13:00:00';
        $doDataSummaryAdHourly->ad_id = $adId3;
        $doDataSummaryAdHourly->impressions = 5000;
        $doDataSummaryAdHourly->clicks = 0;
        $doDataSummaryAdHourly->conversions = 0;
        DataGenerator::generateOne($doDataSummaryAdHourly);
        $doDataSummaryAdHourly->date_time = '2007-05-15 13:00:00';
        $doDataSummaryAdHourly->ad_id = $adId3;
        $doDataSummaryAdHourly->impressions = 5000;
        $doDataSummaryAdHourly->clicks = 0;
        $doDataSummaryAdHourly->conversions = 0;
        DataGenerator::generateOne($doDataSummaryAdHourly);
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $expectedSubject = "Advertiser report: $clientName";
        $expectedContents = "Dear $user_name,\n\n";
        $expectedContents .= "Below you will find the banner statistics for $clientName:\n";
        global $date_format;
        $startDate = $oStartDate->format($date_format);
        $endDate = $oEndDate->format($date_format);
        $expectedContents .= "This report includes statistics from $startDate up to $endDate.\n\n";
        $expectedContents .= "\nCampaign [id$placementId1] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId1&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= "There are no statistics available for this campaign\n\n\n";
        $expectedContents .= "\nCampaign [id$placementId2] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId2&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$adId2] Test Banner\n";
        $expectedContents .= " ------------------------------------------------------\n";
        $expectedContents .= " Impressions (Total):           5,000\n";
        $expectedContents .= "  No Impressions were logged during the span of this report\n";
        $expectedContents .= "\n";
        $expectedContents .= " Banner  [id$adId3] Test Banner\n";
        $expectedContents .= " ------------------------------------------------------\n";
        $expectedContents .= " Impressions (Total):          15,000\n";
        $expectedContents .= "          15-05-2007:           5,000\n";
        $expectedContents .= "          14-05-2007:          10,000\n";
        $expectedContents .= "   Total this period:          15,000\n";
        $expectedContents .= "\n\n";
        $expectedContents .= "Regards,\n   Miguel Correa, OpenX Limited";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        DataGenerator::cleanUp();

        $aConf['webpath']['admin'] = 'example.com';
        $aConf['email']['fromAddress'] = 'send@example.com';
        $aConf['email']['fromName'] = 'Andrew Hill';
        $aConf['email']['fromCompany'] = 'OpenX Limited';
        $aConf['email']['useManagerDetails'] = true;

        // Test with no start date
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = $clientName;
        $doClients->email = $email;
        $doClients->contact = $user_name;
        $doClients->report = 't';
        $advertiserId = DataGenerator::generateOne($doClients);
        $doPlacements = OA_Dal::factoryDO('campaigns');
        $doPlacements->clientid = $advertiserId;
        $doPlacements->campaignname = 'Default Campaign';
        $placementId1 = DataGenerator::generateOne($doPlacements);
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId1;
        $doBanners->description = 'Test Banner';
        $adId1 = DataGenerator::generateOne($doBanners);
        $doDataSummaryAdHourly = OA_Dal::factoryDO('data_summary_ad_hourly');
        $doDataSummaryAdHourly->date_time = '2007-05-14 02:00:00';
        $doDataSummaryAdHourly->ad_id = $adId1;
        $doDataSummaryAdHourly->impressions = 5000;
        $doDataSummaryAdHourly->clicks = 0;
        $doDataSummaryAdHourly->conversions = 0;
        DataGenerator::generateOne($doDataSummaryAdHourly);
        $doDataSummaryAdHourly->date_time = '2007-05-14 03:00:00';
        $doDataSummaryAdHourly->ad_id = $adId1;
        $doDataSummaryAdHourly->impressions = 5000;
        $doDataSummaryAdHourly->clicks = 0;
        $doDataSummaryAdHourly->conversions = 0;
        DataGenerator::generateOne($doDataSummaryAdHourly);
        $doDataSummaryAdHourly->date_time = '2007-05-15 03:00:00';
        $doDataSummaryAdHourly->ad_id = $adId1;
        $doDataSummaryAdHourly->impressions = 5000;
        $doDataSummaryAdHourly->clicks = 0;
        $doDataSummaryAdHourly->conversions = 0;
        DataGenerator::generateOne($doDataSummaryAdHourly);
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, null, $oEndDate);
        $expectedSubject = "Advertiser report: $clientName";
        $expectedContents = "Dear $user_name,\n\n";
        $expectedContents .= "Below you will find the banner statistics for $clientName:\n";
        global $date_format;
        $startDate = $oStartDate->format($date_format);
        $endDate = $oEndDate->format($date_format);
        $expectedContents .= "This report includes all statistics up to $endDate.\n\n";
        $expectedContents .= "\nCampaign [id$placementId1] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId1&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$adId1] Test Banner\n";
        $expectedContents .= " ------------------------------------------------------\n";
        $expectedContents .= " Impressions (Total):          15,000\n";
        $expectedContents .= "          15-05-2007:           5,000\n";
        $expectedContents .= "          14-05-2007:          10,000\n";
        $expectedContents .= "   Total this period:          15,000\n";
        $expectedContents .= "\n\n";
        $expectedContents .= "Regards,\n   Andrew Hill, OpenX Limited";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Retest with a different timezone, same interval
        $oStartDate = new Date('2007-05-10 00:00:00');
        $oEndDate = new Date('2007-05-19 23:59:00');
        $oStartDate->setTZbyID('America/Los_Angeles');
        $oEndDate->setTZbyID('America/Los_Angeles');
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $expectedSubject = "Advertiser report: $clientName";
        $expectedContents = "Dear $user_name,\n\n";
        $expectedContents .= "Below you will find the banner statistics for $clientName:\n";
        global $date_format;
        $startDate = $oStartDate->format($date_format);
        $endDate = $oEndDate->format($date_format);
        $expectedContents .= "This report includes statistics from $startDate up to $endDate.\n\n";
        $expectedContents .= "\nCampaign [id$placementId1] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId1&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$adId1] Test Banner\n";
        $expectedContents .= " ------------------------------------------------------\n";
        $expectedContents .= " Impressions (Total):          15,000\n";
        $expectedContents .= "          14-05-2007:           5,000\n";
        $expectedContents .= "          13-05-2007:          10,000\n";
        $expectedContents .= "   Total this period:          15,000\n";
        $expectedContents .= "\n\n";
        $expectedContents .= "Regards,\n   Andrew Hill, OpenX Limited";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));


        // Retest with a different timezone, shorter interval
        $oStartDate = new Date('2007-05-13 00:00:00');
        $oEndDate = new Date('2007-05-13 23:59:00');
        $oStartDate->setTZbyID('America/Los_Angeles');
        $oEndDate->setTZbyID('America/Los_Angeles');
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);
        $expectedSubject = "Advertiser report: $clientName";
        $expectedContents = "Dear $user_name,\n\n";
        $expectedContents .= "Below you will find the banner statistics for $clientName:\n";
        global $date_format;
        $startDate = $oStartDate->format($date_format);
        $endDate = $oEndDate->format($date_format);
        $expectedContents .= "This report includes statistics from $startDate up to $endDate.\n\n";
        $expectedContents .= "\nCampaign [id$placementId1] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId&campaignid=$placementId1&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$adId1] Test Banner\n";
        $expectedContents .= " ------------------------------------------------------\n";
        $expectedContents .= " Impressions (Total):          15,000\n";
        $expectedContents .= "          13-05-2007:          10,000\n";
        $expectedContents .= "   Total this period:          10,000\n";
        $expectedContents .= "\n\n";
        $expectedContents .= "Regards,\n   Andrew Hill, OpenX Limited";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(3, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        DataGenerator::cleanUp(['accounts', 'account_user_assoc']);
    }

    /**
     * Tests that clicks and conversions are reported when no impressions are logged.
     */
    public function testPrepareCampaignDeliveryEmailWithoutImpressions(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['webpath']['admin'] = 'example.com';
        $aConf['email']['fromAddress'] = 'send@example.com';
        $aConf['email']['fromName'] = 'Andrew Hill';
        $aConf['email']['fromCompany'] = 'OpenX Limited';
        $aConf['email']['useManagerDetails'] = true;

        $oEmail = new OA_Email();

        $oStartDate = new Date('2007-05-13 00:00:00');
        $oEndDate = new Date('2007-05-19 23:59:59');

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = 'Foo Client';
        $doClients->email = 'andrew.hill@example.com';
        $doClients->contact = 'Andrew Hill';
        $doClients->report = 't';
        $advertiserId = DataGenerator::generateOne($doClients);

        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = 'Andrew Hill';
        $doUser->email_address = 'andrew.hill@example.com';
        $doUser->language = 'en';
        $userId = DataGenerator::generateOne($doUser);
        $aUser = $doUser->toArray();
        OA_Admin_UI_UserAccess::linkUserToAccount($userId, $advertiserId, [], []);

        $doPlacements = OA_Dal::factoryDO('campaigns');
        $doPlacements->clientid = $advertiserId;
        $doPlacements->campaignname = 'Default Campaign';
        $placementId = DataGenerator::generateOne($doPlacements);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId;
        $doBanners->description = 'Test Banner';
        $adId = DataGenerator::generateOne($doBanners);

        // Impression logging disabled: only clicks and conversions are recorded
        foreach (['2007-05-14 12:00:00' => [20, 0], '2007-05-15 12:00:00' => [10, 2], '2007-05-16 12:00:00' => [0, 1]] as $dateTime => [$clicks, $conversions]) {
            $doDataSummaryAdHourly = OA_Dal::factoryDO('data_summary_ad_hourly');
            $doDataSummaryAdHourly->date_time = $dateTime;
            $doDataSummaryAdHourly->ad_id = $adId;
            $doDataSummaryAdHourly->impressions = 0;
            $doDataSummaryAdHourly->clicks = $clicks;
            $doDataSummaryAdHourly->conversions = $conversions;
            DataGenerator::generateOne($doDataSummaryAdHourly);
        }

        Language_Loader::load('default', $doUser->language);
        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);

        $this->assertTrue(is_array($aResult));
        $this->assertTrue((bool) $aResult['hasAdviews']);

        $expectedStats = " Banner  [id$adId] Test Banner\n";
        $expectedStats .= " ------------------------------------------------------\n";
        $expectedStats .= "\n      Clicks (Total):              30\n";
        $expectedStats .= "          15-05-2007:              10\n";
        $expectedStats .= "          14-05-2007:              20\n";
        $expectedStats .= "   Total this period:              30\n";
        $expectedStats .= "\n Conversions (Total):               3\n";
        $expectedStats .= "          16-05-2007:               1\n";
        $expectedStats .= "          15-05-2007:               2\n";
        $expectedStats .= "   Total this period:               3\n";
        $this->assertTrue(str_contains(str_replace("\r", "", $aResult['contents']), $expectedStats));

        // With impression logging enabled, days with impressions but no clicks are still listed
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId;
        $doBanners->description = 'Test Banner';
        $adId2 = DataGenerator::generateOne($doBanners);
        foreach (['2007-05-17 12:00:00' => [100, 5], '2007-05-18 12:00:00' => [100, 0]] as $dateTime => [$impressions, $clicks]) {
            $doDataSummaryAdHourly = OA_Dal::factoryDO('data_summary_ad_hourly');
            $doDataSummaryAdHourly->date_time = $dateTime;
            $doDataSummaryAdHourly->ad_id = $adId2;
            $doDataSummaryAdHourly->impressions = $impressions;
            $doDataSummaryAdHourly->clicks = $clicks;
            $doDataSummaryAdHourly->conversions = 0;
            DataGenerator::generateOne($doDataSummaryAdHourly);
        }

        $aResult = $oEmail->prepareCampaignDeliveryEmail($aUser, $advertiserId, $oStartDate, $oEndDate);

        $expectedStats = " Banner  [id$adId2] Test Banner\n";
        $expectedStats .= " ------------------------------------------------------\n";
        $expectedStats .= " Impressions (Total):             200\n";
        $expectedStats .= "          18-05-2007:             100\n";
        $expectedStats .= "          17-05-2007:             100\n";
        $expectedStats .= "   Total this period:             200\n";
        $expectedStats .= "\n      Clicks (Total):               5\n";
        $expectedStats .= "          18-05-2007:               0\n";
        $expectedStats .= "          17-05-2007:               5\n";
        $expectedStats .= "   Total this period:               5\n";
        $this->assertTrue(str_contains(str_replace("\r", "", $aResult['contents']), $expectedStats));

        DataGenerator::cleanUp(['accounts', 'account_user_assoc']);
    }

    public function testSendCampaignDeliveryEmail(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['webpath']['admin'] = 'example.com';
        $aConf['email']['fromAddress'] = 'send@example.com';
        $aConf['email']['fromName'] = 'Andrew Hill';
        $aConf['email']['fromCompany'] = 'OpenX Limited';
        $aConf['email']['useManagerDetails'] = true;
        $aConf['email']['logOutgoing'] = true;

        $oEmail = $this->createPartialMock(OA_Email::class, ['sendMail']);
        $oEmail->expects($this->exactly(7))->method('sendMail')->willReturn(true);

        // Prepare valid test data
        $oStartDate = new Date('2007-05-13 23:59:59');
        $oEndDate = new Date('2007-05-19 00:00:00');
        $email = 'andrew.hill@openx.org';
        $name = 'Andrew Hill';
        $clientName = 'Foo Client';

        // Test with no advertiser data in the database, and ensure that
        // false is returned
        $doClients1 = OA_Dal::factoryDO('clients');
        $doClients1->clientname = $clientName;
        $doClients1->email = 'advertiser_default@example.com';
        $doClients1->contact = 'Advertiser Default';
        $doClients1->report = 't';
        $advertiserId = DataGenerator::generateOne($doClients1);
        $aAdvertiser1 = $doClients1->toArray();
        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser1, $oStartDate, $oEndDate);
        $this->assertFalse((bool) $result);

        // Create a user to link to this account (but don't link it yet)
        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = $clientName;
        $doUser->email_address = $email;
        $doUser->username = $clientName;
        $doUser->language = 'en';
        $userId = DataGenerator::generateOne($doUser);

        // Generate an advertiser with reports disabled and test, ensuring
        // that false is returned
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientname = $clientName;
        $doClients->email = 'miguel.correa@openx.org';
        $doClients->contact = '';
        $doClients->report = 'f';
        $advertiserId = DataGenerator::generateOne($doClients);
        $aAdvertiser = $doClients->toArray();
        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser, $oStartDate, $oEndDate);
        $this->assertFalse((bool) $result);

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->get('clientid', $advertiserId);

        // Generate an advertiser with reports enabled, but no other data,
        // and test, ensuring that false is returned
        $doClients->report = 't';
        $doClients->update();
        $aAdvertiser = $doClients->toArray();
        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser, $oStartDate, $oEndDate);
        $this->assertFalse((bool) $result);

        $doPlacements = OA_Dal::factoryDO('campaigns');
        $doPlacements->clientid = $advertiserId;
        $placementId = DataGenerator::generateOne($doPlacements);

        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser, $oStartDate, $oEndDate);
        $this->assertFalse((bool) $result);

        // No entries in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->find();
        $this->assertFalse((bool) $doUserLog->fetch());

        // Link the user
        OA_Admin_UI_UserAccess::linkUserToAccount($userId, $advertiserId, [], []);

        // With no stats, no email should be sent
        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser, $oStartDate, $oEndDate);
        $this->assertEquals(0, $result);

        // Still no entries in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->find();
        $this->assertFalse((bool) $doUserLog->fetch());

        // Create a banner
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId;
        $bannerId = DataGenerator::generateOne($doBanners);

        // With no stats, no email should be sent
        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser, $oStartDate, $oEndDate);
        $this->assertEquals(0, $result);

        // No entries in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->find();
        $this->assertFalse((bool) $doUserLog->fetch());

        // Load up some stats
        $doDataSummaryAdHourly = OA_Dal::factoryDO('data_summary_ad_hourly');
        $doDataSummaryAdHourly->date_time = '2007-05-14 12:00:00';
        $doDataSummaryAdHourly->ad_id = $bannerId;
        $doDataSummaryAdHourly->impressions = 5000;
        $doDataSummaryAdHourly->clicks = 0;
        $doDataSummaryAdHourly->conversions = 0;
        DataGenerator::generateOne($doDataSummaryAdHourly);

        // With some stats and a linked user, one email should be sent
        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser, $oStartDate, $oEndDate);
        $this->assertEquals(2, $result);

        // Now email should be stored in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->find();
        $this->assertTrue((bool) $doUserLog->fetch());
        $userLogRow = $doUserLog->toArray();
        $this->assertEquals(phpAds_actionAdvertiserReportMailed, $userLogRow['action']);
        $this->assertTrue((str_contains($userLogRow['details'], $clientName)));
        $this->assertTrue((str_contains($userLogRow['details'], $email)));
        // Clear userlog table
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->whereAdd('1=1');
        $doUserLog->delete(DB_DATAOBJECT_WHEREADD_ONLY);

        // Turn off email logging and send mail again
        $aConf['email']['logOutgoing'] = false;
        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser, $oStartDate, $oEndDate);
        $this->assertEquals(2, $result);

        // No entries in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->find();
        $this->assertFalse((bool) $doUserLog->fetch());

        // Set email logging back to true
        $aConf['email']['logOutgoing'] = true;

        // Link another user to this account and ensure that two email are sent (may as well use a different language
        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = 'german_' . $clientName;
        $doUser->email_address = 'german_' . $email;
        $doUser->username = 'german_' . $clientName;
        $doUser->language = 'de';
        $userId2 = DataGenerator::generateOne($doUser);

        // Link the user and ensure that 2 emails are sent
        OA_Admin_UI_UserAccess::linkUserToAccount($userId2, $advertiserId, [], []);

        $result = $oEmail->sendCampaignDeliveryEmail($aAdvertiser, $oStartDate, $oEndDate);
        $this->assertEquals(3, $result);

        // Check if there are two entries in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(3, count($aUserLog));
        $this->assertEquals(phpAds_actionAdvertiserReportMailed, $aUserLog[0]['action']);
        $this->assertEquals(phpAds_actionAdvertiserReportMailed, $aUserLog[1]['action']);

        DataGenerator::cleanUp(['accounts', 'account_user_assoc']);
    }

    /**
     * Tests that an e-mail reporting on impending campaign expiration
     * is able to be generated correctly.
     */
    public function testSendAndPrepareCampaignImpendingExpiryEmail(): void
    {
        $adminContact = 'Andrew Hill';
        $adminName = 'OpenX Limited';
        $adminMail = 'send@example.com';
        $adminCompany = 'Admin company name';

        $adminAccountId = 100;
        $agencyName = 'Agency Ltd.';
        $agencyContact = 'Mr. Foo Bar Agency';
        $agencyMail = 'send@agency.com';

        $advertiserName = 'Foo Client';
        $advertiserMail = 'advertiser@example.com';
        $advertiserUsername = 'advertiserusername';

        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['webpath']['admin'] = 'example.com';
        $aConf['email']['fromAddress'] = $adminMail;
        $aConf['email']['fromName'] = $adminName;
        $aConf['email']['fromCompany'] = $adminCompany;
        $aConf['email']['useManagerDetails'] = true;
        $aConf['email']['logOutgoing'] = true;

        $oEmail = $this->createPartialMock(OA_Email::class, ['sendMail']);
        $oEmail->method('sendMail')->willReturn(true);

        // Prepare valid test data
        $dateReason = 'date';
        $dateValue = '2007-05-15';
        $impReason = 'impressions';
        $impValue = 100;

        // The tests below assume that the number of days before a campaign expires when the
        $oCampaignDate = new Date($dateValue);
        $oCampaignDate->setHour(23);
        $oCampaignDate->setMinute(59);
        $oCampaignDate->setSecond(59);
        $oCampaignDate->toUTC();
        $oTwoDaysPriorDate = new Date($dateValue);
        $oTwoDaysPriorDate->subtractSeconds((2 * 24 * 60 * 60) - 10);

        $oNowDate = new Date($dateValue);

        // Prepare an admin user
        // Create the admin account
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_name = 'System Administrator';
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        $adminAccountId = DataGenerator::generateOne($doAccounts);

        // Setup the admin account id
        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'admin_account_id';
        $doAppVar->value = $adminAccountId;

        // Create an user
        $doAdminUser = OA_Dal::factoryDO('users');
        $doAdminUser->contact_name = $adminContact;
        $doAdminUser->email_address = $adminMail;
        $doAdminUser->username = $adminName;
        $doAdminUser->password = md5('password');
        $doAdminUser->language = 'en';
        $doAdminUser->default_account_id = $adminAccountId;
        $adminUserId = DataGenerator::generateOne($doAdminUser);
        $doAdminUser = OA_Dal::staticGetDO('users', $adminUserId);
        $aAdminUser = $doAdminUser->toArray();

        // Create admin account-user association
        $doAUA = OA_Dal::factoryDO('account_user_assoc');
        $doAUA->account_id = $adminAccountId;
        $doAUA->user_id = $adminUserId;
        $doAUA->insert();

        // Prepare an agency
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = $agencyName;
        $doAgency->contact = $agencyContact;
        $doAgency->email = $agencyMail;
        $agencyId = DataGenerator::generateOne($doAgency);
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId); //get('agencyid', $agencyId);
        $agencyAccountId = $doAgency->account_id;

        // Prepare an agency user
        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = $agencyContact;
        $doUser->email_address = $agencyMail;
        $doUser->username = $agencyName;
        $doUser->language = 'en';
        $agencyUserId = DataGenerator::generateOne($doUser);
        $doAgencyUser = OA_Dal::staticGetDO('users', $agencyUserId);
        $aAgencyUser = $doAgencyUser->toArray();

        // Agency user
        OA_Admin_UI_UserAccess::linkUserToAccount($agencyUserId, $doAgency->account_id, [], []);

        // Generate an advertiser owned by the agency with no email adddress,
        // but no placements, and ensure false is returned
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;
        $doClients->clientname = $advertiserName;
        $doClients->email = '';
        $advertiserId1 = DataGenerator::generateOne($doClients);
        $doClients = OA_Dal::staticGetDO('clients', 'clientid', $advertiserId1); // ->get('clientid', $advertiserId1);
        $advertiserAccountId = $doClients->account_id;

        // Create an advertiser user
        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = $advertiserName;
        $doUser->email_address = $advertiserMail;
        $doUser->username = $advertiserUsername;
        $doUser->language = 'en';
        $userId = DataGenerator::generateOne($doUser);
        $doAdvertiserUser = OA_Dal::staticGetDO('users', $userId);
        $aAdvertiserUser = $doAdvertiserUser->toArray();

        // Link the advertiser user
        OA_Admin_UI_UserAccess::linkUserToAccount($userId, $doClients->account_id, [], []);

        // Create a campaign
        $doPlacements = OA_Dal::factoryDO('campaigns');
        $doPlacements->clientid = $advertiserId1;
        $doPlacements->campaignname = 'Default Campaign';
        $doPlacements->views = 50;
        $doPlacements->expire_time = $oCampaignDate->getDate(DATE_FORMAT_ISO);
        $placementId = DataGenerator::generateOne($doPlacements);
        $doPlacements = OA_Dal::staticGetDO('campaigns', $placementId);
        $aCampaign = $doPlacements->toArray();

        $result = $oEmail->sendCampaignImpendingExpiryEmail($oNowDate, $placementId);
        // No emails should be sent yet because the preferences weren't set
        $this->assertEquals(0, $result);

        // No entries in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->find();
        $this->assertFalse((bool) $doUserLog->fetch());

        // Create the preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_admin';
        $doPreferences->account_type = OA_ACCOUNT_ADMIN;
        $warnEmailAdminPreferenceId = DataGenerator::generateOne($doPreferences);

        // Set the admin preference
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailAdminPreferenceId;
        $doAccount_Preference_Assoc->value = 1;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Create the admin threshold preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_admin_impression_limit';
        $doPreferences->account_type = OA_ACCOUNT_ADMIN;
        $warnEmailAdminImpLimitPreferenceId = DataGenerator::generateOne($doPreferences);

        // Set the admin preference
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailAdminImpLimitPreferenceId;
        $doAccount_Preference_Assoc->value = 100;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Create the admin day warning
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_admin_day_limit';
        $doPreferences->account_type = OA_ACCOUNT_ADMIN;
        $warnEmailAdminDayLimitPreferenceId = DataGenerator::generateOne($doPreferences);

        // Set the admin preference
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailAdminDayLimitPreferenceId;
        $doAccount_Preference_Assoc->value = 2;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Set the agency preferences
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_manager';
        $doPreferences->account_type = OA_ACCOUNT_MANAGER;
        $warnEmailManagerPreferenceId = DataGenerator::generateOne($doPreferences);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $agencyAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailManagerPreferenceId;
        $doAccount_Preference_Assoc->value = 0;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_manager_impression_limit';
        $doPreferences->account_type = OA_ACCOUNT_MANAGER;
        $warnEmailManagerImpLimitPreferenceId = DataGenerator::generateOne($doPreferences);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $agencyAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailManagerImpLimitPreferenceId;
        $doAccount_Preference_Assoc->value = 100;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_manager_day_limit';
        $doPreferences->account_type = OA_ACCOUNT_MANAGER;
        $warnEmailManagerDayLimitPreferenceId = DataGenerator::generateOne($doPreferences);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $agencyAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailManagerDayLimitPreferenceId;
        $doAccount_Preference_Assoc->value = 2;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Set the advertiser preferences
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_advertiser';
        $doPreferences->account_type = OA_ACCOUNT_ADVERTISER;
        $warnEmailAdvertiserPreferenceId = DataGenerator::generateOne($doPreferences);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $advertiserAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailAdvertiserPreferenceId;
        $doAccount_Preference_Assoc->value = 0;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_advertiser_impression_limit';
        $doPreferences->account_type = OA_ACCOUNT_ADVERTISER;
        $warnEmailAdvertiserImpLimitPreferenceId = DataGenerator::generateOne($doPreferences);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $advertiserAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailAdvertiserImpLimitPreferenceId;
        $doAccount_Preference_Assoc->value = 100;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'warn_email_advertiser_day_limit';
        $doPreferences->account_type = OA_ACCOUNT_ADVERTISER;
        $warnEmailAdvertiserDayLimitPreferenceId = DataGenerator::generateOne($doPreferences);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $advertiserAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailAdvertiserDayLimitPreferenceId;
        $doAccount_Preference_Assoc->value = 2;
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Create another user linked to the advertiser account and ensure that an additional email is sent
        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = '2_' . $advertiserName;
        $doUser->email_address = '2_' . $advertiserMail;
        $doUser->username = '2_' . $advertiserUsername;
        $doUser->language = 'de';
        $advertiserUserId2 = DataGenerator::generateOne($doUser);
        $doAdvertiserUser2 = OA_Dal::staticGetDO('users', $advertiserUserId2);
        $aAdvertiserUser2 = $doAdvertiserUser2->toArray();

        // Link the advertiser user
        OA_Admin_UI_UserAccess::linkUserToAccount($advertiserUserId2, $doClients->account_id, [], []);

        // If the advertiser preference is off, then the advertiser should not be sent emails
        // even if the admin/manager preference is on
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $advertiserAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailAdvertiserPreferenceId;
        $doAccount_Preference_Assoc->value = 0;
        $doAccount_Preference_Assoc->update();

        // And turning off the manager preference should leave just agency emails (2)
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $agencyAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailManagerPreferenceId;
        $doAccount_Preference_Assoc->value = 0;
        $doAccount_Preference_Assoc->update();

        // -- The above sets up the environment for the tests below -- //

        // Check the body when passing in the admin user:
        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear $adminContact,\n\n";
        $expectedContents .= "The campaign belonging to $advertiserName shown below is due to end on $dateValue.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " There are currently no banners defined for this campaign.\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   $adminName, $adminCompany";

        // Clear cache
        $oEmail->clearCache();

        Language_Loader::load('default', $aAdminUser['language']);
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAdminUser, $advertiserId1, $placementId, $dateReason, $dateValue, 'admin');

        $this->assertEquals(1, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // One entry in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(1, count($aUserLog));
        $this->assertEquals(phpAds_actionWarningMailed, $aUserLog[0]['action']);

        // Turn off email logging and send mail again
        $aConf['email']['logOutgoing'] = false;
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $this->assertEquals(1, $numSent);

        // Still one entry in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(1, count($aUserLog));

        // Set email logging back to true
        $aConf['email']['logOutgoing'] = true;

        // Manager user
        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear {$aAgencyUser['contact_name']},\n\n";
        $expectedContents .= "The campaign belonging to $advertiserName shown below is due to end on $dateValue.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " There are currently no banners defined for this campaign.\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   " . $aConf['email']['fromName'] . ", " . $aConf['email']['fromCompany'];

        Language_Loader::load('default', $aAgencyUser['language']);
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAgencyUser, $advertiserId1, $placementId, $dateReason, $dateValue, 'manager');

        $this->assertEquals(1, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Should create another entry in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(2, count($aUserLog));

        // Use email from details instead of the owning account's details
        $aConf['email']['useManagerDetails'] = false;

        // Manager user
        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear {$aAgencyUser['contact_name']},\n\n";
        $expectedContents .= "The campaign belonging to $advertiserName shown below is due to end on $dateValue.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " There are currently no banners defined for this campaign.\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   " . $aConf['email']['fromName'] . ", " . $aConf['email']['fromCompany'];

        Language_Loader::load('default', $aAgencyUser['language']);
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAgencyUser, $advertiserId1, $placementId, $dateReason, $dateValue, 'manager');

        $this->assertEquals(1, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));


        // Use email from empty details and test that not Regards are added
        $aConf['email']['fromAddress'] = '';
        $aConf['email']['fromName'] = '';
        $aConf['email']['fromCompany'] = '';

        // Manager user
        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear {$aAgencyUser['contact_name']},\n\n";
        $expectedContents .= "The campaign belonging to $advertiserName shown below is due to end on $dateValue.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " There are currently no banners defined for this campaign.\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";

        Language_Loader::load('default', $aAgencyUser['language']);
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAgencyUser, $advertiserId1, $placementId, $dateReason, $dateValue, 'manager');

        $this->assertEquals(1, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $aConf['email']['useManagerDetails'] = true;
        $aConf['email']['fromAddress'] = $adminMail;
        $aConf['email']['fromName'] = $adminName;
        $aConf['email']['fromCompany'] = $adminCompany;

        // Should create another entry in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(4, count($aUserLog));

        // The following should never be sent because a campaign without banners should never deliver (and therefore never reach the "remaining" threshold)
        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear {$aAdminUser['contact_name']},\n\n";
        $expectedContents .= "The campaign belonging to $advertiserName shown below has less than $impValue impressions remaining.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " There are currently no banners defined for this campaign.\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   $adminName, $adminCompany";

        Language_Loader::load('default', $aAdminUser['language']);
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oNowDate, $placementId);
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAdminUser, $advertiserId1, $placementId, $impReason, $impValue, 'admin');
        $this->assertEquals(0, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear {$aAgencyUser['contact_name']},\n\n";
        $expectedContents .= "The campaign belonging to $advertiserName shown below has less than $impValue impressions remaining.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " There are currently no banners defined for this campaign.\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   " . $aConf['email']['fromName'] . ", " . $aConf['email']['fromCompany'];

        Language_Loader::load('default', $aAgencyUser['language']);
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oNowDate, $placementId);
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAgencyUser, $advertiserId1, $placementId, $impReason, $impValue, 'manager');
        $this->assertEquals(0, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Emails not sent, nothing new in userlog
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(4, count($aUserLog));

        // Add some banners and retest
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId;
        $doBanners->description = 'Test Banner';
        $doBanners->url = '';
        $bannerId1 = DataGenerator::generateOne($doBanners);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId;
        $doBanners->description = 'Test Banner';
        $doBanners->url = 'http://www.fornax.net/';
        $bannerId2 = DataGenerator::generateOne($doBanners);

        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear {$aAdminUser['contact_name']},\n\n";
        $expectedContents .= "The campaign belonging to $advertiserName shown below is due to end on $dateValue.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " Banner [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   $adminName, $adminCompany";

        Language_Loader::load('default', $aAdminUser['language']);
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAdminUser, $advertiserId1, $placementId, $dateReason, $dateValue, 'admin');
        $this->assertEquals(1, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(5, count($aUserLog));

        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear {$aAdvertiserUser['contact_name']},\n\n";
        $expectedContents .= "Your campaign shown below is due to end on $dateValue.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " Banner [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   $agencyContact, $agencyName";

        Language_Loader::load('default', $aAdvertiserUser['language']);
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAdvertiserUser, $advertiserId1, $placementId, $dateReason, $dateValue, 'advertiser');
        $this->assertEquals(1, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(6, count($aUserLog));

        // Clear userlog table
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->whereAdd('1=1');
        $doUserLog->delete(DB_DATAOBJECT_WHEREADD_ONLY);

        // Enable the warn_email_advertiser preference and retest
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $advertiserAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailAdvertiserPreferenceId;
        $doAccount_Preference_Assoc->value = 1;
        $doAccount_Preference_Assoc->update();

        // Clear cache
        $oEmail->clearCache();

        // So should now send 1 admin and 2 advertiser emails
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $this->assertEquals(3, $numSent);

        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(3, count($aUserLog));

        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear $adminContact,\n\n";
        $expectedContents .= "The campaign belonging to $advertiserName shown below has less than $impValue impressions remaining.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " Banner [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   $adminName, $adminCompany";

        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAdminUser, $advertiserId1, $placementId, $impReason, $impValue, 'admin');
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $this->assertEquals(3, $numSent);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(6, count($aUserLog));

        // Clear cache
        $oEmail->clearCache();

        // Enable the warn_email_manager preference and retest
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $agencyAccountId;
        $doAccount_Preference_Assoc->preference_id = $warnEmailManagerPreferenceId;
        $doAccount_Preference_Assoc->value = 1;
        $doAccount_Preference_Assoc->update();
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $this->assertEquals(4, $numSent);

        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(10, count($aUserLog));

        // Turn off email logging and send mail again
        $aConf['email']['logOutgoing'] = false;
        $numSent = $oEmail->sendCampaignImpendingExpiryEmail($oTwoDaysPriorDate, $placementId);
        $this->assertEquals(4, $numSent);

        // No new entries in user log
        $doUserLog = OA_Dal::factoryDO('userlog');
        $doUserLog->action = phpAds_actionWarningMailed;
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(10, count($aUserLog));

        // Set email logging back to true
        $aConf['email']['logOutgoing'] = true;

        $expectedSubject = "Impending campaign expiration: $advertiserName";
        $expectedContents = "Dear {$aAdvertiserUser['contact_name']},\n\n";
        $expectedContents .= "Your campaign shown below has less than $impValue impressions remaining.\n\n";
        $expectedContents .= "As a result, the campaign will soon be automatically disabled, and the\n";
        $expectedContents .= "following banners in the campaign will also be disabled:\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " Banner [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Regards,\n   $agencyContact, $agencyName";

        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAdvertiserUser, $advertiserId1, $placementId, $impReason, $impValue, 'advertiser');
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Check that advertiser2's email is send in their desired language (german)
        $expectedSubject = "Bevorstehende Deaktivierung der Kampagne: $advertiserName";
        $expectedContents = "Sehr geehrte(r) {$aAdvertiserUser2['contact_name']},\n\n";
        $expectedContents .= "Unten angegebene Ihre Kampagne hat weniger als {$impValue} Impressions übrig.\n\n";
        $expectedContents .= "Auf Grund dessen wird die Kampagne bald deaktiviert und weiter unten angegebene Banner aus dieser Kampagne werden deaktiviert:\n";
        $expectedContents .= "\nKampagne [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid=$placementId&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "-------------------------------------------------------\n\n";
        $expectedContents .= " Banner [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner [id$bannerId2] Test Banner\n";
        $expectedContents .= "  verknüpft mit: http://www.fornax.net/\n\n";
        $expectedContents .= "-------------------------------------------------------\n\n\n";
        $expectedContents .= "Mit freundlichem Gruß\n   $agencyContact, $agencyName";
        $aResult = $oEmail->prepareCampaignImpendingExpiryEmail($aAdvertiserUser2, $advertiserId1, $placementId, $impReason, $impValue, 'advertiser');
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        DataGenerator::cleanUp(['accounts', 'account_user_assoc']);
    }

    /**
     * Tests that an e-mail advising a placement has been activated is able to
     * be generated correctly.
     *
     */
    public function testPrepareActivateDeactivatePlacementEmail(): void
    {
        $adminContact = 'Andrew Hill';
        $adminName = 'OpenX Limited';
        $adminMail = 'send@example.com';
        $adminCompany = 'Admin company name';

        $adminAccountId = 100;
        $agencyName = 'Agency Ltd.';
        $agencyContact = 'Mr. Foo Bar Agency';
        $agencyMail = 'send@agency.com';

        $advertiserName = 'Foo Client';
        $advertiserMail = 'advertiser@example.com';
        $advertiserUsername = 'advertiserusername';

        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['webpath']['admin'] = 'example.com';
        $aConf['email']['fromAddress'] = $adminMail;
        $aConf['email']['fromName'] = $adminName;
        $aConf['email']['fromCompany'] = $adminCompany;
        $aConf['email']['useManagerDetails'] = true;
        $aConf['email']['logOutgoing'] = true;

        $oEmail = $this->createPartialMock(OA_Email::class, ['sendMail']);
        $oEmail->method('sendMail')->willReturn(true);

        $GLOBALS['_MAX']['PREF'] = [];

        // Prepare an admin user
        // Create the admin account
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_name = 'System Administrator';
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        $adminAccountId = DataGenerator::generateOne($doAccounts);

        // Setup the admin account id
        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'admin_account_id';
        $doAppVar->value = $adminAccountId;

        // Create a user
        $doAdminUser = OA_Dal::factoryDO('users');
        $doAdminUser->contact_name = $adminContact;
        $doAdminUser->email_address = $adminMail;
        $doAdminUser->username = $adminName;
        $doAdminUser->password = md5('password');
        $doAdminUser->language = 'en';
        $doAdminUser->default_account_id = $adminAccountId;
        $adminUserId = DataGenerator::generateOne($doAdminUser);
        $doAdminUser = OA_Dal::staticGetDO('users', $adminUserId);
        $aAdminUser = $doAdminUser->toArray();

        // Create admin account-user association
        $doAUA = OA_Dal::factoryDO('account_user_assoc');
        $doAUA->account_id = $adminAccountId;
        $doAUA->user_id = $adminUserId;
        $doAUA->insert();

        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = $agencyName;
        $doAgency->contact = $agencyContact;
        $doAgency->email = $agencyMail;
        $agencyId = DataGenerator::generateOne($doAgency);
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId); //get('agencyid', $agencyId);
        $agencyAccountId = $doAgency->account_id;

        // Prepare an agency user
        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = $agencyContact;
        $doUser->email_address = $agencyMail;
        $doUser->username = $agencyName;
        $doUser->language = 'en';
        $agencyUserId = DataGenerator::generateOne($doUser);
        $doAgencyUser = OA_Dal::staticGetDO('users', $agencyUserId);
        $aAgencyUser = $doAgencyUser->toArray();

        // Agency user
        OA_Admin_UI_UserAccess::linkUserToAccount($agencyUserId, $doAgency->account_id, [], []);

        // Generate an advertiser owned by the agency
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;
        $doClients->clientname = $advertiserName;
        $doClients->email = 'advertiser_default@example.com';
        $advertiserId1 = DataGenerator::generateOne($doClients);
        $doClients = OA_Dal::staticGetDO('clients', 'clientid', $advertiserId1);
        $advertiserAccountId = $doClients->account_id;

        // Create an advertiser user
        $doUser = OA_Dal::factoryDO('users');
        $doUser->contact_name = $advertiserName;
        $doUser->email_address = $advertiserMail;
        $doUser->username = $advertiserUsername;
        $doUser->language = 'en';
        $userId = DataGenerator::generateOne($doUser);
        $doAdvertiserUser = OA_Dal::staticGetDO('users', $userId);
        $aAdvertiserUser = $doAdvertiserUser->toArray();

        // Link the advertiser user
        OA_Admin_UI_UserAccess::linkUserToAccount($userId, $doClients->account_id, [], []);

        // Create a campaign
        $doPlacements = OA_Dal::factoryDO('campaigns');
        $doPlacements->clientid = $advertiserId1;
        $doPlacements->campaignname = 'Default Campaign';
        $placementId = DataGenerator::generateOne($doPlacements);

        // Prepare banners
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId;
        $doBanners->description = 'Test Banner';
        $doBanners->url = '';
        $bannerId1 = DataGenerator::generateOne($doBanners);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $placementId;
        $doBanners->description = 'Test Banner';
        $doBanners->url = 'http://www.fornax.net/';
        $bannerId2 = DataGenerator::generateOne($doBanners);

        // Two copy should be sent (different emails addresses)
        // One copy to the user and another one to the Advertiser
        $result = $oEmail->sendCampaignActivatedDeactivatedEmail($placementId);
        $this->assertEquals(2, $result);

        $doUserLog = OA_Dal::factoryDO('userlog');
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(2, count($aUserLog));
        $this->assertEquals(phpAds_actionActivationMailed, $aUserLog[0]['action']);

        // Turn off email logging and send mail again
        $aConf['email']['logOutgoing'] = false;
        $result = $oEmail->sendCampaignActivatedDeactivatedEmail($placementId);
        $this->assertEquals(2, $result);

        // No new entries in user log
        $doUserLog = OA_Dal::factoryDO('userlog');
        $aUserLog = $doUserLog->getAll();
        $this->assertEquals(2, count($aUserLog));

        // Set email logging back to true
        $aConf['email']['logOutgoing'] = true;

        $aResult = $oEmail->prepareCampaignActivatedDeactivatedEmail($aAdvertiserUser, $placementId);

        // Check the contents of the generated email are correct
        $expectedSubject = 'Campaign activated: Foo Client';
        $expectedContents = "Dear {$aAdvertiserUser['contact_name']},\n\n";
        $expectedContents .= 'Your campaign shown below has been activated because' . "\n";
        $expectedContents .= 'the campaign activation date has been reached.' . "\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid={$placementId}&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner  [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "\n";
        $expectedContents .= "Regards,\n   {$agencyContact}, {$agencyName}";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        // Check for a campaign that should be deactivated
        $expectedSubject = 'Campaign deactivated: Foo Client';
        $expectedContents = "Dear {$aAdvertiserUser['contact_name']},\n\n";
        $expectedContents .= 'Your campaign shown below has been deactivated because:' . "\n";
        $expectedContents .= '  - there are no Impressions remaining.' . "\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid={$placementId}&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner  [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "\n";
        $expectedContents .= "Regards,\n   {$agencyContact}, {$agencyName}";
        $aResult = $oEmail->prepareCampaignActivatedDeactivatedEmail($aAdvertiserUser, $placementId, OX_CAMPAIGN_DISABLED_IMPRESSIONS);
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $aResult = $oEmail->prepareCampaignActivatedDeactivatedEmail($aAdvertiserUser, $placementId, OX_CAMPAIGN_DISABLED_CLICKS);
        $expectedSubject = 'Campaign deactivated: Foo Client';
        $expectedContents = "Dear {$aAdvertiserUser['contact_name']},\n\n";
        $expectedContents .= 'Your campaign shown below has been deactivated because:' . "\n";
        $expectedContents .= '  - there are no Clicks remaining.' . "\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid={$placementId}&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner  [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "\n";
        $expectedContents .= "Regards,\n   {$agencyContact}, {$agencyName}";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $aResult = $oEmail->prepareCampaignActivatedDeactivatedEmail($aAdvertiserUser, $placementId, OX_CAMPAIGN_DISABLED_CONVERSIONS);
        $expectedSubject = 'Campaign deactivated: Foo Client';
        $expectedContents = "Dear {$aAdvertiserUser['contact_name']},\n\n";
        $expectedContents .= 'Your campaign shown below has been deactivated because:' . "\n";
        $expectedContents .= '  - there are no Sales remaining.' . "\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid={$placementId}&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner  [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "\n";
        $expectedContents .= "Regards,\n   {$agencyContact}, {$agencyName}";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $aResult = $oEmail->prepareCampaignActivatedDeactivatedEmail($aAdvertiserUser, $placementId, OX_CAMPAIGN_DISABLED_DATE);
        $expectedSubject = 'Campaign deactivated: Foo Client';
        $expectedContents = "Dear {$aAdvertiserUser['contact_name']},\n\n";
        $expectedContents .= 'Your campaign shown below has been deactivated because:' . "\n";
        $expectedContents .= '  - the expiration date has been reached.' . "\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid={$placementId}&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner  [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "\n";
        $expectedContents .= "Regards,\n   {$agencyContact}, {$agencyName}";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        $reason = 0 | OX_CAMPAIGN_DISABLED_IMPRESSIONS | OX_CAMPAIGN_DISABLED_CLICKS | OX_CAMPAIGN_DISABLED_DATE;
        $aResult = $oEmail->prepareCampaignActivatedDeactivatedEmail($aAdvertiserUser, $placementId, $reason);
        $expectedSubject = 'Campaign deactivated: Foo Client';
        $expectedContents = "Dear {$aAdvertiserUser['contact_name']},\n\n";
        $expectedContents .= 'Your campaign shown below has been deactivated because:' . "\n";
        $expectedContents .= '  - there are no Impressions remaining' . "\n";
        $expectedContents .= '  - there are no Clicks remaining' . "\n";
        $expectedContents .= '  - the expiration date has been reached.' . "\n";
        $expectedContents .= "\nCampaign [id$placementId] Default Campaign\n";
        $expectedContents .= "http://{$aConf['webpath']['admin']}/stats.php?clientid=$advertiserId1&campaignid={$placementId}&statsBreakdown=day&entity=campaign&breakdown=history&period_preset=all_stats&period_start=&period_end=\n";
        $expectedContents .= "=======================================================\n\n";
        $expectedContents .= " Banner  [id$bannerId1] Test Banner\n\n";
        $expectedContents .= " Banner  [id$bannerId2] Test Banner\n";
        $expectedContents .= "  linked to: http://www.fornax.net/\n\n";
        $expectedContents .= "\n";
        $expectedContents .= "Regards,\n   {$agencyContact}, {$agencyName}";
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $this->assertEquals($expectedSubject, $aResult['subject']);
        $this->assertEquals(str_replace("\r", "", $expectedContents), str_replace("\r", "", $aResult['contents']));

        TestEnv::restoreEnv();
    }

    public function testConvertStartEndDate(): void
    {
        $oEmail = $this->createPartialMock(OA_Email::class, ['sendMail']);
        $oEmail->method('sendMail')->willReturn(true);

        // UTC, no start
        $oStartDate = null;
        $oEndDate = new Date('2009-01-07 00:05:00');
        $oTimezone = new Date_TimeZone('UTC');
        $oEmail->convertStartEndDate($oStartDate, $oEndDate, $oTimezone);
        $this->assertNull($oStartDate);
        $this->assertEquals('2009-01-06 23:59:59', $oEndDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals($oEndDate->tz, $oTimezone);

        // UTC
        $oStartDate = new Date('2009-01-01 00:05:00');
        $oEndDate = new Date('2009-01-07 00:05:00');
        $oTimezone = new Date_TimeZone('UTC');
        $oEmail->convertStartEndDate($oStartDate, $oEndDate, $oTimezone);
        $this->assertEquals('2009-01-01 00:00:00', $oStartDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals('2009-01-06 23:59:59', $oEndDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals($oEndDate->tz, $oTimezone);

        // PST
        $oStartDate = new Date('2009-01-01 00:05:00');
        $oEndDate = new Date('2009-01-07 00:05:00');
        $oTimezone = new Date_TimeZone('America/Los_Angeles');
        $oEmail->convertStartEndDate($oStartDate, $oEndDate, $oTimezone);
        $this->assertEquals('2008-12-31 00:00:00', $oStartDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals('2009-01-05 23:59:59', $oEndDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals($oEndDate->tz, $oTimezone);

        // PST, running at 10am
        $oStartDate = new Date('2009-01-01 10:05:00');
        $oEndDate = new Date('2009-01-07 10:05:00');
        $oTimezone = new Date_TimeZone('America/Los_Angeles');
        $oEmail->convertStartEndDate($oStartDate, $oEndDate, $oTimezone);
        $this->assertEquals('2009-01-01 00:00:00', $oStartDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals('2009-01-06 23:59:59', $oEndDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals($oEndDate->tz, $oTimezone);

        // CET
        $oStartDate = new Date('2009-01-01 00:05:00');
        $oEndDate = new Date('2009-01-07 00:05:00');
        $oTimezone = new Date_TimeZone('Europe/Paris');
        $oEmail->convertStartEndDate($oStartDate, $oEndDate, $oTimezone);
        $this->assertEquals('2009-01-01 00:00:00', $oStartDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals('2009-01-06 23:59:59', $oEndDate->format('%Y-%m-%d %H:%M:%S'));
        $this->assertEquals($oEndDate->tz, $oTimezone);
    }

    public function testQuoteHeaderText(): void
    {
        $this->assertEquals('foo', OA_Email::quoteHeaderText('foo'));

        $GLOBALS['phpAds_CharSet'] = null;

        $this->assertEquals('foò', OA_Email::quoteHeaderText('foò'));

        $GLOBALS['phpAds_CharSet'] = 'utf-8';

        $this->assertEquals('=?utf-8?Q?fo=C3=B2?=', OA_Email::quoteHeaderText('foò'));
    }

    public function testEmailBodyLineBreaks(): void
    {
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignname = "Campaign\nInjected campaign line";

        $doCampaignsEncoded = OA_Dal::factoryDO('campaigns');
        $doCampaignsEncoded->campaignname = 'Campaign&#10;Injected campaign line&amp;#13;&amp;#10;Injected again';
        $campaignIdEncoded = DataGenerator::generateOne($doCampaignsEncoded, true);
        $doCampaignsEncoded = OA_Dal::staticGetDO('campaigns', $campaignIdEncoded);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignIdEncoded;
        $doBanners->description = 'Banner&#x0A;Injected banner line';
        $doBanners->url = 'https://example.com/&#10;Injected URL line';
        DataGenerator::generateOne($doBanners);
        $campaignId = DataGenerator::generateOne($doCampaigns, true);
        $doCampaigns = OA_Dal::staticGetDO('campaigns', $campaignId);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->description = "Banner\r\nInjected banner line";
        $doBanners->url = "https://example.com/\nInjected URL line";
        DataGenerator::generateOne($doBanners);

        $oEmail = new OA_Email();
        $aBodies = [
            $oEmail->_prepareCampaignActivatedDeactivatedEmailBody($doCampaigns->toArray()),
            $oEmail->_prepareCampaignImpendingExpiryEmailBody($doCampaigns->clientid, $doCampaigns->toArray()),
            $oEmail->_prepareCampaignActivatedDeactivatedEmailBody($doCampaignsEncoded->toArray()),
            $oEmail->_prepareCampaignImpendingExpiryEmailBody($doCampaignsEncoded->clientid, $doCampaignsEncoded->toArray()),
        ];

        foreach ($aBodies as $body) {
            // sendMail() decodes the HTML entities in the body
            $body = html_entity_decode($body, ENT_QUOTES);
            $this->assertDoesNotMatchRegularExpression('/^Injected/m', $body);
            $this->assertMatchesRegularExpression('/Injected URL line/', $body);
        }

        DataGenerator::cleanUp();
    }
}
