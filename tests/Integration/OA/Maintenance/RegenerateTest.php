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

namespace RV\Tests\Integration\OA\Maintenance;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use DataGenerator;
use Date;
use OA_Dal;
use OA_Maintenance_Regenerate;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Maintenance/Regenerate.php';
#[Group('mtc')]
class RegenerateTest extends TestCase
{
    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testClearIntermediateAndSummaryTables(): void
    {
        $oStartDate = new Date('2006-05-09 13:00:00');
        $oEndDate = new Date('2006-05-09 13:59:59');

        $aTestDates = [ 1 => [ 'start' => new Date('2006-05-09 13:10:00'), 'end' => new Date('2006-05-09 13:14:59')],
            2 => [ 'start' => new Date('2006-05-09 12:00:00'), 'end' => new Date('2006-05-09 12:59:59')],
            3 => [ 'start' => new Date('2006-05-09 13:55:00'), 'end' => new Date('2006-05-09 12:59:59')] ];

        // Create some test data
        foreach ($aTestDates as $key => $aDates) {
            $doIntermediateAdConnection = OA_Dal::factoryDO('data_intermediate_ad_connection');
            $doIntermediateAdConnection->tracker_date_time = $aDates['start']->format('%Y-%m-%d %H:%M:%S');
            $aIntermediateAdConnectionId[$key] = DataGenerator::generateOne($doIntermediateAdConnection);

            $doDataIntermediateAdVariableValue = OA_Dal::factoryDO('data_intermediate_ad_variable_value');
            $doDataIntermediateAdVariableValue->data_intermediate_ad_connection_id = $aIntermediateAdConnectionId[$key];
            $aDataIntermediateAdVariableValueId[$key] = DataGenerator::generateOne($doDataIntermediateAdVariableValue);

            $doDataIntermediateAd = OA_Dal::factoryDO('data_intermediate_ad');
            $doDataIntermediateAd->interval_start = $aDates['start']->format('%Y-%m-%d %H:%M:%S');
            $doDataIntermediateAd->interval_end = $aDates['end']->format('%Y-%m-%d %H:%M:%S');
            $aDataIntermediateAdId[$key] = DataGenerator::generateOne($doDataIntermediateAd);

            $doDataSummaryAdHourly = OA_Dal::factoryDO('data_summary_ad_hourly');
            $doDataSummaryAdHourly->date_time = $aDates['start']->format('%Y-%m-%d %H:00:00');
            $aDataSummaryAdHourlyId[$key] = DataGenerator::generateOne($doDataSummaryAdHourly);

            $doDataSummaryAdZoneAssoc = OA_Dal::factoryDO('data_summary_ad_zone_assoc');
            $doDataSummaryAdZoneAssoc->interval_start = $aDates['start']->format('%Y-%m-%d %H:%M:%S');
            $doDataSummaryAdZoneAssoc->interval_end = $aDates['end']->format('%Y-%m-%d %H:%M:%S');
            $aDataSummaryAdZoneAssocId[$key] = DataGenerator::generateOne($doDataSummaryAdZoneAssoc);
        }

        OA_Maintenance_Regenerate::clearIntermediateAndSummaryTables($oStartDate, $oEndDate);

        // Check if proper rows was deleted
        foreach ($aIntermediateAdConnectionId as $key => $intermediateAdConnectionId) {
            $adoIntermediateAdConnection[$key] = OA_Dal::staticGetDO('data_intermediate_ad_connection', $aIntermediateAdConnectionId[$key]);
            $adoDataIntermediateAdVariableValue[$key] = OA_Dal::staticGetDO('data_intermediate_ad_variable_value', $aDataIntermediateAdVariableValueId[$key]);
            $adoDataIntermediateAd[$key] = OA_Dal::staticGetDO('data_intermediate_ad', $aDataIntermediateAdId[$key]);
            $adoDataSummaryAdHourly[$key] = OA_Dal::staticGetDO('data_summary_ad_hourly', $aDataSummaryAdHourlyId[$key]);
            $adoDataSummaryAdZoneAssoc[$key] = OA_Dal::staticGetDO('data_summary_ad_zone_assoc', $aDataSummaryAdZoneAssocId[$key]);
        }

        $this->assertFalse((bool) $adoIntermediateAdConnection[1]);
        $this->assertFalse((bool) $adoDataIntermediateAdVariableValue[1]);
        $this->assertFalse((bool) $adoDataIntermediateAd[1]);
        $this->assertFalse((bool) $adoDataSummaryAdHourly[1]);
        $this->assertFalse((bool) $adoDataSummaryAdZoneAssoc[1]);

        $this->assertNotNull($adoIntermediateAdConnection[2]);
        $this->assertNotNull($adoDataIntermediateAdVariableValue[2]);
        $this->assertNotNull($adoDataIntermediateAd[2]);
        $this->assertNotNull($adoDataSummaryAdHourly[2]);
        $this->assertNotNull($adoDataSummaryAdZoneAssoc[2]);

        $this->assertFalse((bool) $adoIntermediateAdConnection[3]);
        $this->assertFalse((bool) $adoDataIntermediateAdVariableValue[3]);
        $this->assertFalse((bool) $adoDataIntermediateAd[3]);
        $this->assertFalse((bool) $adoDataSummaryAdHourly[3]);
        $this->assertFalse((bool) $adoDataSummaryAdZoneAssoc[3]);
    }
}
