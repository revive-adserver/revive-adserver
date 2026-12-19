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

namespace RV\Tests\Functional\OX\Maintenance\Statistics\Task;

use Language_Loader;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_DB;
use OA_ServiceLocator;
use OX_Dal_Maintenance_Statistics_Factory;
use Date;
use OX_Maintenance_Statistics;
use ReflectionMethod;
use OX_Maintenance_Statistics_Task_MigrateBucketData;
use OA_DB_Table_Core;
use TestEnv;
use OX_Component;
use OX_OperationInterval;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/ServiceLocator.php';
require_once LIB_PATH . '/Dal/Maintenance/Statistics/Factory.php';
require_once LIB_PATH . '/Maintenance/Statistics.php';
require_once LIB_PATH . '/Maintenance/Statistics/Task/SummariseIntermediate.php';
/**
 * A class for testing the OX_Maintenance_Statistics_Task_MigrateBucketData class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mts')]
class SummariseIntermediateRunTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    /**
     * A method to test the main run() method.
     */
    public function testRun(): void
    {
        $oDbh = OA_DB::singleton();
        $timestampCastString = $oDbh->dbsyntax == 'pgsql' ? '::timestamp' : '';

        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aConf['maintenance']['operationInterval'] = 60;
        $oServiceLocator = OA_ServiceLocator::instance();

        $oFactory = new OX_Dal_Maintenance_Statistics_Factory();
        $oDalMaintenanceStatsticsClassName = $oFactory->deriveClassName();

        // Test 1: Run, with the migration required but with no plugins installed
        $oNowDate = new Date('2008-08-28 09:01:00');
        $oServiceLocator->register('now', $oNowDate);

        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oMaintenanceStatistics->updateIntermediate = true;
        $oMaintenanceStatistics->oLastDateIntermediate = new Date('2008-08-28 07:59:59');
        $oMaintenanceStatistics->oUpdateIntermediateToDate = new Date('2008-08-28 08:59:59');
        $oDal = $this->createPartialMock($oDalMaintenanceStatsticsClassName, [
            'summariseBucketsRaw',
            'summariseBucketsRawSupplementary',
            'summariseBucketsAggregate',
            'migrateRawRequests',
            'migrateRawImpressions',
            'migrateRawClicks',
        ]);

        $oDal->expects($this->never())->method('summariseBucketsRaw');
        $oDal->expects($this->never())->method('summariseBucketsRawSupplementary');
        $oDal->expects($this->never())->method('summariseBucketsAggregate');
        $oDal->expects($this->never())->method('migrateRawRequests');
        $oDal->expects($this->never())->method('migrateRawImpressions');
        $oDal->expects($this->never())->method('migrateRawClicks');

        (new ReflectionMethod($oDalMaintenanceStatsticsClassName, '__construct'))->invoke($oDal);

        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);
        $oSummariseIntermediate = new OX_Maintenance_Statistics_Task_MigrateBucketData();
        $oSummariseIntermediate->run();
        $oDal = $oServiceLocator->get('OX_Dal_Maintenance_Statistics');

        // Create the "application_variable" table required for installing the plugin
        $oTables = OA_DB_Table_Core::singleton();
        $oTables->createTable('application_variable');

        // Setup the default OpenX delivery logging plugin for the next test
        TestEnv::installPluginPackage('openXDeliveryLog', false);

        // Test 2: Run, with plugins installed, but with the migration not required
        $oNowDate = new Date('2008-08-28 09:01:00');
        $oServiceLocator->register('now', $oNowDate);

        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oMaintenanceStatistics->updateIntermediate = false;

        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        $oDal = $this->createPartialMock($oDalMaintenanceStatsticsClassName, [
            'summariseBucketsRaw',
            'summariseBucketsRawSupplementary',
            'summariseBucketsAggregate',
            'migrateRawRequests',
            'migrateRawImpressions',
            'migrateRawClicks',
        ]);

        $oDal->expects($this->never())->method('summariseBucketsRaw');
        $oDal->expects($this->never())->method('summariseBucketsRawSupplementary');
        $oDal->expects($this->never())->method('summariseBucketsAggregate');
        $oDal->expects($this->never())->method('migrateRawRequests');
        $oDal->expects($this->never())->method('migrateRawImpressions');
        $oDal->expects($this->never())->method('migrateRawClicks');

        (new ReflectionMethod($oDalMaintenanceStatsticsClassName, '__construct'))->invoke($oDal);

        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);
        $oSummariseIntermediate = new OX_Maintenance_Statistics_Task_MigrateBucketData();
        $oSummariseIntermediate->run();
        $oDal = $oServiceLocator->get('OX_Dal_Maintenance_Statistics');

        // Test 3: Run, with plugins installed and with the migration required for a single
        //         operation interval
        $oNowDate = new Date('2008-08-28 09:01:00');
        $oServiceLocator->register('now', $oNowDate);

        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oMaintenanceStatistics->updateIntermediate = true;
        $oMaintenanceStatistics->oLastDateIntermediate = new Date('2008-08-28 07:59:59');
        $oMaintenanceStatistics->oUpdateIntermediateToDate = new Date('2008-08-28 08:59:59');

        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        $oDal = $this->createPartialMock($oDalMaintenanceStatsticsClassName, [
            'summariseBucketsRaw',
            'summariseBucketsRawSupplementary',
            'summariseBucketsAggregate',
            'migrateRawRequests',
            'migrateRawImpressions',
            'migrateRawClicks',
        ]);

        $oComponent = OX_Component::factory('deliveryLog', 'oxLogConversion', 'logConversion');
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $oDal->expects($this->once())->method('summariseBucketsRaw')->with($aConf['table']['prefix'] . 'data_intermediate_ad_connection', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]);

        $oComponent = OX_Component::factory('deliveryLog', 'oxLogConversion', 'logConversionVariable');
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $oDal->expects($this->once())->method('summariseBucketsRawSupplementary')->with($aConf['table']['prefix'] . 'data_intermediate_ad_variable_value', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]);

        $aMap = [];
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogClick', 'logClick');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogImpression', 'logImpression');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogRequest', 'logRequest');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $oDal->expects($this->once())->method('summariseBucketsAggregate')->with($aConf['table']['prefix'] . 'data_intermediate_ad', $aMap, [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ], [
            'operation_interval' => '60',
            'operation_interval_id' => OX_OperationInterval::convertDateToOperationIntervalID($oStartDate),
            'interval_start' => "'2008-08-28 08:00:00'{$timestampCastString}",
            'interval_end' => "'2008-08-28 08:59:59'{$timestampCastString}",
            'creative_id' => 0,
            'updated' => "'2008-08-28 09:01:00'{$timestampCastString}",
        ]);

        $oDal->expects($this->never())->method('migrateRawRequests');
        $oDal->expects($this->never())->method('migrateRawImpressions');
        $oDal->expects($this->never())->method('migrateRawClicks');

        (new ReflectionMethod($oDalMaintenanceStatsticsClassName, '__construct'))->invoke($oDal);

        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);
        $oSummariseIntermediate = new OX_Maintenance_Statistics_Task_MigrateBucketData();
        $oSummariseIntermediate->run();
        $oDal = $oServiceLocator->get('OX_Dal_Maintenance_Statistics');

        // Test 4: Run, with plugins installed and with the migration required for a single
        //         operation interval + migration of raw data set to occur
        $doApplication_variable = OA_Dal::factoryDO('application_variable');
        $doApplication_variable->name = 'mse_process_raw';
        $doApplication_variable->value = '1';
        $doApplication_variable->insert();

        $oNowDate = new Date('2008-08-28 09:01:00');
        $oServiceLocator->register('now', $oNowDate);

        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oMaintenanceStatistics->updateIntermediate = true;
        $oMaintenanceStatistics->oLastDateIntermediate = new Date('2008-08-28 07:59:59');
        $oMaintenanceStatistics->oUpdateIntermediateToDate = new Date('2008-08-28 08:59:59');

        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        $oDal = $this->createPartialMock($oDalMaintenanceStatsticsClassName, [
            'summariseBucketsRaw',
            'summariseBucketsRawSupplementary',
            'summariseBucketsAggregate',
            'migrateRawRequests',
            'migrateRawImpressions',
            'migrateRawClicks',
        ]);

        $oComponent = OX_Component::factory('deliveryLog', 'oxLogConversion', 'logConversion');
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $oDal->expects($this->once())->method('summariseBucketsRaw')->with($aConf['table']['prefix'] . 'data_intermediate_ad_connection', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]);

        $oComponent = OX_Component::factory('deliveryLog', 'oxLogConversion', 'logConversionVariable');
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $oDal->expects($this->once())->method('summariseBucketsRawSupplementary')->with($aConf['table']['prefix'] . 'data_intermediate_ad_variable_value', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]);

        $aMap = [];
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogClick', 'logClick');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogImpression', 'logImpression');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogRequest', 'logRequest');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $oDal->expects($this->once())->method('summariseBucketsAggregate')->with($aConf['table']['prefix'] . 'data_intermediate_ad', $aMap, [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ], [
            'operation_interval' => '60',
            'operation_interval_id' => OX_OperationInterval::convertDateToOperationIntervalID($oStartDate),
            'interval_start' => "'2008-08-28 08:00:00'{$timestampCastString}",
            'interval_end' => "'2008-08-28 08:59:59'{$timestampCastString}",
            'creative_id' => 0,
            'updated' => "'2008-08-28 09:01:00'{$timestampCastString}",
        ]);

        $oDal->expects($this->once())->method('migrateRawRequests')->with($oStartDate, $oEndDate);

        $oDal->expects($this->once())->method('migrateRawImpressions')->with($oStartDate, $oEndDate);

        $oDal->expects($this->once())->method('migrateRawClicks')->with($oStartDate, $oEndDate);

        (new ReflectionMethod($oDalMaintenanceStatsticsClassName, '__construct'))->invoke($oDal);

        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);
        $oSummariseIntermediate = new OX_Maintenance_Statistics_Task_MigrateBucketData();
        $oSummariseIntermediate->run();
        $oDal = $oServiceLocator->get('OX_Dal_Maintenance_Statistics');

        $doApplication_variable = OA_Dal::factoryDO('application_variable');
        $doApplication_variable->name = 'mse_process_raw';
        $doApplication_variable->value = '1';
        $doApplication_variable->find();
        $rows = $doApplication_variable->getRowCount();
        $this->assertEquals(0, $rows);

        // Test 5: Run, with plugins installed and with the migration required for multiple
        //         operation intervals
        $oNowDate = new Date('2008-08-28 11:01:00');
        $oServiceLocator->register('now', $oNowDate);

        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oMaintenanceStatistics->updateIntermediate = true;
        $oMaintenanceStatistics->oLastDateIntermediate = new Date('2008-08-28 07:59:59');
        $oMaintenanceStatistics->oUpdateIntermediateToDate = new Date('2008-08-28 10:59:59');
        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        $oDal = $this->createPartialMock($oDalMaintenanceStatsticsClassName, [
            'summariseBucketsRaw',
            'summariseBucketsRawSupplementary',
            'summariseBucketsAggregate',
            'migrateRawRequests',
            'migrateRawImpressions',
            'migrateRawClicks',
        ]);

        $aSummariseBucketsRawCalls = [];
        $aSummariseBucketsRawSupplementaryCalls = [];
        $aSummariseBucketsAggregateCalls = [];

        $oComponent = OX_Component::factory('deliveryLog', 'oxLogConversion', 'logConversion');
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawCalls[0][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_connection', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $oStartDate = new Date('2008-08-28 08:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 10:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawCalls[1][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_connection', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $oStartDate = new Date('2008-08-28 09:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 11:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawCalls[2][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_connection', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $this->expectCalls($oDal, 'summariseBucketsRaw', $aSummariseBucketsRawCalls + array_fill(0, 3, [null]));

        $oComponent = OX_Component::factory('deliveryLog', 'oxLogConversion', 'logConversionVariable');
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawSupplementaryCalls[0][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_variable_value', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $oStartDate = new Date('2008-08-28 08:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 10:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawSupplementaryCalls[1][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_variable_value', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $oStartDate = new Date('2008-08-28 09:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 11:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawSupplementaryCalls[2][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_variable_value', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $this->expectCalls($oDal, 'summariseBucketsRawSupplementary', $aSummariseBucketsRawSupplementaryCalls + array_fill(0, 3, [null]));

        $aMap = [];
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogClick', 'logClick');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogImpression', 'logImpression');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogRequest', 'logRequest');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsAggregateCalls[0][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad', $aMap, [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ], [
            'operation_interval' => '60',
            'operation_interval_id' => OX_OperationInterval::convertDateToOperationIntervalID($oStartDate),
            'interval_start' => "'2008-08-28 08:00:00'{$timestampCastString}",
            'interval_end' => "'2008-08-28 08:59:59'{$timestampCastString}",
            'creative_id' => 0,
            'updated' => "'2008-08-28 11:01:00'{$timestampCastString}",
        ]];
        $oStartDate = new Date('2008-08-28 08:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 10:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsAggregateCalls[1][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad', $aMap, [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ], [
            'operation_interval' => '60',
            'operation_interval_id' => OX_OperationInterval::convertDateToOperationIntervalID($oStartDate),
            'interval_start' => "'2008-08-28 09:00:00'{$timestampCastString}",
            'interval_end' => "'2008-08-28 09:59:59'{$timestampCastString}",
            'creative_id' => 0,
            'updated' => "'2008-08-28 11:01:00'{$timestampCastString}",
        ]];
        $oStartDate = new Date('2008-08-28 09:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 11:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsAggregateCalls[2][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad', $aMap, [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ], [
            'operation_interval' => '60',
            'operation_interval_id' => OX_OperationInterval::convertDateToOperationIntervalID($oStartDate),
            'interval_start' => "'2008-08-28 10:00:00'{$timestampCastString}",
            'interval_end' => "'2008-08-28 10:59:59'{$timestampCastString}",
            'creative_id' => 0,
            'updated' => "'2008-08-28 11:01:00'{$timestampCastString}",
        ]];
        $this->expectCalls($oDal, 'summariseBucketsAggregate', $aSummariseBucketsAggregateCalls + array_fill(0, 3, [null]));

        $oDal->expects($this->never())->method('migrateRawRequests');
        $oDal->expects($this->never())->method('migrateRawImpressions');
        $oDal->expects($this->never())->method('migrateRawClicks');

        (new ReflectionMethod($oDalMaintenanceStatsticsClassName, '__construct'))->invoke($oDal);

        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);
        $oSummariseIntermediate = new OX_Maintenance_Statistics_Task_MigrateBucketData();
        $oSummariseIntermediate->run();
        $oDal = $oServiceLocator->get('OX_Dal_Maintenance_Statistics');

        // Test 6: Run, with plugins installed and with the migration required for multiple
        //         operation intervals + migration of raw data set to occur
        $doApplication_variable = OA_Dal::factoryDO('application_variable');
        $doApplication_variable->name = 'mse_process_raw';
        $doApplication_variable->value = '1';
        $doApplication_variable->insert();

        $oNowDate = new Date('2008-08-28 11:01:00');
        $oServiceLocator->register('now', $oNowDate);

        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oMaintenanceStatistics->updateIntermediate = true;
        $oMaintenanceStatistics->oLastDateIntermediate = new Date('2008-08-28 07:59:59');
        $oMaintenanceStatistics->oUpdateIntermediateToDate = new Date('2008-08-28 10:59:59');
        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);
        $oDal = $this->createPartialMock($oDalMaintenanceStatsticsClassName, [
            'summariseBucketsRaw',
            'summariseBucketsRawSupplementary',
            'summariseBucketsAggregate',
            'migrateRawRequests',
            'migrateRawImpressions',
            'migrateRawClicks',
        ]);

        $aSummariseBucketsRawCalls = [];
        $aSummariseBucketsRawSupplementaryCalls = [];
        $aSummariseBucketsAggregateCalls = [];

        $oComponent = OX_Component::factory('deliveryLog', 'oxLogConversion', 'logConversion');
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawCalls[0][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_connection', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $oStartDate = new Date('2008-08-28 08:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 10:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawCalls[1][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_connection', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $oStartDate = new Date('2008-08-28 09:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 11:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawCalls[2][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_connection', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $this->expectCalls($oDal, 'summariseBucketsRaw', $aSummariseBucketsRawCalls + array_fill(0, 3, [null]));

        $oComponent = OX_Component::factory('deliveryLog', 'oxLogConversion', 'logConversionVariable');
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawSupplementaryCalls[0][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_variable_value', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $oStartDate = new Date('2008-08-28 08:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 10:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawSupplementaryCalls[1][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_variable_value', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $oStartDate = new Date('2008-08-28 09:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 11:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsRawSupplementaryCalls[2][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad_variable_value', $oComponent->getStatisticsMigration(), [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ]];
        $this->expectCalls($oDal, 'summariseBucketsRawSupplementary', $aSummariseBucketsRawSupplementaryCalls + array_fill(0, 3, [null]));

        $aMap = [];
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogClick', 'logClick');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogImpression', 'logImpression');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oComponent = OX_Component::factory('deliveryLog', 'oxLogRequest', 'logRequest');
        $aMap[$oComponent::class] = $oComponent->getStatisticsMigration();
        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsAggregateCalls[0][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad', $aMap, [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ], [
            'operation_interval' => '60',
            'operation_interval_id' => OX_OperationInterval::convertDateToOperationIntervalID($oStartDate),
            'interval_start' => "'2008-08-28 08:00:00'{$timestampCastString}",
            'interval_end' => "'2008-08-28 08:59:59'{$timestampCastString}",
            'creative_id' => 0,
            'updated' => "'2008-08-28 11:01:00'{$timestampCastString}",
        ]];
        $oStartDate = new Date('2008-08-28 08:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 10:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsAggregateCalls[1][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad', $aMap, [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ], [
            'operation_interval' => '60',
            'operation_interval_id' => OX_OperationInterval::convertDateToOperationIntervalID($oStartDate),
            'interval_start' => "'2008-08-28 09:00:00'{$timestampCastString}",
            'interval_end' => "'2008-08-28 09:59:59'{$timestampCastString}",
            'creative_id' => 0,
            'updated' => "'2008-08-28 11:01:00'{$timestampCastString}",
        ]];
        $oStartDate = new Date('2008-08-28 09:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 11:00:00');
        $oEndDate->subtractSeconds(1);
        $aSummariseBucketsAggregateCalls[2][0] = [$aConf['table']['prefix'] . 'data_intermediate_ad', $aMap, [
            'start' => $oStartDate,
            'end' => $oEndDate,
        ], [
            'operation_interval' => '60',
            'operation_interval_id' => OX_OperationInterval::convertDateToOperationIntervalID($oStartDate),
            'interval_start' => "'2008-08-28 10:00:00'{$timestampCastString}",
            'interval_end' => "'2008-08-28 10:59:59'{$timestampCastString}",
            'creative_id' => 0,
            'updated' => "'2008-08-28 11:01:00'{$timestampCastString}",
        ]];
        $this->expectCalls($oDal, 'summariseBucketsAggregate', $aSummariseBucketsAggregateCalls + array_fill(0, 3, [null]));

        $oStartDate = new Date('2008-08-28 07:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 09:00:00');
        $oEndDate->subtractSeconds(1);
        $aMigrateRawRequestsCalls = [];
        $aMigrateRawRequestsCalls[0][0] = [$oStartDate, $oEndDate];
        $aMigrateRawImpressionsCalls = [];
        $aMigrateRawImpressionsCalls[0][0] = [$oStartDate, $oEndDate];
        $aMigrateRawClicksCalls = [];
        $aMigrateRawClicksCalls[0][0] = [$oStartDate, $oEndDate];

        $oStartDate = new Date('2008-08-28 08:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 10:00:00');
        $oEndDate->subtractSeconds(1);
        $aMigrateRawRequestsCalls[1][0] = [$oStartDate, $oEndDate];
        $aMigrateRawImpressionsCalls[1][0] = [$oStartDate, $oEndDate];
        $aMigrateRawClicksCalls[1][0] = [$oStartDate, $oEndDate];

        $oStartDate = new Date('2008-08-28 09:59:59');
        $oStartDate->addSeconds(1);
        $oEndDate = new Date('2008-08-28 11:00:00');
        $oEndDate->subtractSeconds(1);
        $aMigrateRawRequestsCalls[2][0] = [$oStartDate, $oEndDate];
        $this->expectCalls($oDal, 'migrateRawRequests', $aMigrateRawRequestsCalls + array_fill(0, 3, [null]));
        $aMigrateRawImpressionsCalls[2][0] = [$oStartDate, $oEndDate];
        $this->expectCalls($oDal, 'migrateRawImpressions', $aMigrateRawImpressionsCalls + array_fill(0, 3, [null]));
        $aMigrateRawClicksCalls[2][0] = [$oStartDate, $oEndDate];
        $this->expectCalls($oDal, 'migrateRawClicks', $aMigrateRawClicksCalls + array_fill(0, 3, [null]));

        (new ReflectionMethod($oDalMaintenanceStatsticsClassName, '__construct'))->invoke($oDal);

        $oServiceLocator->register('OX_Dal_Maintenance_Statistics', $oDal);
        $oSummariseIntermediate = new OX_Maintenance_Statistics_Task_MigrateBucketData();
        $oSummariseIntermediate->run();
        $oDal = $oServiceLocator->get('OX_Dal_Maintenance_Statistics');

        $doApplication_variable = OA_Dal::factoryDO('application_variable');
        $doApplication_variable->name = 'mse_process_raw';
        $doApplication_variable->value = '1';
        $doApplication_variable->find();
        $rows = $doApplication_variable->getRowCount();
        $this->assertEquals(0, $rows);

        // Uninstall the installed plugins
        TestEnv::uninstallPluginPackage('openXDeliveryLog', false);

        // Reset the testing environment
        TestEnv::restoreEnv();
    }
}
