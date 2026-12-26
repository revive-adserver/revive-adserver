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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use OA_Dal;
use TestEnv;
use DataGenerator;
use Date;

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
class Data_intermediate_adTest extends DalTestCase
{
    public $dalData_intermediate_ad;

    private $aIds;
    private $aIds2;

    protected function setUp(): void
    {
        $this->dalData_intermediate_ad = OA_Dal::factoryDAL('data_intermediate_ad');

        $rsDal = $this->dalData_intermediate_ad->getDeliveredByCampaign(123);
        $aDelivered = $rsDal->toArray();
        foreach ($aDelivered as $delivered) {
            $this->assertNull($delivered);
        }
        $this->aIds = TestEnv::loadData('data_intermediate_ad_001');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testGetDeliveredByCampaign(): void
    {
        $impressions = 123;
        $clicks = 45;
        $conversions = 67;
        $campaignId = $this->aIds['campaigns'][0];

        $rsDal = $this->dalData_intermediate_ad->getDeliveredByCampaign($campaignId);
        $aDelivered = $rsDal->toArray();
        $howMany = 2;
        $this->assertEquals($aDelivered['impressions_delivered'], $howMany * $impressions);
        $this->assertEquals($aDelivered['clicks_delivered'], $howMany * $clicks);
        $this->assertEquals($aDelivered['conversions_delivered'], $howMany * $conversions);
    }

    public function testGetDeliveredEcpmCampainImpressionsByAgency(): void
    {
        $this->aIds2 = TestEnv::loadData('data_intermediate_ad_002');

        $impressions = 123;
        $agencyId = $this->aIds2['agency'][0];
        $campaignId = $this->aIds2['campaigns'][0];
        $day = '2007-04-04';
        $oDate = new Date($day . '00:00:00');

        $aDelivered = $this->dalData_intermediate_ad->getDeliveredEcpmCampainImpressionsByAgency($agencyId, $oDate);
        $howMany = 2;
        $this->assertEquals($aDelivered[$campaignId], $howMany * $impressions);
    }

    public function testAddConversion(): void
    {
        $day = '2007-04-04';
        $hour = 17;
        $total_basket_value = 100.00;
        $creative_id = 4;
        $zone_id = 5;
        $bannerId = $this->aIds['banners'][0];
        $dataIntermediateAdId = $this->aIds['dataIA'][0];

        $result = $this->dalData_intermediate_ad->addConversion(
            '+',
            $basketValue = 12,
            $numItems = 4,
            $bannerId,
            $creative_id,
            $zone_id,
            $day,
            $hour,
        );

        $doData_intermediate_ad = OA_Dal::staticGetDO('data_intermediate_ad', $dataIntermediateAdId);

        $this->assertEquals($doData_intermediate_ad->total_basket_value, $total_basket_value + $basketValue);
    }

    /**
     * The row has 4 conversions recorded at 10 each, and the price is now 12
     */
    public function testAddConversionRevenue(): void
    {
        $otherBannerId = $this->createBanner(MAX_FINANCE_CPA, 3);
        $bannerId = $this->createBanner(MAX_FINANCE_CPA, 12);
        $id = $this->createSummary($bannerId, 4, 40);
        $aOtherIds = [
            'zone' => $this->createSummary($bannerId, 4, 40, ['zone_id' => 6]),
            'creative' => $this->createSummary($bannerId, 4, 40, ['creative_id' => 5]),
            'hour' => $this->createSummary($bannerId, 4, 40, ['date_time' => '2007-04-04 18:00:00']),
            'banner' => $this->createSummary($otherBannerId, 4, 40),
        ];

        $this->addConversionToSummary('+', $bannerId);
        $this->assertSummary(5, 52, $id);

        // The price of the removed conversion is the average: 52 / 5
        $this->addConversionToSummary('-', $bannerId);
        $this->assertSummary(4, 41.6, $id);

        foreach ($aOtherIds as $other => $otherId) {
            $this->assertSummary(4, 40, $otherId, "Other {$other}");
        }
    }

    public function testAddConversionRevenueSamePrice(): void
    {
        $bannerId = $this->createBanner(MAX_FINANCE_CPA, 10);
        $id = $this->createSummary($bannerId, 4, 40);

        $this->addConversionToSummary('+', $bannerId);
        $this->assertSummary(5, 50, $id);

        foreach ([4 => 40, 3 => 30, 2 => 20, 1 => 10, 0 => 0] as $conversions => $revenue) {
            $this->addConversionToSummary('-', $bannerId);
            $this->assertSummary($conversions, $revenue, $id);
        }
    }

    public function testAddConversionRevenueNotRecorded(): void
    {
        $bannerId = $this->createBanner(MAX_FINANCE_CPA, 12);
        $id = $this->createSummary($bannerId, 0, OX_DATAOBJECT_NULL);

        $this->addConversionToSummary('+', $bannerId);
        $this->assertSummary(1, 12, $id);
    }

    #[DataProvider('otherRevenueTypes')]
    public function testAddConversionRevenueOtherTypes(int $revenueType): void
    {
        $bannerId = $this->createBanner($revenueType, 12);
        $id = $this->createSummary($bannerId, 4, 40);

        $this->addConversionToSummary('+', $bannerId);
        $this->assertSummary(5, 40, $id);

        $this->addConversionToSummary('-', $bannerId);
        $this->assertSummary(4, 40, $id);
    }

    public static function otherRevenueTypes(): array
    {
        return [
            'CPM' => [MAX_FINANCE_CPM],
            'CPC' => [MAX_FINANCE_CPC],
            'Monthly tenancy' => [MAX_FINANCE_MT],
        ];
    }

    /**
     * The intermediate table has no revenue
     */
    public function testAddConversionIntermediateCpa(): void
    {
        $doData_intermediate_ad = OA_Dal::factoryDO('data_intermediate_ad');
        $doData_intermediate_ad->ad_id = $this->createBanner(MAX_FINANCE_CPA, 12);
        $doData_intermediate_ad->creative_id = 4;
        $doData_intermediate_ad->zone_id = 5;
        $doData_intermediate_ad->date_time = '2007-04-04 17:00:00';
        $doData_intermediate_ad->conversions = 4;
        $id = DataGenerator::generateOne($doData_intermediate_ad);

        $this->dalData_intermediate_ad->addConversion('+', 0, 0, $doData_intermediate_ad->ad_id, 4, 5, '2007-04-04', 17);

        $this->assertEquals(5, OA_Dal::staticGetDO('data_intermediate_ad', $id)->conversions);
    }

    private function createBanner(int $revenueType, float $revenue): int
    {
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $this->aIds['clients'][1];
        $doCampaigns->revenue_type = $revenueType;
        $doCampaigns->revenue = $revenue;

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = DataGenerator::generateOne($doCampaigns);
        $doBanners->acls_updated = '2007-04-03 18:39:45';

        return DataGenerator::generateOne($doBanners);
    }

    private function createSummary(int $bannerId, int $conversions, $revenue, array $aData = []): int
    {
        $doData_summary_ad_hourly = OA_Dal::factoryDO('data_summary_ad_hourly');
        $doData_summary_ad_hourly->ad_id = $bannerId;
        $doData_summary_ad_hourly->creative_id = 4;
        $doData_summary_ad_hourly->zone_id = 5;
        $doData_summary_ad_hourly->date_time = '2007-04-04 17:00:00';
        $doData_summary_ad_hourly->conversions = $conversions;
        $doData_summary_ad_hourly->total_revenue = $revenue;
        foreach ($aData as $field => $value) {
            $doData_summary_ad_hourly->$field = $value;
        }

        return DataGenerator::generateOne($doData_summary_ad_hourly);
    }

    private function addConversionToSummary(string $operation, int $bannerId): void
    {
        $this->dalData_intermediate_ad->addConversion($operation, 0, 0, $bannerId, 4, 5, '2007-04-04', 17, 'data_summary_ad_hourly');
    }

    private function assertSummary(int $conversions, float $revenue, int $id, string $message = ''): void
    {
        $doData_summary_ad_hourly = OA_Dal::staticGetDO('data_summary_ad_hourly', $id);

        $this->assertEquals($conversions, $doData_summary_ad_hourly->conversions, $message);
        $this->assertEquals($revenue, $doData_summary_ad_hourly->total_revenue, $message);
    }

    /*
        function testGetDeliveredByCampaign()
        {
            // Ensure that there is no data in the data_intermediate_ad to begin with
            $rsDal = $this->dalData_intermediate_ad->getDeliveredByCampaign(123);
            $aDelievered = $rsDal->toArray();
            foreach ($aDelievered as $delivered) {
                $this->assertNull($delivered);
            }

            // Add a banner that will not have any intermediate data
            $doBanners = OA_Dal::factoryDO('banners');
            $doBanners->acls_updated = '2007-04-03 18:39:45';
            $aData = array(
                'reportlastdate' => array('2007-04-03 18:39:45')
            );
            $dg = new DataGenerator();
            $dg->setData('clients', $aData);
            $aBannerIds = $dg->generate($doBanners, 1, true);

            // Add the test banner that will have intermediate data
            $doBanners = OA_Dal::factoryDO('banners');
            $doBanners->acls_updated = '2007-04-03 18:39:45';
            $aData = array(
                'reportlastdate' => array('2007-04-03 18:39:45')
            );

            $dg = new DataGenerator();
            $dg->setData('clients', $aData);
            $aBannerIds = $dg->generate($doBanners, 1, true);
            $campaignId = DataGenerator::getReferenceId('campaigns');

            // Prepare the data for the data_intermediate_ad table,
            // there are 3 records being inserted.
            $aData = array(
                // Use the second banners' $bannerId value for the
                // first two records, and ID 3 (a fake ID) for the
                // third value
                'ad_id'          => array($aBannerIds[0], $aBannerIds[0], 3),
                // Use the same values for all records from here on
                'impressions'    => array($impressions = 123),
                'clicks'         => array($clicks = 45),
                'conversions'    => array($conversions = 67),
                'day'            => array('2007-04-04'),
                'interval_start' => array('2007-04-04 17:00:00'),
                'interval_end'   => array('2007-04-04 17:59:59')
            );

            $dg = new DataGenerator();
            $dg->setData('data_intermediate_ad', $aData);
            $dg->generate('data_intermediate_ad', 3);

            // Test
            $rsDal = $this->dalData_intermediate_ad->getDeliveredByCampaign($campaignId);
            $aDelievered = $rsDal->toArray();
            $howMany = 2;
            $this->assertEqual($aDelievered['impressions_delivered'], $howMany * $impressions);
            $this->assertEqual($aDelievered['clicks_delivered'], $howMany * $clicks);
            $this->assertEqual($aDelievered['conversions_delivered'], $howMany * $conversions);
        }

        function testAddConversion()
        {
            // Ensure that there is no data in the data_intermediate_ad to begin with
            $rsDal = $this->dalData_intermediate_ad->getDeliveredByCampaign(123);
            $aDelievered = $rsDal->toArray();
            foreach ($aDelievered as $delivered) {
                $this->assertNull($delivered);
            }

            // Add a banner that will not have any intermediate data
            $doBanners = OA_Dal::factoryDO('banners');
            $doBanners->acls_updated = '2007-04-03 18:39:45';
            $aData = array(
                'reportlastdate' => array('2007-04-03 18:39:45')
            );
            $dg = new DataGenerator();
            $dg->setData('clients', $aData);
            $aBannerIds = $dg->generate($doBanners, 1, true);

            // Add the test banner that will have intermediate data
            $doBanners = OA_Dal::factoryDO('banners');
            $doBanners->acls_updated = '2007-04-03 18:39:45';
            $aData = array(
                'reportlastdate' => array('2007-04-03 18:39:45')
            );
            $dg = new DataGenerator();
            $dg->setData('clients', $aData);
            $aBannerIds = $dg->generate($doBanners, 1, true);
            $bannerId = $aBannerIds[0];
            $campaignId = DataGenerator::getReferenceId('campaigns');

            // Prepare the data for the data_intermediate_ad table,
            // there is one record being inserted.
            $day  = '2007-04-04';
            $hour = 17;
            $aData = array(
                'ad_id'              => array($bannerId),
                'conversions'        => array($conversions = 67),
                'total_basket_value' => array($total_basket_value = 100.00),
                'total_num_items'    => array($total_num_items = 100),
                'creative_id'        => array($creative_id = 4),
                'zone_id'            => array($zone_id = 5),
                'date_time'          => array(sprintf('%s %02d:00:00', $day, $hour)),
                'interval_start'     => array(sprintf('%s %02d:00:00', $day, $hour)),
                'interval_end'       => array(sprintf('%s %02d:59:59', $day, $hour))
            );
            $dg = new DataGenerator();
            $dg->setData('data_intermediate_ad', $aData);
            $dataIntermediateAdId = $dg->generateOne('data_intermediate_ad');

            $this->dalData_intermediate_ad->addConversion(
                '+',
                $basketValue = 12,
                $numItems = 4,
                $bannerId,
                $creative_id,
                $zone_id,
                $day,
                $hour
            );

            $doData_intermediate_ad = OA_Dal::staticGetDO('data_intermediate_ad', $dataIntermediateAdId);

            $this->assertEqual($doData_intermediate_ad->total_basket_value, $total_basket_value+$basketValue);
        }
    */
}
